<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderLog extends Model
{
    use HasFactory;
    protected $fillable = [
        'order_id',
        'admin_id',
        'old_status',
        'new_status'
    ];
    protected $appends = ['old_status_name', 'new_status_name'];
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
    public function getOldStatusNameAttribute()
    {
        return $this->translateStatus($this->old_status);
    }
    public function getNewStatusNameAttribute()
    {
        return $this->translateStatus($this->new_status);
    }
    private function translateStatus($status)
    {
        $translations = [
            'new' => 'جديد',
            'processing' => 'قيد المعالجة',
            'cancelled' => 'ملغي',
            'completed' => 'مكتمل',
        ];

        return $translations[$status] ?? $status;
    }
    public function getTimeAgoAttribute()
    {
        return $this->created_at->diffForHumans();
    }

    public function user()
  {
    return $this->hasOneThrough(
        User::class,
        Order::class,
        'id',
        'id',
        'order_id',
        'user_id'
    );
  }

}
