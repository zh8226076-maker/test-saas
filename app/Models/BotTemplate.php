<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotTemplate extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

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
            $model->id = 'template_' . time();
        });
    }
}
