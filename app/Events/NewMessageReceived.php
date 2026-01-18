<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewMessageReceived
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public $message;
    public $adminId;
    public $sound;
    public function __construct($message, $adminId = null, $sound = 'notification')
    {
        $this->message = $message;
        $this->adminId = $adminId;
        $this->sound = $sound;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new Channel('admin-notifications');
}
 public function broadcastAs()
    {
        return 'new.message';
    }
    public function broadcastWith()
    {
        return [
            'id' => uniqid(),
            'message' => $this->message,
            'sound' => $this->sound,
            'time' => now()->format('H:i'),
            'date' => now()->format('Y-m-d'),
            'timestamp' => now()->timestamp,
        ];
    }
}
