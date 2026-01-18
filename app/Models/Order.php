<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Moddels\Permission;

class Order extends Model
{
    use HasFactory;
    protected $fillable = [
        'order_number',
        'user_id',
        'status'

    ];
    protected $casts = [

        'status' => 'string'
    ];
    protected $appends = ['status_name', 'created_at_formatted', 'updated_at_formatted'];
    public function user()
    {
        return $this->belongsTo(User::class)->select(['id', 'name', 'email', 'phone']);
    }
    public function logs()
    {
        return $this->hasMany(OrderLog::class)->orderBy('created_at', 'desc');
    }
    public function permissions()
{
    return $this->belongsToMany(Permission::class);
}
    public function getStatusNameAttribute()
    {
        $translations = [
            'new' => 'جديد',
            'processing' => 'قيد المعالجة',
            'cancelled' => 'ملغي',
            'completed' => 'مكتمل',
        ];

        return $translations[$this->status] ?? $this->status;
    }
    public function getCreatedAtFormattedAttribute()
    {
        return $this->created_at->format('d/m/Y h:i A');
    }
    public function getUpdatedAtFormattedAttribute()
    {
        return $this->updated_at->format('d/m/Y h:i A');
    }
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['order_number'] ?? false, function ($query, $orderNumber) {
            $query->where('order_number', 'like', '%' . $orderNumber . '%');
        })
        ->when($filters['status'] ?? false, function ($query, $status) {
            $query->where('status', $status);
        })

        ->when($filters['from_date'] ?? false, function ($query, $fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        })
        ->when($filters['to_date'] ?? false, function ($query, $toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        });
    }
    public function lastLog()
{
    return $this->hasOne(OrderLog::class)->latest();
}

}
