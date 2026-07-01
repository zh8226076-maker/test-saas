<?php

namespace App\Models;

use App\Enums\EventMessage\EventMessageTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventMessage extends Model
{
    use HasFactory;

    public $usesUniqueIds = true;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'type'              => EventMessageTypeEnum::class,
        'value'             => 'array',
        'original_value'    => 'array',
        'parameter_value'   => 'array',
    ];

    public function newUniqueId()
    {
        return strtolower(str()->random(10));
    }

    public function uniqueIds()
    {
        return ['id'];
    }
}
