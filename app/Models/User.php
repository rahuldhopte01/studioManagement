<?php

namespace App\Models;

use App\Traits\UserTrait;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laratrust\Traits\HasRolesAndPermissions;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Laratrust\Contracts\LaratrustUser;

class User extends Authenticatable implements LaratrustUser
{
    use HasFactory, Notifiable, UserTrait, HasApiTokens, HasRolesAndPermissions;

    protected $fillable = [
        'name',
        'email',
        'password',
        'parent',
        'type',
        'is_enable_login',
        'avatar',
        'created_by',
        'studio_id',
        'tenant_id',
        'mobile_number',
    ];

    public static $adminDefaultActivatedModules = [];

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_STUDIO_ADMIN = 'studio_admin';
    public const ROLE_EMPLOYEE = 'employee';
    public const ROLE_PLATFORM_OWNER = 'platform_owner';


    protected $hidden = [
        'password',
        'remember_token',
    ];
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];


    public function languages()
    {

        $dir     = base_path() . '/resources/lang/';
        $glob    = glob($dir . "*", GLOB_ONLYDIR);
        $arrLang = array_map(
            function ($value) use ($dir) {
                return str_replace($dir, '', $value);
            },
            $glob
        );
        $arrLang = array_map(
            function ($value) use ($dir) {
                return preg_replace('/[0-9]+/', '', $value);
            },
            $arrLang
        );
        $arrLang = array_filter($arrLang);

        return $arrLang;
    }

    public function currantLang()
    {
        return $this->isAbleTo('lang-change') ? $this->lang : optional($this->parentUser())->lang;
    }

    public function currantLangPath()
    {
        if ($this->isAbleTo('lang-change')) {
            $lang = $this->lang;
            $dir  = base_path() . '/resources/lang/' . $lang . "/";
            if (!is_dir($dir) && $this->roles[0]->name != 'Admin') {
                $lang = $this->lang;
            }
        } else {
            $lang = optional($this->parentUser())->lang;
        }
        $dir = base_path() . '/resources/lang/' . $lang . "/";
        return is_dir($dir) ? $lang : 'en';
    }

    public function getCreatedBy()
    {
        return $this->rootOwnerId();
    }

    public function parentUser()
    {
        return $this->belongsTo(self::class, 'parent');
    }


    public static function delete_directory($dir)
    {
        if (!file_exists($dir)) {
            return true;
        }
        if (!is_dir($dir)) {
            return unlink($dir);
        }
        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }
            if (!self::delete_directory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }
        return rmdir($dir);
    }


    public function createId()
    {
        return $this->rootOwnerId();
    }


    public function getCategoryIdsAttribute()
    {
        return explode(',', $this->category_id);
    }

    public function categories()
    {
        return $this->hasMany(Category::class, 'id', 'category_id')
            ->whereIn('id', $this->getCategoryIdsAttribute());
    }


    public function getCategory()
    {
        return $this->hasOne(Category::class, 'id', 'category_id');
    }

    public function getAssignTickets()
    {
        return $this->hasMany(Ticket::class, 'is_assign', 'id');
    }

    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function managerAllocation()
    {
        return $this->hasOne(StudioManagerAllocation::class, 'studio_admin_user_id');
    }

    public function rootOwnerId(): int
    {
        if ((int) $this->created_by > 0) {
            return (int) $this->created_by;
        }

        $current = $this;
        $visited = [];

        while ($current && (int) $current->parent > 0 && !in_array($current->id, $visited, true)) {
            $visited[] = $current->id;
            $current = self::find($current->parent);

            if ($current && (int) $current->created_by > 0) {
                return (int) $current->created_by;
            }
        }

        return $current?->id ?? $this->id;
    }

    public function isSuperAdmin(): bool
    {
        if (!empty($this->type)) {
            return in_array($this->type, [self::ROLE_SUPER_ADMIN, 'admin'], true);
        }

        return $this->hasRole(self::ROLE_SUPER_ADMIN) || $this->hasRole('admin');
    }

    public function isPlatformOwner(): bool
    {
        return $this->type === self::ROLE_PLATFORM_OWNER;
    }

    public function isStudioAdmin(): bool
    {
        if (!empty($this->type)) {
            return in_array($this->type, [self::ROLE_STUDIO_ADMIN, 'agent'], true);
        }

        return $this->hasRole(self::ROLE_STUDIO_ADMIN) || $this->hasRole('agent');
    }

    public function isEmployee(): bool
    {
        if (!empty($this->type)) {
            return in_array($this->type, [self::ROLE_EMPLOYEE, 'customer'], true);
        }

        return $this->hasRole(self::ROLE_EMPLOYEE) || $this->hasRole('customer');
    }

    public function landingRouteName(): string
    {
        return resolvePortalLandingRouteName($this)
            ?: ($this->isEmployee() ? 'admin.new.chat' : 'admin.dashboard');
    }

    public static $nonEditableRoles = [
        'platform_owner',
        'super_admin',
        'studio_admin',
        'employee',
    ];
}
