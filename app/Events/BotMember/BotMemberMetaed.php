<?php

namespace App\Events\BotMember;

use App\Models\BotMember;
use Illuminate\Queue\SerializesModels;

class BotMemberMetaed
{
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public BotMember $botMember, public $metaKey)
    {
        //
    }
}
