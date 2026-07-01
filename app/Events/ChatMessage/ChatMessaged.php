<?php

namespace App\Events\ChatMessage;

use App\Models\ChatMessage;
use Illuminate\Queue\SerializesModels;

class ChatMessaged
{
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public ChatMessage $chatMessage)
    {
        //
    }
}
