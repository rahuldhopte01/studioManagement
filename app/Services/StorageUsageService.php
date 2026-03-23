<?php

namespace App\Services;

use App\Models\Conversion;
use App\Models\Settings;
use App\Models\StorageUsageSnapshot;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StorageUsageService
{
    public function ensureSnapshot($tenantId = null): ?StorageUsageSnapshot
    {
        $tenantId = $tenantId ?: currentTenantId();

        if (!$tenantId) {
            return null;
        }

        $entitlements = app(EntitlementService::class);
        $purchased = $entitlements->purchasedStorageBytes($tenantId);

        return StorageUsageSnapshot::query()->firstOrCreate(
            ['tenant_id' => $tenantId],
            [
                'used_bytes' => 0,
                'purchased_bytes_cache' => $purchased,
                'remaining_bytes_cache' => $purchased,
                'synced_at' => now(),
            ]
        );
    }

    public function usedBytes($tenantId = null): int
    {
        return (int) optional($this->ensureSnapshot($tenantId))->used_bytes;
    }

    public function defaultTenantAssetPaths(): array
    {
        return [
            'uploads/users-avatar/avatar.png',
            'uploads/logo/logo-light.png',
            'uploads/logo/logo-dark.png',
            'uploads/logo/favicon.png',
            'uploads/logo/platform-owner-logo.svg',
            'uploads/logo/platform-owner-icon.svg',
            'uploads/metaevent/meta.png',
        ];
    }

    public function normalizeStoredFilePaths($value): array
    {
        if (blank($value)) {
            return [];
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $this->normalizeStoredFilePaths($decoded);
            }

            return [$value];
        }

        if (!is_array($value)) {
            return [];
        }

        $paths = [];

        array_walk_recursive($value, function ($item) use (&$paths) {
            if (is_string($item) && Str::startsWith($item, 'uploads/')) {
                $paths[] = $item;
            }
        });

        return $paths;
    }

    public function trackedFilePaths($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return [];
        }

        $tenant = Tenant::find($tenantId);
        $ownerId = $tenant?->owner_user_id;
        $paths = [];

        $paths = array_merge(
            $paths,
            User::query()
                ->where('tenant_id', $tenantId)
                ->pluck('avatar')
                ->filter()
                ->all()
        );

        $paths = array_merge(
            $paths,
            Settings::query()
                ->whereIn('name', ['dark_logo', 'light_logo', 'favicon', 'meta_image'])
                ->where(function ($query) use ($tenantId, $ownerId) {
                    $query->where('tenant_id', $tenantId);

                    if ($ownerId) {
                        $query->orWhere(function ($fallbackQuery) use ($ownerId) {
                            $fallbackQuery->whereNull('tenant_id')
                                ->where('created_by', $ownerId);
                        });
                    }
                })
                ->pluck('value')
                ->filter()
                ->all()
        );

        foreach (Ticket::query()->where('tenant_id', $tenantId)->pluck('attachments') as $attachments) {
            $paths = array_merge($paths, $this->normalizeStoredFilePaths($attachments));
        }

        foreach (Conversion::query()->where('tenant_id', $tenantId)->pluck('attachments') as $attachments) {
            $paths = array_merge($paths, $this->normalizeStoredFilePaths($attachments));
        }

        return collect($paths)
            ->filter(function ($path) {
                return is_string($path)
                    && Str::startsWith($path, 'uploads/')
                    && !in_array($path, $this->defaultTenantAssetPaths(), true);
            })
            ->unique()
            ->values()
            ->all();
    }

    public function syncUsage($tenantId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        $totalBytes = collect($this->trackedFilePaths($tenantId))
            ->sum(fn ($path) => $this->storedFileSize($path));

        $snapshot = $this->ensureSnapshot($tenantId);
        if (!$snapshot) {
            return 0;
        }

        $purchased = app(EntitlementService::class)->purchasedStorageBytes($tenantId);
        $snapshot->used_bytes = max((int) $totalBytes, 0);
        $snapshot->purchased_bytes_cache = max($purchased, 0);
        $snapshot->remaining_bytes_cache = max($purchased - $snapshot->used_bytes, 0);
        $snapshot->synced_at = now();
        $snapshot->save();

        return (int) $snapshot->used_bytes;
    }

    public function remainingBytes($tenantId = null): int
    {
        return max(app(EntitlementService::class)->purchasedStorageBytes($tenantId) - $this->usedBytes($tenantId), 0);
    }

    public function summary($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();
        $used = $this->usedBytes($tenantId);
        $purchased = app(EntitlementService::class)->purchasedStorageBytes($tenantId);

        return [
            'used_bytes' => $used,
            'purchased_bytes' => $purchased,
            'remaining_bytes' => max($purchased - $used, 0),
            'used_percentage' => $purchased > 0 ? min(100, round(($used / $purchased) * 100)) : 0,
        ];
    }

    public function canStore($tenantId = null, int $additionalBytes = 0): bool
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId || $additionalBytes <= 0) {
            return true;
        }

        return $this->usedBytes($tenantId) + $additionalBytes <= app(EntitlementService::class)->purchasedStorageBytes($tenantId);
    }

    public function recordUsage(int $bytes, $tenantId = null): void
    {
        if ($bytes <= 0) {
            return;
        }

        $snapshot = $this->ensureSnapshot($tenantId);
        if (!$snapshot) {
            return;
        }

        $snapshot->used_bytes += $bytes;
        $snapshot->purchased_bytes_cache = app(EntitlementService::class)->purchasedStorageBytes($snapshot->tenant_id);
        $snapshot->remaining_bytes_cache = max($snapshot->purchased_bytes_cache - $snapshot->used_bytes, 0);
        $snapshot->synced_at = now();
        $snapshot->save();
    }

    public function releaseUsage(int $bytes, $tenantId = null): void
    {
        if ($bytes <= 0) {
            return;
        }

        $snapshot = $this->ensureSnapshot($tenantId);
        if (!$snapshot) {
            return;
        }

        $snapshot->used_bytes = max($snapshot->used_bytes - $bytes, 0);
        $snapshot->purchased_bytes_cache = app(EntitlementService::class)->purchasedStorageBytes($snapshot->tenant_id);
        $snapshot->remaining_bytes_cache = max($snapshot->purchased_bytes_cache - $snapshot->used_bytes, 0);
        $snapshot->synced_at = now();
        $snapshot->save();
    }

    public function storedFileSize($path): int
    {
        if (empty($path)) {
            return 0;
        }

        $storageSettings = getCompanyAllSettings();
        $storageDriver = $storageSettings['storage_setting'] ?? 'local';

        if ($storageDriver === 'local') {
            $publicPath = public_path($path);
            if (file_exists($publicPath)) {
                return (int) filesize($publicPath);
            }

            $basePath = base_path($path);
            return file_exists($basePath) ? (int) filesize($basePath) : 0;
        }

        try {
            return (int) Storage::disk($storageDriver)->size($path);
        } catch (\Throwable $th) {
            return 0;
        }
    }
}
