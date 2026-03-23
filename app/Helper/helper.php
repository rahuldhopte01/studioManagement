<?php

use App\Events\CompanySettingEvenet;
use App\Events\CompanySettingMenuEvent;
use App\Menu;
use App\CompanySetting;
use App\Models\Category;
use App\Models\Conversion;
use App\Models\EntitlementLedger;
use App\Models\Languages;
use App\Models\NotificationTemplateLangs;
use App\Models\Plan;
use App\Models\Permission;
use App\Models\SeatRequest;
use App\Models\Settings;
use App\Models\StorageUsageSnapshot;
use App\Models\Studio;
use App\Models\StudioManagerAllocation;
use App\Models\SubscriptionRequest;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Events\CompanySettingEvent;
use App\Facades\AddonFacade as AddOnFacade;
use App\Models\NotificationTemplates;
use App\Models\Utility;
use Pusher\Pusher;

// get Company Sidebar Menu
if (!function_exists('getMenu')) {
    function getMenu()
    {
        $user = Auth::user();
        $user?->loadMissing('roles.permissions', 'permissions');

        $menu = new Menu($user);
        event(new \App\Events\CompanyMenuEvent($menu));

        return generateMenu($menu->menu, null);
    }
}
// generate Compoany Sidebar Menu
if (!function_exists(function: 'generateMenu')) {
    function generateMenu($menuItems, $parent = null)
    {
        $html = '';
        // fiter the array and return which menu parent is null
        $filteredItems = array_filter($menuItems, function ($item) use ($parent) {
            return $item['parent'] == $parent;
        });

        // sort the array based on priority (less priority comes on top)
        usort($filteredItems, function ($a, $b) {
            return $a['order'] - $b['order'];
        });


        foreach ($filteredItems as $item) {
            // check the current menu have a children or not
            $hasChildren = hasChildren($menuItems, $item['name']);
            if ($item['parent'] == null) {
                $html .= '<li class="dash-item dash-hasmenu">';
            } else {
                $html .= '<li class="dash-item">';
            }

            if ($item['name'] == 'add-on-manager') {
                $html .= '<a href="' . (!empty($item['route']) ? route($item['route']) : '#!') . '" class="dash-link d-flex align-items-center">';
                if ($item['parent'] == null) {
                    $html .= ' <span class="dash-micon">
                                 <i class="ti ti-' . $item['icon'] . '">
                                 </i>
                                </span>
                    <span class="dash-mtext">
                    <div class="text-center"> <span class="dash-mtext">';
                    $html .= __($item['title']) . '</span> <span class="text-center d-block animate-charcter">Premium</span></div>';
                }
            } else {
                $html .= '<a href="' . (!empty($item['route']) ? route($item['route']) : '#!') . '" class="dash-link">';
                if ($item['parent'] == null) {
                    $html .= ' <span class="dash-micon">
                                 <i class="ti ti-' . $item['icon'] . '">
                                 </i>
                                </span>
                    <span class="dash-mtext">';
                }
                $html .= __($item['title']) . '</span>';
            }


            if ($hasChildren) {
                $html .= '<span class="dash-arrow"> <i data-feather="chevron-right"></i> </span> </a>';
                $html .= '<ul class="dash-submenu">';
                $html .= generateMenu($menuItems, $item['name']);
                $html .= '</ul>';
            } else {
                $html .= '</a>';
            }
            $html .= '</li>';
        }
        return $html;
    }
}

// check The Children name with parent menu
if (!function_exists('hasChildren')) {
    function hasChildren($menuItems, $name)
    {
        foreach ($menuItems as $item) {
            if ($item['parent'] === $name) {
                return true;
            }
        }
        return false;
    }
}

// get companySetting Sidebar Menu

if (!function_exists('getCompanySettingMenu')) {
    function getCompanySettingMenu()
    {
        $user = Auth::user();
        $roles = $user->roles->first();
        $menu = new Menu($user);
        event(new CompanySettingMenuEvent($menu));
        return generateCompanySettingMenu($menu->menu);
    }
}

// generate CompanySetting Sidebar Menu

if (!function_exists('generateCompanySettingMenu')) {
    function generateCompanySettingMenu($menuItems)
    {
        usort($menuItems, function ($a, $b) {
            return $a['order'] - $b['order'];
        });
        $html = '';
        foreach ($menuItems as $menu) {
            $html .= '<a href="#' . $menu['navigation'] . '" data-module="' . $menu['module'] . '" class="list-group-item list-group-item-action border-0 setting-menu-nav">' . $menu['title'] . '<div class="float-end"><i class="ti ti-chevron-right"></i></div> </a>';
        }
        return $html;
    }
}


// Get the All Modules and base company settings
if (!function_exists('getCompanySetting')) {
    function getCompanySetting()
    {
        $user = Auth::user();
        $role = $user->roles->first();
        $settings = getCompanyAllSettings();
        $html = new CompanySetting($user, $settings);
        event(new CompanySettingEvent($html));
        ;
        return generateCompanySettings($html->html);
    }
}

// generate all module and base company settings
if (!function_exists('generateCompanySettings')) {
    function generateCompanySettings($companySetting)
    {
        usort($companySetting, function ($a, $b) {
            return $a['order'] - $b['order'];
        });
        $html = '';
        foreach ($companySetting as $setting) {
            $html .= $setting['html'];
        }
        return $html;
    }
}

// Get All Company Settings
if (!function_exists('companySettingDefaults')) {
    function companySettingDefaults($userId = null)
    {
        $appName = config('app.name', 'TicketGo');
        $footerYear = date('Y');
        $isLocalMail = app()->environment(['local', 'testing']);
        $mailFromAddress = $isLocalMail ? 'hello@example.com' : env('MAIL_FROM_ADDRESS', '');

        if (!filter_var($mailFromAddress, FILTER_VALIDATE_EMAIL)) {
            $mailFromAddress = 'hello@example.com';
        }

        $defaults = [
            'knowledge_base' => 'on',
            'faq' => 'on',
            'site_rtl' => 'off',
            'color' => 'theme-1',
            'default_language' => 'en',
            'CHAT_MODULE' => 'no',
            'RECAPTCHA_MODULE' => 'no',
            'timezone' => 'Asia/Kolkata',
            'cust_theme_bg' => 'on',
            'storage_setting' => 'local',
            'local_storage_validation' => 'jpg,jpeg,png,xlsx,xls,csv,pdf',
            'local_storage_max_upload_size' => '2048000',
            'mail_driver' => $isLocalMail ? 'smtp' : env('MAIL_MAILER', 'smtp'),
            'mail_host' => $isLocalMail ? '127.0.0.1' : env('MAIL_HOST', ''),
            'mail_port' => $isLocalMail ? '1025' : (string) env('MAIL_PORT', ''),
            'mail_username' => $isLocalMail ? '' : env('MAIL_USERNAME', ''),
            'mail_password' => $isLocalMail ? '' : env('MAIL_PASSWORD', ''),
            'mail_encryption' => $isLocalMail ? '' : env('MAIL_ENCRYPTION', ''),
            'mail_from_address' => $mailFromAddress,
            'mail_from_name' => $isLocalMail ? $appName : env('MAIL_FROM_NAME', $appName),
            'New User' => 1,
            'enable_cookie' => 'on',
            'necessary_cookies' => 'on',
            'cookie_logging' => 'on',
            'cookie_title' => 'We use cookies!',
            'cookie_description' => 'Hi, this website uses essential cookies to ensure its proper operation and tracking cookies to understand how you interact with it',
            'strictly_cookie_title' => 'Strictly necessary cookies',
            'strictly_cookie_description' => 'These cookies are essential for the proper functioning of my website. Without these cookies, the website would not work properly',
            'more_information_description' => 'For any queries in relation to our policy on cookies and your choices, please contact us',
            'footer_text' => "© {$footerYear} {$appName}",
            'contactus_url' => '#',
            'app_name' => $appName,
        ];

        return array_map(function ($value) {
            return $value ?? '';
        }, $defaults);
    }
}

if (!function_exists('resolveCompanySettingsUser')) {
    function resolveCompanySettingsUser($userId = null)
    {
        if (!empty($userId)) {
            $user = User::find($userId);
        } elseif (Auth::check()) {
            $user = Auth::user();
        } else {
            $user = User::query()
                ->whereIn('type', [User::ROLE_SUPER_ADMIN, 'admin'])
                ->orderBy('id')
                ->first() ?: User::find(1);
        }

        if (!$user) {
            return null;
        }

        $ownerId = $user->isSuperAdmin() ? $user->id : $user->rootOwnerId();

        return User::find($ownerId) ?: $user;
    }
}

