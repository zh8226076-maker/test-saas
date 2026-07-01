<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BotAutoReply extends Model
{
    use HasFactory;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'keywords'  => 'array',
        'actions'   => 'array',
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
            if (empty($model->id)) $model->id = str()->uuid();
        });

        static::deleted(function (Model $model) {
            // $model->metas()->delete();
        });
    }
}
