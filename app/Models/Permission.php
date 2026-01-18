<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Permission extends Model
{
    use HasFactory, SoftDeletes;

    // أضف كل الأعمدة اللي بتحتاجها
    protected $fillable = [
        'id',           // ⬅️ مهم جداً
        'slug'

    ];

    // العلاقة مع الأدوار
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permissions')
                    ->withTimestamps();
    }

    // Accessor لـ display_name إذا مش موجود في الداتابيز
    public function getDisplayNameAttribute()
    {
        // إذا في قيمة في الداتابيز، خدها
        if (isset($this->attributes['slug']) && !empty($this->attributes['slug'])) {
            return $this->attributes['slug'];
        }

        // إذا لا، استخدم الترجمة أو الـ slug
        $translated = trans("permissions.{$this->slug}");
        return ($translated !== "permissions.{$this->slug}") ? $translated : $this->slug;
    }

    public function getGroupAttribute()
    {
        // view_users -> users
        // create_roles -> roles
        $parts = explode('_', $this->slug);
        return $parts[1] ?? 'general';
    }
}