if (!function_exists('ensureCompanySettingDefaults')) {
    function ensureCompanySettingDefaults($user)
    {
        $defaults = companySettingDefaults($user?->id);

        if (!$user) {
            return $defaults;
        }

        $settings = Settings::where('created_by', $user->id)->pluck('value', 'name')->toArray();
        $missingSettings = array_diff_key($defaults, $settings);

        if (!empty($missingSettings)) {
            foreach ($missingSettings as $name => $value) {
                Settings::updateOrInsert(
                    [
                        'name' => $name,
                        'created_by' => $user->id,
                    ],
                    [
                        'value' => $value ?? '',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            $settings = Settings::where('created_by', $user->id)->pluck('value', 'name')->toArray();
        }

        return array_merge($defaults, $settings);
    }
}

if (!function_exists('getCompanyAllSettings')) {
    function getCompanyAllSettings($userId = null)
    {
        $user = resolveCompanySettingsUser($userId);

        if (!empty($user)) {
            $key = 'company_settings_' . $user->id;
            return Cache::rememberForever($key, function () use ($user) {
                return ensureCompanySettingDefaults($user);
            });
        }

        return companySettingDefaults();
    }
}

if (!function_exists('platformSettingDefaults')) {
    function platformSettingDefaults(): array
    {
        return [
            'platform_stripe_key' => (string) env('STRIPE_KEY', ''),
            'platform_stripe_secret' => (string) env('STRIPE_SECRET', ''),
            'platform_stripe_webhook_secret' => (string) env('STRIPE_WEBHOOK_SECRET', ''),
            'platform_stripe_self_serve_enabled' => 'on',
            'platform_default_trial_days' => '7',
            'platform_trial_warning_days' => '7',
            'platform_renewal_warning_days' => '7',
            'platform_support_contact_text' => __('Please contact your tenant owner or platform support to reactivate access.'),
        ];
    }
}

if (!function_exists('getPlatformSettings')) {
    function getPlatformSettings(): array
    {
        return Cache::rememberForever('platform_settings', function () {
            $defaults = platformSettingDefaults();
            $settings = Settings::where('created_by', 0)->pluck('value', 'name')->toArray();
            $missingSettings = array_diff_key($defaults, $settings);

            if (!empty($missingSettings)) {
                foreach ($missingSettings as $name => $value) {
                    Settings::updateOrInsert(
                        [
                            'name' => $name,
                            'created_by' => 0,
                        ],
                        [
                            'value' => $value,
                            'tenant_id' => null,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }

                $settings = Settings::where('created_by', 0)->pluck('value', 'name')->toArray();
            }

            return array_merge($defaults, $settings);
        });
    }
}

if (!function_exists('platformSettingCacheForget')) {
    function platformSettingCacheForget(): void
    {
        Cache::forget('platform_settings');
    }
}

if (!function_exists('platformStripeSettings')) {
    function platformStripeSettings(): array
    {
        $settings = getPlatformSettings();

        return [
            'key' => (string) ($settings['platform_stripe_key'] ?? ''),
            'secret' => (string) ($settings['platform_stripe_secret'] ?? ''),
            'webhook_secret' => (string) ($settings['platform_stripe_webhook_secret'] ?? ''),
            'self_serve_enabled' => ($settings['platform_stripe_self_serve_enabled'] ?? 'off') === 'on',
        ];
    }
}

if (!function_exists('platformStripeConfigured')) {
    function platformStripeConfigured(): bool
    {
        $settings = platformStripeSettings();

        return $settings['self_serve_enabled']
            && filled($settings['key'])
            && filled($settings['secret']);
    }
}

if (!function_exists('planCheckoutReady')) {
    function planCheckoutReady($plan): bool
    {
        return platformStripeConfigured() && filled(optional($plan)->stripe_price_id);
    }
}

if (!function_exists('topUpProductCheckoutReady')) {
    function topUpProductCheckoutReady($product): bool
    {
        return platformStripeConfigured() && filled(optional($product)->stripe_price_id);
    }
}

if (!function_exists('platformSupportContactText')) {
    function platformSupportContactText(): string
    {
        return (string) (getPlatformSettings()['platform_support_contact_text'] ?? __('Please contact platform support.'));
    }
}

// Forget Company Cache
if (!function_exists('companySettingCacheForget')) {
    function companySettingCacheForget($userId = null)
    {
        try {
            $user = resolveCompanySettingsUser($userId);

            if (!$user) {
                return;
            }

            $key = 'company_settings_' . $user->id;
            Cache::forget($key);
        } catch (Exception $e) {
            Log::error('companySettingCacheForget', $e->getMessage());
        }
    }
}

// Check File Exists or not
if (!function_exists('checkFile')) {
    function checkFile($path)
    {
        if (!empty($path)) {

            $storage_settings = getCompanyAllSettings();
            $storageDriver = $storage_settings['storage_setting'] ?? 'local';

            if ($storageDriver == 'local') {
                return file_exists(public_path($path)) || file_exists(base_path($path));
            } else {

                if ($storageDriver == 's3') {
                    config(
                        [
                            'filesystems.disks.s3.key' => $storage_settings['s3_key'] ?? '',
                            'filesystems.disks.s3.secret' => $storage_settings['s3_secret'] ?? '',
                            'filesystems.disks.s3.region' => $storage_settings['s3_region'] ?? '',
                            'filesystems.disks.s3.bucket' => $storage_settings['s3_bucket'] ?? '',
                            // 'filesystems.disks.s3.url' => $storage_settings['s3_url'],
                            // 'filesystems.disks.s3.endpoint' => $storage_settings['s3_endpoint'],
                        ]
                    );
                } else if ($storageDriver == 'wasabi') {
                    config(
                        [
                            'filesystems.disks.wasabi.key' => $storage_settings['wasabi_key'] ?? '',
                            'filesystems.disks.wasabi.secret' => $storage_settings['wasabi_secret'] ?? '',
                            'filesystems.disks.wasabi.region' => $storage_settings['wasabi_region'] ?? '',
                            'filesystems.disks.wasabi.bucket' => $storage_settings['wasabi_bucket'] ?? '',
                            'filesystems.disks.wasabi.root' => $storage_settings['wasabi_root'] ?? '',
                            'filesystems.disks.wasabi.endpoint' => $storage_settings['wasabi_url'] ?? ''
                        ]
                    );
                }
                try {
                    return Storage::disk($storageDriver)->exists($path);
                } catch (\Throwable $th) {
                    return 0;
                }
            }
        } else {
            return 0;
        }
    }
}

// Store Image
if (!function_exists('uploadFile')) {
    function uploadFile($request, $key_name, $fileNameToStore, $path, $custom_validation = [])
    {
        try {
            $settings = getCompanyAllSettings();
            if (!empty($settings['storage_setting'])) {

                if ($settings['storage_setting'] == 'wasabi') {

                    config(
                        [
                            'filesystems.disks.wasabi.key' => $settings['wasabi_key'],
                            'filesystems.disks.wasabi.secret' => $settings['wasabi_secret'],
                            'filesystems.disks.wasabi.region' => $settings['wasabi_region'],
                            'filesystems.disks.wasabi.bucket' => $settings['wasabi_bucket'],
                            'filesystems.disks.wasabi.root' => $settings['wasabi_root'],
                            'filesystems.disks.wasabi.endpoint' => $settings['wasabi_url']
                        ]
                    );

                    $max_size = !empty($settings['wasabi_max_upload_size']) ? $settings['wasabi_max_upload_size'] : '2048';
                    $mimes = !empty($settings['wasabi_storage_validation']) ? $settings['wasabi_storage_validation'] : '';
                } else if ($settings['storage_setting'] == 's3') {
                    config(
                        [
                            'filesystems.disks.s3.key' => $settings['s3_key'],
                            'filesystems.disks.s3.secret' => $settings['s3_secret'],
                            'filesystems.disks.s3.region' => $settings['s3_region'],
                            'filesystems.disks.s3.bucket' => $settings['s3_bucket'],
                            'filesystems.disks.s3.use_path_style_endpoint' => false,
                        ]
                    );
                    $max_size = !empty($settings['s3_max_upload_size']) ? $settings['s3_max_upload_size'] : '2048';
                    $mimes = !empty($settings['s3_storage_validation']) ? $settings['s3_storage_validation'] : '';
                } else {
                    $max_size = !empty($settings['local_storage_max_upload_size']) ? $settings['local_storage_max_upload_size'] : '2048';
                    $mimes = !empty($settings['local_storage_validation']) ? $settings['local_storage_validation'] : '';
                }
                $file = $request->$key_name;

                $extension = strtolower($file->getClientOriginalExtension());
                $allowed_extensions = explode(',', $mimes);
                if (empty($extension) || !in_array($extension, $allowed_extensions)) {
                    return [
                        'flag' => 0,
                        'msg' => 'The ' . $key_name . ' must be a file of type: ' . implode(', ', $allowed_extensions) . '.',
                    ];
                }

                if (count($custom_validation) > 0) {
                    $validation = $custom_validation;
                } else {
                    $validation = [
                        'mimes:' . $mimes,
                        'max:' . $max_size,
                    ];
                }

                $validator = Validator::make($request->all(), [
                    $key_name => $validation
                ]);

                if ($validator->fails()) {
                    $res = [
                        'flag' => 0,
                        'msg' => $validator->messages()->first(),
                    ];
                    return $res;
                } else {
                    $tenantId = currentTenantId();
                    $incomingBytes = (int) $file->getSize();
                    if ($tenantId && tenantPurchasedStorageBytes($tenantId) > 0 && tenantRemainingStorageBytes($tenantId) < $incomingBytes) {
                        return [
                            'flag' => 0,
                            'msg' => __('Tenant storage limit exceeded. Please upgrade your plan.'),
                        ];
                    }

                    $name = $fileNameToStore;

                    $saveImage = Storage::disk($settings['storage_setting'])->putFileAs($path, $file, $name);
                    if ($settings['storage_setting'] == 'wasabi') {
                        $path = $saveImage;
                    } else if ($settings['storage_setting'] == 's3') {
                        $path = $saveImage;
                    } else {
                        $path = 'uploads/' . $saveImage;
                    }
                    $res = [
                        'flag' => 1,
                        'msg' => 'success',
                        'url' => $path
                    ];
                    recordTenantStorageUsage($incomingBytes, $tenantId);
                    return $res;
                }
            } else {
                $res = [
                    'flag' => 0,
                    'msg' => __('Please set proper configuration for storage.'),
                ];
                return $res;
            }
        } catch (\Exception $e) {
            $res = [
                'flag' => 0,
                'msg' => $e->getMessage(),
            ];
            return $res;
        }
    }
}

// Upload Multiple Files
if (!function_exists('multipleFileUpload')) {
    function multipleFileUpload($request, $key_name, $fileNameToStore, $path, $custom_validation = [])
    {
        try {
            $storage_settings = getCompanyAllSettings();

            if (isset($storage_settings['storage_setting'])) {
                if ($storage_settings['storage_setting'] == 'wasabi') {
                    config(
                        [
                            'filesystems.disks.wasabi.key' => $storage_settings['wasabi_key'],
                            'filesystems.disks.wasabi.secret' => $storage_settings['wasabi_secret'],
                            'filesystems.disks.wasabi.region' => $storage_settings['wasabi_region'],
                            'filesystems.disks.wasabi.bucket' => $storage_settings['wasabi_bucket'],
                            'filesystems.disks.wasabi.root' => $storage_settings['wasabi_root'],
                            'filesystems.disks.wasabi.endpoint' => $storage_settings['wasabi_url']
                        ]
                    );
                    $max_size = !empty($storage_settings['wasabi_max_upload_size']) ? $storage_settings['wasabi_max_upload_size'] : '2048';
                    $mimes = !empty($storage_settings['wasabi_storage_validation']) ? $storage_settings['wasabi_storage_validation'] : 'jpeg,jpg,png,svg,zip,txt,gif,docx';
                } else if ($storage_settings['storage_setting'] == 's3') {
                    config(
                        [
                            'filesystems.disks.s3.key' => $storage_settings['s3_key'],
                            'filesystems.disks.s3.secret' => $storage_settings['s3_secret'],
                            'filesystems.disks.s3.region' => $storage_settings['s3_region'],
                            'filesystems.disks.s3.bucket' => $storage_settings['s3_bucket'],
                            // 'filesystems.disks.s3.url' => $storage_settings['s3_url'],
                            // 'filesystems.disks.s3.endpoint' => $storage_settings['s3_endpoint'],
                        ]
                    );
                    $max_size = !empty($storage_settings['s3_max_upload_size']) ? $storage_settings['s3_max_upload_size'] : '2048';
                    $mimes = !empty($storage_settings['s3_storage_validation']) ? $storage_settings['s3_storage_validation'] : 'jpeg,jpg,png,svg,zip,txt,gif,docx';
                } else {
                    $max_size = !empty($storage_settings['local_storage_max_upload_size']) ? $storage_settings['local_storage_max_upload_size'] : '2048';
                    $mimes = !empty($storage_settings['local_storage_validation']) ? $storage_settings['local_storage_validation'] : 'jpeg,jpg,png,svg,zip,txt,gif,docx';
                }

                $file = $request;

                $extension = strtolower($file->getClientOriginalExtension());
                $allowed_extensions = explode(',', $mimes);
                if (empty($extension) || !in_array($extension, $allowed_extensions)) {
                    return [
                        'flag' => 0,
                        'msg' => 'The ' . $key_name . ' must be a file of type: ' . implode(', ', $allowed_extensions) . '.',
                    ];
                }

                $key_validation = $key_name . '*';

                if (count($custom_validation) > 0) {
                    $validation = $custom_validation;
                } else {
                    $validation = [
                        'mimes:' . $mimes,
                        'max:' . $max_size,
                    ];
                }
                $validator = Validator::make(array($key_name => $request), [
                    $key_validation => $validation
                ]);
                if ($validator->fails()) {
                    $res = [
                        'flag' => 0,
                        'msg' => $validator->messages()->first(),
                    ];
                    return $res;
                } else {
                    $tenantId = currentTenantId();
                    $incomingBytes = (int) $file->getSize();
                    if ($tenantId && tenantPurchasedStorageBytes($tenantId) > 0 && tenantRemainingStorageBytes($tenantId) < $incomingBytes) {
                        return [
                            'flag' => 0,
                            'msg' => __('Tenant storage limit exceeded. Please upgrade your plan.'),
                        ];
                    }

                    $name = $fileNameToStore;

                    $save = Storage::disk($storage_settings['storage_setting'])->putFileAs(
                        $path,
                        $file,
                        $name
                    );

                    if ($storage_settings['storage_setting'] == 'wasabi') {
                        $url = $save;
                    } elseif ($storage_settings['storage_setting'] == 's3') {
                        $url = $save;
                    } else {
                        $url = 'uploads/' . $save;
                    }
                    $res = [
                        'flag' => 1,
                        'msg' => 'success',
                        'url' => $url
                    ];
                    recordTenantStorageUsage($incomingBytes, $tenantId);
                    return $res;
                }
            } else {
                $res = [
                    'flag' => 0,
                    'msg' => 'not set configration',
                ];
                return $res;
            }
        } catch (\Exception $e) {
            $res = [
                'flag' => 0,
                'msg' => $e->getMessage(),
            ];
            return $res;
        }
    }
}

// Delete Image
if (!function_exists('deleteFile')) {
    function deleteFile($path)
    {
        if (checkFile($path)) {
            $fileSize = storedFileSize($path);
            $storage_settings = getCompanyAllSettings();
            if (isset($storage_settings['storage_setting'])) {
                if ($storage_settings['storage_setting'] == 'local') {
                    if (file_exists(public_path($path))) {
                        $deleted = File::delete(public_path($path));
                        if ($deleted) {
                            releaseTenantStorageUsage($fileSize, currentTenantId());
                        }
                        return $deleted;
                    }

                    $deleted = File::delete(base_path($path));
                    if ($deleted) {
                        releaseTenantStorageUsage($fileSize, currentTenantId());
                    }
                    return $deleted;
                } else {
                    if ($storage_settings['storage_setting'] == 's3') {
                        config(
                            [
                                'filesystems.disks.s3.key' => $storage_settings['s3_key'],
                                'filesystems.disks.s3.secret' => $storage_settings['s3_secret'],
                                'filesystems.disks.s3.region' => $storage_settings['s3_region'],
                                'filesystems.disks.s3.bucket' => $storage_settings['s3_bucket'],
                                // 'filesystems.disks.s3.url' => $storage_settings['s3_url'],
                                // 'filesystems.disks.s3.endpoint' => $storage_settings['s3_endpoint'],
                            ]
                        );
                    } else if ($storage_settings['storage_setting'] == 'wasabi') { {
                            config(
                                [
                                    'filesystems.disks.wasabi.key' => $storage_settings['wasabi_key'],
                                    'filesystems.disks.wasabi.secret' => $storage_settings['wasabi_secret'],
                                    'filesystems.disks.wasabi.region' => $storage_settings['wasabi_region'],
                                    'filesystems.disks.wasabi.bucket' => $storage_settings['wasabi_bucket'],
                                    'filesystems.disks.wasabi.root' => $storage_settings['wasabi_root'],
                                    'filesystems.disks.wasabi.endpoint' => $storage_settings['wasabi_url']
                                ]
                            );
                        }
                    }
                    $deleted = Storage::disk($storage_settings['storage_setting'])->delete($path);
                    if ($deleted) {
                        releaseTenantStorageUsage($fileSize, currentTenantId());
                    }
                    return $deleted;
                }
            }
        }
    }
}


// Fetch the Image
if (!function_exists('getFile')) {
    function getFile($path)
    {
        $storageSettings = getCompanyAllSettings();
        if (isset($storageSettings['storage_setting']) && $storageSettings['storage_setting'] == 's3') {
            config(
                [
                    'filesystems.disks.s3.key' => $storageSettings['s3_key'],
                    'filesystems.disks.s3.secret' => $storageSettings['s3_secret'],
                    'filesystems.disks.s3.region' => $storageSettings['s3_region'],
                    'filesystems.disks.s3.bucket' => $storageSettings['s3_bucket'],
                    'filesystems.disks.s3.url' => $storageSettings['s3_url'],
                    'filesystems.disks.s3.endpoint' => $storageSettings['s3_endpoint'],
                ]
            );
            return Storage::disk('s3')->url($path);
        } else if (isset($storageSettings['storage_setting']) && $storageSettings['storage_setting'] == 'wasabi') {

            config(
                [
                    'filesystems.disks.wasabi.key' => $storageSettings['wasabi_key'],
                    'filesystems.disks.wasabi.secret' => $storageSettings['wasabi_secret'],
                    'filesystems.disks.wasabi.region' => $storageSettings['wasabi_region'],
                    'filesystems.disks.wasabi.bucket' => $storageSettings['wasabi_bucket'],
                    'filesystems.disks.wasabi.root' => $storageSettings['wasabi_root'],
                    'filesystems.disks.wasabi.endpoint' => $storageSettings['wasabi_url']
                ]
            );

            return Storage::disk('wasabi')->url($path);
        } else {
            if (!file_exists(public_path($path)) && file_exists(base_path($path))) {
                File::ensureDirectoryExists(dirname(public_path($path)));
                @copy(base_path($path), public_path($path));
            }
            return asset($path);
        }
    }
}


// Get sidebar Logo
if (!function_exists('getSidebarLogo')) {
    function getSidebarLogo()
    {
        if (Auth::check() && Auth::user()->isPlatformOwner()) {
            return 'uploads/logo/platform-owner-logo.svg';
        }

        $companySettings = getCompanyAllSettings();
        if ((isset($companySettings['cust_darklayout']) ? $companySettings['cust_darklayout'] : 'off') == 'on') {
            if (!empty($companySettings['light_logo'])) {
                if (checkFile($companySettings['light_logo'])) {
                    return $companySettings['light_logo'];
                } else {
                    return 'uploads/logo/logo-light.png';
                }
            } else {
                return 'uploads/logo/logo-light.png';
            }
        } else {
            if (!empty($companySettings['dark_logo'])) {
                if (checkFile($companySettings['dark_logo'])) {
                    return $companySettings['dark_logo'];
                } else {
                    return 'uploads/logo/logo-dark.png';
                }
            } else {
                return 'uploads/logo/logo-dark.png';
            }
        }
    }
}


// Get Favicon
if (!function_exists('getFavIcon')) {
    function getFavIcon()
    {
        if (Auth::check() && Auth::user()->isPlatformOwner()) {
            return 'uploads/logo/platform-owner-icon.svg';
        }

        $companySettings = getCompanyAllSettings();
        if (!empty($companySettings['favicon'])) {
            if (checkFile($companySettings['favicon'])) {
                return $companySettings['favicon'];
            } else {
                return 'uploads/logo/favicon.png';
            }
        } else {
            return 'uploads/logo/favicon.png';
        }
    }
}



// Count Cache Size
if (!function_exists('getCacheSize')) {
    function getCacheSize()
    {
        $file_size = 0;
        foreach (File::allFiles(storage_path('/framework')) as $file) {
            $file_size += $file->getSize();
        }
        $file_size = number_format($file_size / 1000000, 4);
        return $file_size;
    }
}

// Get All Languages
if (!function_exists('defaultLanguages')) {
    function defaultLanguages()
    {
        return [
            "ar" => "Arabic",
            "zh" => "Chinese",
            "da" => "Danish",
            "de" => "German",
            "en" => "English",
            "es" => "Spanish",
            "fr" => "French",
            "he" => "Hebrew",
            "it" => "Italian",
            "ja" => "Japanese",
            "nl" => "Dutch",
            "pl" => "Polish",
            "pt" => "Portuguese",
            "ru" => "Russian",
            "tr" => "Turkish",
            "pt-br" => "Portuguese(Brazil)",
        ];
    }
}

if (!function_exists('languages')) {
    function languages()
    {
        $settings = getCompanyAllSettings();
        try {
            $disableLanguages = isset($settings['disable_lang']) && !empty($settings['disable_lang']) ? explode(',', $settings['disable_lang']) : [];
            $languages = Languages::whereNotIn('code', $disableLanguages)->pluck('fullName', 'code')->toArray();
            if (empty($languages)) {
                $languages = defaultLanguages();
            }
        } catch (Exception $e) {
            $languages = defaultLanguages();
        }
        return $languages;
    }
}

if (!function_exists('resolveLanguageSelection')) {
    function resolveLanguageSelection($lang = null)
    {
        $availableLanguages = languages();
        $lang = empty($lang) ? getActiveLanguage() : $lang;
        $lang = array_key_exists($lang, $availableLanguages) ? $lang : 'en';

        $language = Languages::where('code', $lang)->first();
        $languageLabel = $language?->fullName ?? ($availableLanguages[$lang] ?? strtoupper($lang));

        return [
            'lang' => $lang,
            'language' => $language,
            'languageLabel' => $languageLabel,
        ];
    }
}

// Get Current Active Language
if (!function_exists('getActiveLanguage')) {
    function getActiveLanguage()
    {
        if (Auth::check() && !empty(Auth::user()->lang)) {
            $language = Auth::user()->lang;
        } else {
            $settings = getCompanyAllSettings();
            $language = isset($settings['default_language']) ? $settings['default_language'] : 'en';
        }

        return $language;
    }
}

if (!function_exists('dashboardHomeRoute')) {
    function dashboardHomeRoute()
    {
        if (Auth::check()) {
            $routeName = resolvePortalLandingRouteName(Auth::user());

            if ($routeName) {
                return route($routeName);
            }
        }

        return route('login');
    }
}

if (!function_exists('portalRoleName')) {
    function portalRoleName($user = null): ?string
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            return null;
        }

        if ($user->isPlatformOwner()) {
            return User::ROLE_PLATFORM_OWNER;
        }

        if ($user->isSuperAdmin()) {
            return User::ROLE_SUPER_ADMIN;
        }

        if ($user->isStudioAdmin()) {
            return User::ROLE_STUDIO_ADMIN;
        }

        if ($user->isEmployee()) {
            return User::ROLE_EMPLOYEE;
        }

        return $user->type ?: null;
    }
}

if (!function_exists('canonicalAppUrl')) {
    function canonicalAppUrl(): string
    {
        return rtrim(config('app.url', url('/')), '/');
    }
}

if (!function_exists('logPortalAccessFailure')) {
    function logPortalAccessFailure(string $reason, $user = null, array $context = []): void
    {
        $user = $user ?: Auth::user();

        Log::warning('Portal access failure', array_merge([
            'reason' => $reason,
            'user_id' => $user?->id,
            'role' => portalRoleName($user),
            'intended_route' => optional(request()->route())->getName(),
            'path' => request()->path(),
        ], $context));
    }
}

if (!function_exists('canAccessPlatformPortal')) {
    function canAccessPlatformPortal($user = null): bool
    {
        $user = $user ?: Auth::user();
        $user?->loadMissing('roles.permissions', 'permissions');

        return (bool) $user && $user->isPlatformOwner();
    }
}

if (!function_exists('canAccessTenantDashboard')) {
    function canAccessTenantDashboard($user = null): bool
    {
        $user = $user ?: Auth::user();
        $user?->loadMissing('roles.permissions', 'permissions');

        return (bool) $user
            && !$user->isPlatformOwner()
            && ($user->isSuperAdmin() || $user->isAbleTo('dashboard manage'));
    }
}

if (!function_exists('canAccessConversationPortal')) {
    function canAccessConversationPortal($user = null): bool
    {
        $user = $user ?: Auth::user();
        $user?->loadMissing('roles.permissions', 'permissions');

        return (bool) $user
            && !$user->isPlatformOwner()
            && $user->isAbleTo('ticket manage');
    }
}

if (!function_exists('canAccessSeatRequestsPortal')) {
    function canAccessSeatRequestsPortal($user = null): bool
    {
        $user = $user ?: Auth::user();
        $user?->loadMissing('roles.permissions', 'permissions');

        return (bool) $user
            && !$user->isPlatformOwner()
            && ($user->isSuperAdmin() || $user->isStudioAdmin());
    }
}

if (!function_exists('canAccessPortalRoute')) {
    function canAccessPortalRoute(string $routeName, $user = null): bool
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            return false;
        }

        return match (true) {
            str_starts_with($routeName, 'platform.') => canAccessPlatformPortal($user),
            $routeName === 'admin.dashboard' => canAccessTenantDashboard($user),
            $routeName === 'admin.new.chat' => canAccessConversationPortal($user),
            in_array($routeName, ['admin.billing.index', 'admin.billing.checkout'], true) => (bool) $user && $user->isSuperAdmin(),
            $routeName === 'admin.seat-requests.index' => $user->isSuperAdmin() && canAccessSeatRequestsPortal($user),
            $routeName === 'admin.seat-requests.mine' => $user->isStudioAdmin() && canAccessSeatRequestsPortal($user),
            str_starts_with($routeName, 'notifications.') => true,
            default => false,
        };
    }
}

if (!function_exists('resolvePortalLandingRouteName')) {
    function resolvePortalLandingRouteName($user = null): ?string
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            return null;
        }

        if (tenantOwnerRequiresBillingOnlyAccess($user)) {
            return 'admin.billing.index';
        }

        $preferredRoutes = [];

        if ($user->isPlatformOwner()) {
            $preferredRoutes[] = 'platform.dashboard';
        } elseif ($user->isEmployee()) {
            $preferredRoutes[] = 'admin.new.chat';
            $preferredRoutes[] = 'admin.dashboard';
        } else {
            $preferredRoutes[] = 'admin.dashboard';
            $preferredRoutes[] = 'admin.new.chat';
        }

        if ($user->isStudioAdmin()) {
            $preferredRoutes[] = 'admin.seat-requests.mine';
        }

        if ($user->isSuperAdmin()) {
            $preferredRoutes[] = 'admin.seat-requests.index';
        }

        foreach (array_unique($preferredRoutes) as $routeName) {
            if (canAccessPortalRoute($routeName, $user)) {
                return $routeName;
            }
        }

        return null;
    }
}

