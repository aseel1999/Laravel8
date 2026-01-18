<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Permission;

class Role extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'slug',
        'display_name'

    ];
    public function permissions()
{
    return $this->belongsToMany(Permission::class, 'role_permissions')
                ->select('permissions.*');
}
    public function admins()
    {
        return $this->belongsToMany(Admin::class, 'admin_roles');
    }
    public function hasPermission($permissionSlug)
    {
        return $this->permissions()->where('slug', $permissionSlug)->exists();
    }
    public function getNameAttribute()
    {
        // إذا في ترجمة للـ slug في ملف roles.php
        $translated = trans("roles.{$this->slug}");

        if ($translated !== "roles.{$this->slug}") {
            return $translated;
        }
        $translatedDisplay = trans("roles.{$this->display_name}");

        if ($translatedDisplay !== "roles.{$this->display_name}") {
            return $translatedDisplay;
        }

        // إذا ما في ترجمة، ارجع display_name
        return $this->display_name;
    }
    public function givePermissionTo($permissionSlug)
    {
        $permission = Permission::where('slug', $permissionSlug)->first();

        if ($permission && !$this->hasPermission($permissionSlug)) {
            $this->permissions()->attach($permission->id);
        }
    }
    public function revokePermissionTo($permissionSlug)
    {
        $permission = Permission::where('slug', $permissionSlug)->first();

        if ($permission) {
            $this->permissions()->detach($permission->id);
        }
    }
    public function syncPermissions(array $permissionSlugs)
    {
        $permissionIds = Permission::whereIn('slug', $permissionSlugs)
            ->pluck('id')
            ->toArray();

        $this->permissions()->sync($permissionIds);
    }
    public function scopeWithPermissionsCount($query)
{
    return $query->select('roles.*')
        ->addSelect([
            'permissions_count' => \DB::table('role_permissions')
                ->selectRaw('COUNT(*)')
                ->whereColumn('role_permissions.role_id', 'roles.id')
        ]);
}
}
