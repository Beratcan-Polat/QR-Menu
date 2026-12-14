<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\WaiterCall;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class WaiterCallCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public WaiterCall $waiterCall)
    {
        //
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("table-session.{$this->waiterCall->table_session_id}"),
            new PrivateChannel('staff-dashboard'),
        ];
    }


    public function broadcastWith(): array
    {
        return [
            'waiter_call_id' => $this->waiterCall->id,
            'table_session_id' => $this->waiterCall->table_session_id,
            'table_id' => $this->waiterCall->table_id,
            'type' => $this->waiterCall->type,
            'note' => $this->waiterCall->note,
            'status' => $this->waiterCall->status,
        ];
    }
}