if (!function_exists('resolvePortalLandingUrl')) {
    function resolvePortalLandingUrl($user = null): ?string
    {
        $routeName = resolvePortalLandingRouteName($user);

        return $routeName ? route($routeName) : null;
    }
}


// set SMTP in Config
if (!function_exists('setSMTPConfig')) {
    function setSMTPConfig($settings = null)
    {
        $settings = array_merge(companySettingDefaults(), is_array($settings) ? $settings : getCompanyAllSettings());

        config([
            'mail.default' => $settings['mail_driver'] ?: 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $settings['mail_host'] ?: '127.0.0.1',
            'mail.mailers.smtp.port' => $settings['mail_port'] ?: '1025',
            'mail.mailers.smtp.encryption' => $settings['mail_encryption'] ?: null,
            'mail.mailers.smtp.username' => $settings['mail_username'] ?: null,
            'mail.mailers.smtp.password' => $settings['mail_password'] ?: null,
            'mail.from.address' => $settings['mail_from_address'] ?: 'hello@example.com',
            'mail.from.name' => $settings['mail_from_name'] ?: config('app.name', 'TicketGo'),
        ]);
    }
}

if (!function_exists('smtpSettingsConfigured')) {
    function smtpSettingsConfigured($settings = null): bool
    {
        $settings = array_merge(companySettingDefaults(), is_array($settings) ? $settings : getCompanyAllSettings());

        return !empty($settings['mail_driver'])
            && !empty($settings['mail_host'])
            && !empty($settings['mail_port'])
            && !empty($settings['mail_from_address'])
            && !empty($settings['mail_from_name']);
    }
}


