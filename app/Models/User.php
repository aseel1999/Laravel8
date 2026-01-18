<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Model;


class User extends Model
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
   /**  protected $hidden = [
       * 'password',
       * 'remember_token',
   * ];
*/
    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>

   * protected $casts = [
   *     'email_verified_at' => 'datetime',
    *];
    */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }
    public function orderLogs()
    {
        return $this->hasManyThrough(
            OrderLog::class,    // الموديل النهائي
            Order::class,       // الموديل الوسيط
            'user_id',          // Foreign key على جدول orders
            'order_id',         // Foreign key على جدول order_logs
            'id',               // Local key على جدول users
            'id'                // Local key على جدول orders
        );
    }
    public function latestOrderLogs()
    {
        return $this->hasManyThrough(
            OrderLog::class,
            Order::class,
            'user_id',
            'order_id'
        )->latest()->take(10);
    }
     public function orderLogsByAdmin($adminId)
    {
        return $this->hasManyThrough(
            OrderLog::class,
            Order::class,
            'user_id',
            'order_id'
        )->where('admin_id', $adminId);
    }

    public function getOrderLogsStatsAttribute()
    {
        return [
            'total' => $this->orderLogs()->count(),
            'by_status' => $this->orderLogs()
                ->selectRaw('new_status, COUNT(*) as count')
                ->groupBy('new_status')
                ->pluck('count', 'new_status')
                ->toArray(),
            'by_admin' => $this->orderLogs()
                ->with('admin:id,name')
                ->selectRaw('admin_id, COUNT(*) as count')
                ->groupBy('admin_id')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->admin->name ?? 'نظام' => $item->count];
                })
                ->toArray()
        ];
    }
}
