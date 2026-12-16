<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HotspotSnapshotUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $provider,
        public int $hotspotCount
    ) {
    }

    public function broadcastOn(): array
    {
        return [new Channel('hotspots')];
    }

    public function broadcastAs(): string
    {
        return 'hotspot.snapshot.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'provider' => $this->provider,
            'hotspot_count' => $this->hotspotCount,
        ];
    }
}