// fetch the countries flags
if (!function_exists('flagOfCountry')) {
    function flagOfCountry()
    {
        $arr = [
            'ar' => '🇦🇪 ar',
            'da' => '🇩🇰 da',
            'de' => '🇩🇪 de',
            'es' => '🇪🇸 es',
            'fr' => '🇫🇷 fr',
            'it' => '🇮🇹 it',
            'ja' => '🇯🇵 ja',
            'nl' => '🇳🇱 nl',
            'pl' => '🇵🇱 pl',
            'ru' => '🇷🇺 ru',
            'pt' => '🇵🇹 pt',
            'en' => '🇮🇳 en',
            'tr' => '🇹🇷 tr',
            'pt-br' => '🇵🇹 pt-br',
            'zh' => '🇨🇳 zh',
            'he' => '🇮🇱 he',

        ];
        return $arr;
    }
}


// Create the Category Tree Structure
if (!function_exists('buildCategoryTree')) {
    function buildCategoryTree($categories, $parentId = 0, $prefix = '')
    {
        $tree = [];
        foreach ($categories as $category) {
            if ($category->parent_id == $parentId) {
                $tree[] = [
                    'id' => $category->id,
                    'name' => $prefix . $category->name,
                ];
                $tree = array_merge($tree, buildCategoryTree($categories, $category->id, $prefix . '&nbsp;&nbsp;&nbsp;&nbsp;'));
            }
        }
        return $tree;
    }
}

// This for API AddOn
if (!function_exists('buildNestedCategoryTree')) {
    function buildNestedCategoryTree($categories, $parentId = 0)
    {
        $tree = [];
        foreach ($categories->where('parent_id', $parentId) as $category) {
            $tree[] = [
                'id' => $category->id,
                'name' => $category->name,
                'children' => buildNestedCategoryTree($categories, $category->id)
            ];
        }
        return $tree;
    }
}


// Generate Unique Slug
if (!function_exists('generateUniqueSlug')) {
    function generateUniqueSlug($name, $model, $field = 'slug')
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $count = 1;
        while ($model->where($field, $slug)->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }
        return $slug;
    }
}

