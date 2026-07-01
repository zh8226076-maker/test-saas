<?php

namespace App\Models;

use App\Enums\ChatMessage\ChatMessageContentTypeEnum;
use App\Enums\ChatMessage\ChatMessageSourceTypeEnum;
use App\Enums\ChatMessage\ChatMessageStatusEnum;
use App\Events\ChatMessage\ChatMessaged;
use App\Events\ChatMessageSentEvent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasFactory;

    // 這裡使用 Metable trait
    use \Kodeine\Metable\Metable;

    public $hideMeta = true;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $hidden = [
        'raw_payload',
    ];

    protected $casts = [
        'source_type'   => ChatMessageSourceTypeEnum::class,
        'content_type'  => ChatMessageContentTypeEnum::class,
        'payload'       => 'array',
        'raw_payload'   => 'array',
        'status'        => ChatMessageStatusEnum::class,
    ];

    protected $dispatchesEvents = [
        'saved' => ChatMessaged::class,
    ];

    public function recipient()
    {
        return $this->morphTo();
    }

    public function sender()
    {
        return $this->morphTo();
    }

    /**
     * booted
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function (Model $model) {
            if (empty($model->id)) $model->id = now()->rawFormat('Uu');
            if (empty($model->mid)) $model->mid = str()->orderedUuid();
            if (empty($model->status)) $model->status = ChatMessageStatusEnum::處理;
        });

        static::created(function ($model) {
            event(new ChatMessageSentEvent($model));
        });

        static::updated(function ($model) {
            if ($model->isDirty('status')) event(new ChatMessageSentEvent($model));
        });

        static::deleting(function (Model $model) {
            event(new ChatMessageSentEvent($model, true));
        });

        static::deleted(function (Model $model) {
            $model->metas()->delete();
        });
    }
}
