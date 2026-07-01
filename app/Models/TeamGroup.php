<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeamGroup extends Model
{
    use HasFactory;

    use \Kalnoy\Nestedset\NodeTrait;

    public $hideMeta = true;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    /**
     * booted
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function (Model $model) {
            $model->id = 'g_' . strtolower(str()->random(3));
        });
    }
}
