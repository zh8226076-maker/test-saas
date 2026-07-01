<?php

namespace App\Models;

use App\Enums\BotBroadcast\BotBroadcastStatusEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BotBroadcast extends Model
{
    use HasFactory;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'platform'          => 'array',
        'criteria'          => 'array',
        'scheduled_at'      => 'datetime',
        'last_broadcast_at' => 'datetime',
        'status'            => BotBroadcastStatusEnum::class,
    ];

    public function eventMessages()
    {
        return $this->morphMany(EventMessage::class, 'model')->orderBy('sort_order');
    }

    /**
     * booted
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function (Model $model) {
            $model->id = 'broadcast_' . time();
        });
    }
}
