<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\Payment;

class PaymentUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public Payment $payment)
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
            new PrivateChannel("table-session.{$this->payment->table_session_id}"),
            new PrivateChannel('staff-dashboard'),
        ];
    }


    public function broadcastWith(): array
    {
        return [
            'payment_id' => $this->payment->id,
            'table_session_id' => $this->payment->table_session_id,
            'split_type' => $this->payment->split_type,
            'method' => $this->payment->method,
            'amount' => $this->payment->amount,
            'status' => $this->payment->status,
        ];
    }
}