// get the Creator
if (!function_exists('creatorId')) {
    function creatorId()
    {
        if (!Auth::check()) {
            return 1;
        }

        $user = Auth::user();

        if ($user->isPlatformOwner()) {
            return User::query()->whereIn('type', [User::ROLE_SUPER_ADMIN, 'admin'])->orderBy('id')->value('id') ?: $user->id;
        }

        return $user->isSuperAdmin() ? $user->id : $user->rootOwnerId();
    }
}

if (!function_exists('defaultTenantId')) {
    function defaultTenantId()
    {
        return Tenant::query()->orderBy('id')->value('id');
    }
}

if (!function_exists('currentTenantId')) {
    function currentTenantId($user = null)
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            return defaultTenantId();
        }

        if ($user->isPlatformOwner()) {
            return null;
        }

        return $user->tenant_id ?: defaultTenantId();
    }
}

if (!function_exists('currentTenant')) {
    function currentTenant($user = null)
    {
        $tenantId = currentTenantId($user);

        return $tenantId ? Tenant::find($tenantId) : null;
    }
}

if (!function_exists('tenantLifecycleStatus')) {
    function tenantLifecycleStatus($tenantOrUser = null): ?string
    {
        if ($tenantOrUser instanceof Tenant) {
            return $tenantOrUser->lifecycle_status ?: null;
        }

        $tenant = currentTenant($tenantOrUser);

        return $tenant?->lifecycle_status ?: null;
    }
}

if (!function_exists('tenantIsSuspended')) {
    function tenantIsSuspended($tenantOrUser = null): bool
    {
        return tenantLifecycleStatus($tenantOrUser) === 'suspended';
    }
}

if (!function_exists('tenantOwnerRequiresBillingOnlyAccess')) {
    function tenantOwnerRequiresBillingOnlyAccess($user = null): bool
    {
        $user = $user ?: Auth::user();

        return (bool) $user
            && !$user->isPlatformOwner()
            && $user->isSuperAdmin()
            && tenantIsSuspended($user);
    }
}

if (!function_exists('suspendedTenantOwnerAllowedRoutes')) {
    function suspendedTenantOwnerAllowedRoutes(): array
    {
        return [
            'admin.billing.index',
            'admin.billing.checkout',
            'notifications.index',
            'notifications.count',
            'notifications.dropdown',
            'notifications.mark-all-read',
            'notifications.mark-read',
        ];
    }
}

if (!function_exists('canAccessSuspendedTenantOwnerRoute')) {
    function canAccessSuspendedTenantOwnerRoute(?string $routeName): bool
    {
        return $routeName !== null && in_array($routeName, suspendedTenantOwnerAllowedRoutes(), true);
    }
}

if (!function_exists('tenantOwnerId')) {
    function tenantOwnerId($user = null)
    {
        $tenant = currentTenant($user);

        return $tenant?->owner_user_id;
    }
}

if (!function_exists('defaultStudioId')) {
    function defaultStudioId()
    {
        $tenantId = currentTenantId();

        return Studio::query()
            ->when($tenantId, function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId);
            })
            ->orderBy('id')
            ->value('id');
    }
}

if (!function_exists('currentStudioId')) {
    function currentStudioId($user = null)
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            return defaultStudioId();
        }

        if (!empty($user->studio_id)) {
            return (int) $user->studio_id;
        }

        return defaultStudioId();
    }
}

if (!function_exists('accessibleStudioIds')) {
    function accessibleStudioIds($user = null)
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            $defaultStudioId = defaultStudioId();
            return $defaultStudioId ? [$defaultStudioId] : [];
        }

        if ($user->isPlatformOwner()) {
            return [];
        }

        if ($user->isSuperAdmin()) {
            return Studio::query()
                ->when(currentTenantId($user), function ($query) use ($user) {
                    $query->where('tenant_id', currentTenantId($user));
                })
                ->pluck('id')
                ->toArray();
        }

        return currentStudioId($user) ? [currentStudioId($user)] : [];
    }
}

if (!function_exists('applyStudioScope')) {
    function applyStudioScope($query, $column = 'studio_id', $user = null)
    {
        $studioIds = accessibleStudioIds($user);
        if (!empty($studioIds)) {
            $query->whereIn($column, $studioIds);
        }

        return $query;
    }
}

if (!function_exists('getStudioAdminsQuery')) {
    function getStudioAdminsQuery($studioId = null)
    {
        $studioId = $studioId ?: currentStudioId();

        return User::query()
            ->when(currentTenantId(), function ($query, $tenantId) {
                $query->where('tenant_id', $tenantId);
            })
            ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
            ->when($studioId, function ($query) use ($studioId) {
                $query->where('studio_id', $studioId);
            });
    }
}

if (!function_exists('getStudioEmployeesQuery')) {
    function getStudioEmployeesQuery($studioId = null)
    {
        $studioId = $studioId ?: currentStudioId();

        return User::query()
            ->when(currentTenantId(), function ($query, $tenantId) {
                $query->where('tenant_id', $tenantId);
            })
            ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
            ->when($studioId, function ($query) use ($studioId) {
                $query->where('studio_id', $studioId);
            });
    }
}

if (!function_exists('activeTenantSubscription')) {
    function activeTenantSubscription($tenantId = null)
    {
        $tenantId = $tenantId ?: currentTenantId();

        if (!$tenantId) {
            return null;
        }

        return TenantSubscription::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['active', 'trialing'])
            ->latest('starts_at')
            ->latest('id')
            ->first();
    }
}

if (!function_exists('tenantPurchasedSeats')) {
    function tenantPurchasedSeats($tenantId = null): int
    {
        return (int) optional(activeTenantSubscription($tenantId))->seat_limit_snapshot;
    }
}

if (!function_exists('tenantPurchasedStorageBytes')) {
    function tenantPurchasedStorageBytes($tenantId = null): int
    {
        return (int) optional(activeTenantSubscription($tenantId))->storage_limit_bytes_snapshot;
    }
}

if (!function_exists('tenantUsedSeats')) {
    function tenantUsedSeats($tenantId = null, $excludeUserId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        return User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_enable_login', 1)
            ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent', User::ROLE_EMPLOYEE, 'customer'])
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->count();
    }
}

if (!function_exists('tenantActiveEmployeeSeats')) {
    function tenantActiveEmployeeSeats($tenantId = null, $excludeUserId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        return User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_enable_login', 1)
            ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->count();
    }
}

if (!function_exists('tenantActiveStudioAdminSeats')) {
    function tenantActiveStudioAdminSeats($tenantId = null, $excludeUserId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        return User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_enable_login', 1)
            ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->count();
    }
}

if (!function_exists('tenantAllocatedEmployeeSeats')) {
    function tenantAllocatedEmployeeSeats($tenantId = null, $excludeStudioAdminId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        return (int) StudioManagerAllocation::query()
            ->where('tenant_id', $tenantId)
            ->whereHas('studioAdmin', function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId)
                    ->where('is_enable_login', 1)
                    ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent']);
            })
            ->when($excludeStudioAdminId, function ($query) use ($excludeStudioAdminId) {
                $query->where('studio_admin_user_id', '!=', $excludeStudioAdminId);
            })
            ->sum('employee_limit');
    }
}

if (!function_exists('tenantAvailableSeats')) {
    function tenantAvailableSeats($tenantId = null): int
    {
        return max(tenantPurchasedSeats($tenantId) - tenantUsedSeats($tenantId), 0);
    }
}

if (!function_exists('tenantAllocatableEmployeeSeats')) {
    function tenantAllocatableEmployeeSeats($tenantId = null, $excludeStudioAdminId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();

        return max(
            tenantPurchasedSeats($tenantId)
            - tenantActiveStudioAdminSeats($tenantId, $excludeStudioAdminId)
            - tenantAllocatedEmployeeSeats($tenantId, $excludeStudioAdminId),
            0
        );
    }
}

if (!function_exists('seatConsumingRoleNames')) {
    function seatConsumingRoleNames(): array
    {
        return [User::ROLE_STUDIO_ADMIN, 'agent', User::ROLE_EMPLOYEE, 'customer'];
    }
}

if (!function_exists('roleConsumesTenantSeat')) {
    function roleConsumesTenantSeat($roleName): bool
    {
        return in_array($roleName, seatConsumingRoleNames(), true);
    }
}

if (!function_exists('userConsumesTenantSeat')) {
    function userConsumesTenantSeat(?User $user): bool
    {
        return $user
            && (int) $user->is_enable_login === 1
            && roleConsumesTenantSeat($user->type);
    }
}

if (!function_exists('managerAllocation')) {
    function managerAllocation($studioAdminUserId = null): ?StudioManagerAllocation
    {
        $studioAdminUserId = $studioAdminUserId ?: Auth::id();

        if (!$studioAdminUserId) {
            return null;
        }

        return StudioManagerAllocation::query()
            ->where('studio_admin_user_id', $studioAdminUserId)
            ->first();
    }
}

if (!function_exists('managerEmployeeLimit')) {
    function managerEmployeeLimit($studioAdminUserId = null): int
    {
        return (int) optional(managerAllocation($studioAdminUserId))->employee_limit;
    }
}

if (!function_exists('managerUsedEmployeeSeats')) {
    function managerUsedEmployeeSeats($studioAdminUserId = null, $excludeUserId = null): int
    {
        $studioAdminUserId = $studioAdminUserId ?: Auth::id();
        $studioAdmin = $studioAdminUserId ? User::find($studioAdminUserId) : null;

        if (!$studioAdmin) {
            return 0;
        }

        return User::query()
            ->where('parent', $studioAdminUserId)
            ->where('tenant_id', $studioAdmin->tenant_id)
            ->where('is_enable_login', 1)
            ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->count();
    }
}

