<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LivePollUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $pollId,
        public string $title,
        public array $options,
        public bool $cleared = false,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('live-polls');
    }

    public function broadcastAs(): string
    {
        return 'LivePollUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'poll_id' => $this->pollId,
            'title' => $this->title,
            'options' => $this->options,
            'cleared' => $this->cleared,
        ];
    }
}
