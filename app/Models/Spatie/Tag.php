<?php

namespace App\Models\Spatie;

use App\Models\BotMember;
use Illuminate\Database\Eloquent\Model;

class Tag extends \Spatie\Tags\Tag
{
    protected $keyType = 'string';

    public $incrementing = false;

    public function members()
    {
        return $this->morphedByMany(BotMember::class, 'taggable');
    }

    /**
     * booted
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function (Model $model) {
            $model->id = 't_' . strtolower(str()->random(6));
        });
    }
}