if (!function_exists('tenantSeatSummary')) {
    function tenantSeatSummary($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();

        $purchased = tenantPurchasedSeats($tenantId);
        $managerSeats = tenantActiveStudioAdminSeats($tenantId);
        $employeeSeats = tenantActiveEmployeeSeats($tenantId);
        $used = $managerSeats + $employeeSeats;
        $allocatedEmployeeSeats = tenantAllocatedEmployeeSeats($tenantId);

        return [
            'purchased' => $purchased,
            'used' => $used,
            'available' => max($purchased - $used, 0),
            'manager_seats_used' => $managerSeats,
            'employee_seats_used' => $employeeSeats,
            'allocated_employee_seats' => $allocatedEmployeeSeats,
            'allocatable_employee_seats' => max($purchased - $managerSeats - $allocatedEmployeeSeats, 0),
            'mismatch' => $used !== tenantUsedSeats($tenantId),
        ];
    }
}

if (!function_exists('tenantUserSummary')) {
    function tenantUserSummary($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();

        if (!$tenantId) {
            return [
                'all_users' => 0,
                'licensed_active_users' => 0,
                'disabled_or_unlicensed_users' => 0,
                'studio_admin_users' => 0,
                'employee_users' => 0,
            ];
        }

        $users = User::query()
            ->where('tenant_id', $tenantId)
            ->get(['id', 'type', 'is_enable_login']);

        $licensedActive = $users->filter(function (User $user) {
            return userConsumesTenantSeat($user);
        })->count();

        $studioAdmins = $users->filter(function (User $user) {
            return $user->isStudioAdmin();
        })->count();

        $employees = $users->filter(function (User $user) {
            return $user->isEmployee();
        })->count();

        return [
            'all_users' => $users->count(),
            'licensed_active_users' => $licensedActive,
            'disabled_or_unlicensed_users' => max($users->count() - $licensedActive, 0),
            'studio_admin_users' => $studioAdmins,
            'employee_users' => $employees,
        ];
    }
}

if (!function_exists('tenantUserSyncDiagnostics')) {
    function tenantUserSyncDiagnostics($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();
        $service = app(\App\Services\TenantUserOwnershipService::class);

        if (!$tenantId) {
            return [
                'users_missing_manager_assignment' => 0,
                'users_with_inactive_or_invalid_manager' => 0,
                'allocation_overflow_cases' => 0,
                'seat_summary_mismatch' => false,
            ];
        }

        $employees = User::query()
            ->with('parentUser')
            ->where('tenant_id', $tenantId)
            ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
            ->get();

        $missingManagerAssignment = 0;
        $inactiveOrInvalidManager = 0;

        foreach ($employees as $employee) {
            if (!$employee->parentUser) {
                $missingManagerAssignment++;
                continue;
            }

            if (!$service->hasValidManagerOwner($employee, $employee->parentUser)) {
                $inactiveOrInvalidManager++;
            }
        }

        $allocationOverflowCases = StudioManagerAllocation::query()
            ->where('tenant_id', $tenantId)
            ->get()
            ->filter(function ($allocation) {
                return managerUsedEmployeeSeats($allocation->studio_admin_user_id) > (int) $allocation->employee_limit;
            })
            ->count();

        $seatSummary = tenantSeatSummary($tenantId);

        return [
            'users_missing_manager_assignment' => $missingManagerAssignment,
            'users_with_inactive_or_invalid_manager' => $inactiveOrInvalidManager,
            'allocation_overflow_cases' => $allocationOverflowCases,
            'seat_summary_mismatch' => (bool) $seatSummary['mismatch'],
        ];
    }
}

if (!function_exists('managerAvailableEmployeeSlots')) {
    function managerAvailableEmployeeSlots($studioAdminUserId = null): int
    {
        return max(managerEmployeeLimit($studioAdminUserId) - managerUsedEmployeeSeats($studioAdminUserId), 0);
    }
}

if (!function_exists('tenantCanConsumeSeat')) {
    function tenantCanConsumeSeat($tenantId = null, $additionalSeats = 1, $excludeUserId = null): bool
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return true;
        }

        return tenantUsedSeats($tenantId, $excludeUserId) + $additionalSeats <= tenantPurchasedSeats($tenantId);
    }
}

if (!function_exists('tenantCanAllocateEmployeeSeats')) {
    function tenantCanAllocateEmployeeSeats($tenantId = null, $requestedSeats = 0, $excludeStudioAdminId = null): bool
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return true;
        }

        return tenantAllocatableEmployeeSeats($tenantId, $excludeStudioAdminId) >= $requestedSeats;
    }
}

if (!function_exists('managerCanCreateEmployee')) {
    function managerCanCreateEmployee($studioAdminUserId = null, $additionalSeats = 1, $excludeUserId = null): bool
    {
        $studioAdminUserId = $studioAdminUserId ?: Auth::id();
        $user = $studioAdminUserId ? User::find($studioAdminUserId) : null;

        if (!$user || !$user->isStudioAdmin()) {
            return false;
        }

        return managerUsedEmployeeSeats($studioAdminUserId, $excludeUserId) + $additionalSeats <= managerEmployeeLimit($studioAdminUserId)
            && tenantCanConsumeSeat($user->tenant_id, $additionalSeats, $excludeUserId);
    }
}

if (!function_exists('ensureTenantStorageSnapshot')) {
    function ensureTenantStorageSnapshot($tenantId = null): ?StorageUsageSnapshot
    {
        $tenantId = $tenantId ?: currentTenantId();

        if (!$tenantId) {
            return null;
        }

        return StorageUsageSnapshot::query()->firstOrCreate(
            ['tenant_id' => $tenantId],
            ['used_bytes' => 0, 'synced_at' => now()]
        );
    }
}

if (!function_exists('tenantUsedStorageBytes')) {
    function tenantUsedStorageBytes($tenantId = null): int
    {
        return (int) optional(ensureTenantStorageSnapshot($tenantId))->used_bytes;
    }
}

if (!function_exists('defaultTenantAssetPaths')) {
    function defaultTenantAssetPaths(): array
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
}

if (!function_exists('normalizeStoredFilePaths')) {
    function normalizeStoredFilePaths($value): array
    {
        if (blank($value)) {
            return [];
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return normalizeStoredFilePaths($decoded);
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
}

if (!function_exists('tenantTrackedFilePaths')) {
    function tenantTrackedFilePaths($tenantId = null): array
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
            $paths = array_merge($paths, normalizeStoredFilePaths($attachments));
        }

        foreach (Conversion::query()->where('tenant_id', $tenantId)->pluck('attachments') as $attachments) {
            $paths = array_merge($paths, normalizeStoredFilePaths($attachments));
        }

        return collect($paths)
            ->filter(function ($path) {
                return is_string($path)
                    && Str::startsWith($path, 'uploads/')
                    && !in_array($path, defaultTenantAssetPaths(), true);
            })
            ->unique()
            ->values()
            ->all();
    }
}

if (!function_exists('syncTenantStorageUsage')) {
    function syncTenantStorageUsage($tenantId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        $totalBytes = collect(tenantTrackedFilePaths($tenantId))
            ->sum(function ($path) {
                return storedFileSize($path);
            });

        $snapshot = ensureTenantStorageSnapshot($tenantId);
        if (!$snapshot) {
            return 0;
        }

        $snapshot->used_bytes = max((int) $totalBytes, 0);
        $snapshot->synced_at = now();
        $snapshot->save();

        return (int) $snapshot->used_bytes;
    }
}

if (!function_exists('tenantRemainingStorageBytes')) {
    function tenantRemainingStorageBytes($tenantId = null): int
    {
        return max(tenantPurchasedStorageBytes($tenantId) - tenantUsedStorageBytes($tenantId), 0);
    }
}

if (!function_exists('tenantStorageSummary')) {
    function tenantStorageSummary($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();
        $used = tenantUsedStorageBytes($tenantId);
        $purchased = tenantPurchasedStorageBytes($tenantId);

        return [
            'used_bytes' => $used,
            'purchased_bytes' => $purchased,
            'remaining_bytes' => max($purchased - $used, 0),
            'used_gb' => round($used / 1073741824, 2),
            'purchased_gb' => round($purchased / 1073741824, 2),
            'remaining_gb' => round(max($purchased - $used, 0) / 1073741824, 2),
        ];
    }
}

if (!function_exists('formatStorageSize')) {
    function formatStorageSize(int $bytes, int $precision = 2): string
    {
        $bytes = max($bytes, 0);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        if ($bytes === 0) {
            return '0 B';
        }

        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return number_format($value, $precision) . ' ' . $units[$power];
    }
}

if (!function_exists('recordTenantStorageUsage')) {
    function recordTenantStorageUsage(int $bytes, $tenantId = null): void
    {
        if ($bytes <= 0) {
            return;
        }

        $snapshot = ensureTenantStorageSnapshot($tenantId);
        if (!$snapshot) {
            return;
        }

        $snapshot->used_bytes += $bytes;
        $snapshot->synced_at = now();
        $snapshot->save();
    }
}

if (!function_exists('releaseTenantStorageUsage')) {
    function releaseTenantStorageUsage(int $bytes, $tenantId = null): void
    {
        if ($bytes <= 0) {
            return;
        }

        $snapshot = ensureTenantStorageSnapshot($tenantId);
        if (!$snapshot) {
            return;
        }

        $snapshot->used_bytes = max($snapshot->used_bytes - $bytes, 0);
        $snapshot->synced_at = now();
        $snapshot->save();
    }
}

if (!function_exists('storedFileSize')) {
    function storedFileSize($path): int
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

if (!function_exists('getDefaultStudioAdmin')) {
    function getDefaultStudioAdmin($studioId = null, $excludeUserId = null)
    {
        return getStudioAdminsQuery($studioId)
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->orderBy('id')
            ->first();
    }
}

if (!function_exists('ticketVisibleQuery')) {
    function ticketVisibleQuery($user = null)
    {
        $user = $user ?: Auth::user();
        $query = Ticket::query();

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isSuperAdmin()) {
            return $query->where('tenant_id', currentTenantId($user));
        }

        if ($user->isStudioAdmin()) {
            return $query->where('tenant_id', currentTenantId($user))->where('studio_id', currentStudioId($user));
        }

        return $query->where(function ($ticketQuery) use ($user) {
            $ticketQuery->where('created_by', $user->id)
                ->orWhere('email', $user->email)
                ->orWhereHas('assignedEmployees', function ($employeeQuery) use ($user) {
                    $employeeQuery->where('users.id', $user->id);
                });
        })->where('tenant_id', currentTenantId($user));
    }
}

