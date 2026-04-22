<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $id,
        public string $body,
        public string $departmentCode,
        public string $departmentName,
        public string $userName,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('condominio-chat');
    }

    public function broadcastAs(): string
    {
        return 'MessageSent';
    }
}
