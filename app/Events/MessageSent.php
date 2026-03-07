<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public $message;
    public $department;

    public function __construct($message, $department)
    {
        Log::info("EVENTO MessageSent CREADO"); // 👈 prueba

        $this->message = $message;
        $this->department = $department;
    }

    public function broadcastOn()
    {
        return new Channel('condominio-chat');
    }

    public function broadcastAs()
    {
        return 'MessageSent';
    }
}