// Get The  Module Wise All Permisison
if (!function_exists('getPermissionsByModule')) {
    function getPermissionsByModule($module)
    {
        $permissions = Permission::where('module', $module)->where('created_by', creatorId())->get();
        return $permissions;
    }
}


// Get the Parent Category From The Category Id
if (!function_exists('getParentCategory')) {
    function getParentCategory($categoryId)
    {
        $category = Category::where('id', $categoryId)->first();
        return $category->name;
    }
}


// Get Key Wise Company Settings
if (!function_exists('company_setting')) {
    function company_setting($key, $user_id = null)
    {
        if ($key) {
            $company_settings = getCompanyAllSettings($user_id);
            $setting = null;
            if (!empty($company_settings)) {
                $setting = (array_key_exists($key, $company_settings)) ? $company_settings[$key] : null;
            }
            return $setting;
        }
    }
}

// Get Children Category of parent Categpry
if (!function_exists('getChildreCategory')) {

    function getChildreCategory($categories, $parentId = 0)
    {
        $tree = [];
        foreach ($categories as $category) {
            if ($category->parent_id == $parentId) {
                $children = getChildreCategory($categories, $category->id);
                $tree[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'children' => $children,
                    'parent' => $category->parent_id,
                ];
            }
        }
        return $tree;
    }
}

// Assign Random Agent For The Ticket
if (!function_exists('getRandomAgent')) {
    function getRandomAgent($categoryId)
    {
        $category = Category::find($categoryId);
        if (!$category) {
            return getDefaultStudioAdmin();
        }

        $agents = getStudioAdminsQuery($category->studio_id)->get();
        if ($agents->isNotEmpty()) {
            $randomAgent = $agents->random();
            return $randomAgent;
        }
        // Current category agent not found the find previous category agent recursively
        if ($category->parent_id) {
            return getRandomAgent($category->parent_id);
        }

        // parent category agent not found then return default agent
        $defaultAgent = getDefaultStudioAdmin($category->studio_id);
        if ($defaultAgent) {
            return $defaultAgent;
        }
        return null;
    }
}

// get the Categorywise Agent
if (!function_exists('findAgentByCategory')) {
    function findAgentByCategory($categoryId)
    {
        $category = Category::find($categoryId);
        if ($category) {
            $agents = getStudioAdminsQuery($category->studio_id)->get();
            if ($agents->isNotEmpty()) {
                return $agents;
            }
            // call recursively
            if ($category->parent_id) {
                return findAgentByCategory($category->parent_id);
            }

            // parent category agent not found then return default agent
            $defauntAgent = getDefaultStudioAdmin($category->studio_id);
            if ($defauntAgent) {
                return collect([$defauntAgent]);
            }
            return null;
        }
    }
}

// get Activate Modules
if (!function_exists('getActiveModules')) {
    function getActiveModules($userId = null)
    {
        $defaultActivatedModules = User::$adminDefaultActivatedModules;
        $userActiveModules = []; // Default value.

        if ($userId !== null) {
            $user = User::find($userId);
        } else if (Auth::check() && Auth::user()->isSuperAdmin()) {
            $user = Auth::user();
        } else if (Auth::check()) {
            $user = User::where('id', creatorId())->first();
        }

        if (!empty($user)) {
            $enabledModules = array_values(AddOnFacade::activeModules());
            $userActiveModules = array_unique(array_merge($enabledModules, $defaultActivatedModules));
        }

        return $userActiveModules;
    }
}

// get the module based on module priority (High Priority Module Comes First)
if (!function_exists('getshowModuleList')) {
    function getshowModuleList()
    {
        $all = AddOnFacade::getOrdered();
        $list = [];
        foreach ($all as $module) {
            if ($module->display) {
                array_push($list, $module->name);
            }
        }
        return $list;
    }
}

// Check Module Is Active Or Not
if (!function_exists('moduleIsActive')) {
    function moduleIsActive($module, $userId = null)
    {
        if (AddOnFacade::has($module)) {
            $isModuleActive = AddOnFacade::isEnabled($module);
            if ($isModuleActive == false) {
                return false;
            }

            if ($userId !== null) {
                $user = User::find($userId);
            } else if (Auth::check() && Auth::user()->isSuperAdmin()) {
                $user = Auth::user();
            } else if (Auth::check()) {
                $user = User::where('id', creatorId())->first();
            }

            if (!empty($user)) {
                $active_module = getActiveModules($user->id);
                if ((count($active_module) > 0 && in_array($module, $active_module))) {
                    return true;
                }
                return false;
            }
            return true;
        } else {
            return false;
        }
    }
}


// clear the cache once enable the module
if (!function_exists('sideMenuCacheForget')) {
    function sideMenuCacheForget($type = null, $user_id = null)
    {
        if ($type == 'all') {
            Cache::flush();
        }

        if (!empty($user_id)) {
            $user = User::find($user_id);
        } else {
            $user = auth()->user();
        }
        if ($user->isSuperAdmin()) {
            $users = User::select('id')->where('created_by', $user->id)->pluck('id');
            foreach ($users as $id) {
                try {
                    $key = 'sidebar_menu_' . $id;
                    Cache::forget($key);
                } catch (\Exception $e) {
                    Log::error('comapnySettingCacheForget :' . $e->getMessage());
                }
            }
            try {
                $key = 'sidebar_menu_' . $user->id;
                Cache::forget($key);
            } catch (\Exception $e) {
                Log::error('comapnySettingCacheForget :' . $e->getMessage());
            }
            return true;
        }

        try {
            $key = 'sidebar_menu_' . $user->id;
            Cache::forget($key);
        } catch (\Exception $e) {
            Log::error('comapnySettingCacheForget :' . $e->getMessage());
        }

        return true;
    }
}

// Generate Response in JSON
if (!function_exists('error_res')) {
    function error_res($msg = "", $args = array())
    {
        $msg = $msg == "" ? "error" : $msg;
        $msg_id = 'error.' . $msg;
        $converted = \Lang::get($msg_id, $args);
        $msg = $msg_id == $converted ? $msg : $converted;
        $json = array(
            'flag' => 0,
            'msg' => $msg,
        );

        return $json;
    }
}

// Generate Response in JSON
if (!function_exists('success_res')) {
    function success_res($msg = "", $args = array())
    {
        $msg = $msg == "" ? "success" : $msg;
        $json = array(
            'flag' => 1,
            'msg' => $msg,
        );

        return $json;
    }
}

// // module alias name
if (!function_exists('moduleAliasName')) {
    function moduleAliasName($module_name)
    {
        static $addons = [];
        static $resultArray = [];
        if (count($addons) == 0 && count($resultArray) == 0) {
            $addons = AddOnFacade::all();
            $resultArray = array_reduce($addons, function ($carry, $item) {
                if (isset($item->name) && isset($item->alias)) {
                    $carry[$item->name] = $item->alias;
                }
                return $carry;
            }, []);
        }

        if ($module_name === 'general' || $module_name === 'General') {
            return $module_name;
        }
        $module = AddOnFacade::find($module_name);
        if (isset($resultArray)) {
            $module_name = array_key_exists($module_name, $resultArray) ? $resultArray[$module_name] : (!empty($module) ? $module->alias : $module_name);
        } elseif (!empty($module)) {
            $module_name = $module->alias;
        }
        return $module_name;
    }
}

// create a new languages for templates.
if (!function_exists('makeEmailLang')) {
    function makeEmailLang($lang)
    {
        $templates = NotificationTemplates::all();
        foreach ($templates as $template) {
            $default_lang = NotificationTemplateLangs::where('parent_id', '=', $template->id)->where('lang', 'LIKE', 'en')->first();
            $emailTemplateLang = new NotificationTemplateLangs();
            $emailTemplateLang->parent_id = $template->id;
            $emailTemplateLang->lang = $lang;
            $emailTemplateLang->subject = $default_lang->subject;
            $emailTemplateLang->content = $default_lang->content;
            $emailTemplateLang->variables = $default_lang->variables;
            $emailTemplateLang->save();
        }
    }
}

if (!function_exists('ticketAssignedUsers')) {
    function ticketAssignedUsers($ticket)
    {
        if (!$ticket) {
            return collect();
        }

        $ticket->loadMissing('assignedManagers', 'assignedEmployees', 'getAgentDetails');

        $users = collect();

        if ($ticket->relationLoaded('assignedManagers')) {
            $users = $users->merge($ticket->assignedManagers);
        }

        if ($ticket->relationLoaded('assignedEmployees')) {
            $users = $users->merge($ticket->assignedEmployees);
        }

        if ($ticket->is_assign && $ticket->getRelationValue('getAgentDetails')) {
            $users->push($ticket->getRelationValue('getAgentDetails'));
        }

        return $users
            ->filter()
            ->unique('id')
            ->values();
    }
}

