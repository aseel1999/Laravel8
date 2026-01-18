<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LiveNotification extends Model
{
    use HasFactory;
    protected $table = 'live_notifications';
    protected $fillable = [
        'title',
        'message',
        'data',
        'type',
        'created_at'
    ];

    protected $casts = [
        'data' => 'array',
        'created_at' => 'datetime'
    ];
}