// This Function is for Sending Common Email Template Base On The Email Notification Setting.
if (!function_exists('sendTicketEmail')) {
    function sendTicketEmail($templateName, $companySettings, $ticket, $request, &$error_msg)
    {
        if (!isset($companySettings[$templateName]) || $companySettings[$templateName] != 1) {
            return;
        }
        $ticketNumber = moduleIsActive('TicketNumber') ? Workdo\TicketNumber\Entities\TicketNumber::ticketNumberFormat($ticket->id) : $ticket->ticket_id;
        $uArr = [
            'ticket_name' => $ticket->name,
            'ticket_id' => $ticketNumber,
            'ticket_url' => route('home.view', ['id' => encrypt($ticket->ticket_id)]),
            'originalTicketId' => $ticket->id,
        ];
        switch ($templateName) {
            case 'Send Mail To Agent':
                $recipients = ticketAssignedUsers($ticket)
                    ->pluck('email')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                if (empty($recipients))
                    return;
                $uArr['email'] = $request->email;
                $recipientEmail = $recipients;
                break;
            case 'Send Mail To Customer':
                $uArr['email'] = $request->email;
                $recipientEmail = $request->email;
                break;
            case 'Send Mail To Admin':
                $agent = User::where('id', $ticket->is_assign)->first();
                $admin = User::query()
                    ->whereIn('type', [User::ROLE_SUPER_ADMIN, 'admin'])
                    ->where('created_by', 0)
                    ->first();
                if (!$admin)
                    return;
                $uArr['customer_email'] = $request->email;
                $uArr['agent_email'] = isset($agent->email) ? $agent->email : '---';
                $recipientEmail = $admin->email;
                break;
            case 'Reply Mail To Customer':
                unset($uArr['ticket_url']);
                $uArr['ticket_description'] = $request->reply_description;
                $recipientEmail = $ticket->email;
                break;
            case 'Reply Mail To Agent':
                $recipients = ticketAssignedUsers($ticket)
                    ->pluck('email')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                if (empty($recipients))
                    return;
                unset($uArr['ticket_url']);
                $uArr['ticket_description'] = $request->reply_description;
                $recipientEmail = $recipients;
                break;
            case 'Reply Mail To Admin':
                $agent = User::where('id', $ticket->is_assign)->first();
                $admin = User::query()
                    ->whereIn('type', [User::ROLE_SUPER_ADMIN, 'admin'])
                    ->where('created_by', 0)
                    ->first();
                if (!$admin)
                    return;
                $uArr['customer_email'] = $ticket->email;
                $uArr['agent_email'] = isset($agent->email) ? $agent->email : '---';
                $uArr['ticket_description'] = $request->reply_description;
                $recipientEmail = $admin->email;
                break;
            case 'Ticket Close':
                $uArr['customer_email'] = $request->email;
                $recipientEmail = $request->email;
                break;
            default:
                return;
        }

        $response = Utility::sendEmailTemplate(
            $templateName,
            is_array($recipientEmail) ? $recipientEmail : [$recipientEmail],
            $uArr
        );
        if ((isset($response) && isset($response['is_success'])) && $response['is_success'] == false) {
            $error_msg = $response['error'];
        }
    }
}
if (!function_exists('getAiModelName')) {
    function getAiModelName()
    {
        return [            
            'GPT-4 Series' => [
                'gpt-4o' => 'GPT-4o',
                'gpt-4-turbo' => 'GPT-4-Turbo',
                'gpt-4' => 'GPT-4',
                'gpt-4.1-nano' => 'GPT-4.1-Nano',
            ],
            'GPT-3.5 Series' => [
                'gpt-3.5-turbo' => 'GPT-3.5-Turbo',
                'gpt-3.5-turbo-instruct' => 'GPT-3.5-Turbo-Instruct',
            ],
        ];
    }
}

if (!function_exists('manageCreateTicketPusher')) {
    function manageCreateTicketPusher($ticket)
    {

        $settings = getCompanyAllSettings();
        if (
            isset($settings['CHAT_MODULE']) && $settings['CHAT_MODULE'] == 'yes' &&
            isset($settings['PUSHER_APP_KEY'], $settings['PUSHER_APP_CLUSTER'], $settings['PUSHER_APP_ID'], $settings['PUSHER_APP_SECRET']) &&
            !empty($settings['PUSHER_APP_KEY']) &&
            !empty($settings['PUSHER_APP_CLUSTER']) &&
            !empty($settings['PUSHER_APP_ID']) &&
            !empty($settings['PUSHER_APP_SECRET'])
        ) {
            $options = array(
                'cluster' => $settings['PUSHER_APP_CLUSTER'],
                'useTLS' => true,
            );

            $pusher = new Pusher(
                $settings['PUSHER_APP_KEY'],
                $settings['PUSHER_APP_SECRET'],
                $settings['PUSHER_APP_ID'],
                $options
            );

            $data = [
                'id' => $ticket->id,
                'tikcet_id' => $ticket->ticket_id,
                'name' => $ticket->name,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'created_at' => $ticket->created_at->diffForHumans(),
                'latestMessage' => $ticket->latestMessages($ticket->id),
                'unreadMessge' => $ticket->unreadMessge($ticket->id)->count(),
                'type' => $ticket->type,

            ];

            $channel = "new-ticket-1";
            $event = "new-ticket-event-1";
            $pusher->trigger($channel, $event, $data);
        }
    }
}
if (!function_exists('manageAdminToFrontPusher')) {
    function manageAdminToFrontPusher($conversion, $ticket)
    {
        $settings = getCompanyAllSettings();
        // **Pusher Notifications**
        if (
            isset($settings['CHAT_MODULE']) && $settings['CHAT_MODULE'] == 'yes' &&
            isset($settings['PUSHER_APP_KEY'], $settings['PUSHER_APP_CLUSTER'], $settings['PUSHER_APP_ID'], $settings['PUSHER_APP_SECRET']) &&
            !empty($settings['PUSHER_APP_KEY']) &&
            !empty($settings['PUSHER_APP_CLUSTER']) &&
            !empty($settings['PUSHER_APP_ID']) &&
            !empty($settings['PUSHER_APP_SECRET'])
        ) {
            $options = [
                'cluster' => $settings['PUSHER_APP_CLUSTER'],
                'useTLS' => true,
            ];

            $pusher = new Pusher(
                $settings['PUSHER_APP_KEY'],
                $settings['PUSHER_APP_SECRET'],
                $settings['PUSHER_APP_ID'],
                $options
            );

            $data = [
                'converstation' => $conversion,
                'replyByRole' => $conversion->replyBy()->type,
                'id' => $conversion->id,
                'ticket_id' => $conversion->ticket_id,
                'ticket_number' => $ticket->ticket_id,
                'new_message' => $conversion->description ?? '',
                'sender_name' => $conversion->replyBy()->name,
                'attachments' => json_decode($conversion->attachments),
                'timestamp' => \Carbon\Carbon::parse($conversion->created_at)->format('l h:ia'),
                'baseUrl' => env('APP_URL'),
            ];
            $channel = "ticket-reply-send-$ticket->ticket_id";
            $event = "ticket-reply-send-event-$ticket->ticket_id";
            if (strlen(json_encode($data)) > 10240) {
                Log::warning('Pusher payload too large for ticket: ' . $ticket->ticket_id);
            } else {
                $pusher->trigger($channel, $event, $data);
            }
        }
    }
}
if (!function_exists('manageFrontToAdminPusher')) {
    function manageFrontToAdminPusher($conversion,$ticket)
    {
        $settings = getCompanyAllSettings();
        // pusher
        if (
            isset($settings['CHAT_MODULE']) && $settings['CHAT_MODULE'] == 'yes' &&
            isset($settings['PUSHER_APP_KEY'], $settings['PUSHER_APP_CLUSTER'], $settings['PUSHER_APP_ID'], $settings['PUSHER_APP_SECRET']) &&
            !empty($settings['PUSHER_APP_KEY']) &&
            !empty($settings['PUSHER_APP_CLUSTER']) &&
            !empty($settings['PUSHER_APP_ID']) &&
            !empty($settings['PUSHER_APP_SECRET'])
        ) {
            $options = array(
                'cluster' => $settings['PUSHER_APP_CLUSTER'],
                'useTLS' => true,
            );

            $pusher = new Pusher(
                $settings['PUSHER_APP_KEY'],
                $settings['PUSHER_APP_SECRET'],
                $settings['PUSHER_APP_ID'],
                $options
            );

            $data = [
                'id' => $conversion->id,
                'tikcet_id' => $conversion->ticket_id,
                'ticket_unique_id' => $ticket->id,
                'new_message' => $conversion->description ?? '',
                'timestamp' => \Carbon\Carbon::parse($conversion->created_at)->format('l h:ia'),
                'sender_name' => $conversion->replyBy()->name,
                'attachments' => json_decode($conversion->attachments),
                'baseUrl' => env('APP_URL'),
                'latestMessage' => $ticket->latestMessages($ticket->id),
                'unreadMessge' => $ticket->unreadMessge($ticket->id)->count(),
            ];

            $recipientIds = ticketAssignedUsers($ticket)
                ->pluck('id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (empty($recipientIds) && !empty($ticket->created_by)) {
                $recipientIds = [(int) $ticket->created_by];
            }

            foreach ($recipientIds as $recipientId) {
                $channel = "ticket-reply-$recipientId";
                $event = "ticket-reply-event-$recipientId";
                $pusher->trigger($channel, $event, $data);
            }
        }
    }
}

if (!function_exists('broadcastTicketAssignmentPusher')) {
    function broadcastTicketAssignmentPusher($ticket, array $recipientIds = [])
    {
        $settings = getCompanyAllSettings();

        if (
            !(isset($settings['CHAT_MODULE']) && $settings['CHAT_MODULE'] == 'yes') ||
            empty($settings['PUSHER_APP_KEY']) ||
            empty($settings['PUSHER_APP_CLUSTER']) ||
            empty($settings['PUSHER_APP_ID']) ||
            empty($settings['PUSHER_APP_SECRET'])
        ) {
            return;
        }

        $recipientIds = collect($recipientIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        if (empty($recipientIds)) {
            $recipientIds = ticketAssignedUsers($ticket)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if (empty($recipientIds)) {
            return;
        }

        $pusher = new Pusher(
            $settings['PUSHER_APP_KEY'],
            $settings['PUSHER_APP_SECRET'],
            $settings['PUSHER_APP_ID'],
            [
                'cluster' => $settings['PUSHER_APP_CLUSTER'],
                'useTLS' => true,
            ]
        );

        $data = [
            'ticket_unique_id' => $ticket->id,
            'ticket_number' => $ticket->ticket_id,
            'subject' => $ticket->subject,
            'message' => __('Ticket assignment updated successfully.'),
            'manager_assignee_ids' => $ticket->assignedManagers()->pluck('users.id')->map(fn ($id) => (int) $id)->all(),
            'employee_assignee_ids' => $ticket->assignedEmployees()->pluck('users.id')->map(fn ($id) => (int) $id)->all(),
            'primary_manager_id' => (int) $ticket->is_assign,
        ];

        foreach ($recipientIds as $recipientId) {
            $channel = "ticket-reply-$recipientId";
            $event = "ticket-assignment-event-$recipientId";
            $pusher->trigger($channel, $event, $data);
        }
    }
}
