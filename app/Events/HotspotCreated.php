<?php

namespace App\Events;

use App\Models\Hotspot;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HotspotCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Hotspot $hotspot)
    {
    }

    public function broadcastOn(): array
    {
        return [new Channel('hotspots')];
    }

    public function broadcastAs(): string
    {
        return 'hotspot.created';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->hotspot->id,
            'latitude' => (float) $this->hotspot->latitude,
            'longitude' => (float) $this->hotspot->longitude,
            'detected_at' => $this->hotspot->detected_at?->toIso8601String(),
            'satellite' => $this->hotspot->satellite,
            'instrument' => $this->hotspot->instrument,
            'confidence' => $this->hotspot->confidence,
            'frp' => $this->hotspot->frp,
            'fire_level' => $this->hotspot->fire_level,
            'reliability' => $this->hotspot->reliability,
            'status' => $this->hotspot->status,
            'provinsi' => $this->hotspot->provinsi,
            'kabupaten' => $this->hotspot->kabupaten,
            'kecamatan' => $this->hotspot->kecamatan,
            'desa' => $this->hotspot->desa,
            'is_perhutani' => $this->hotspot->is_perhutani,
            'kph' => $this->hotspot->kph,
            'area_category' => $this->hotspot->area_category,
            'area_name' => $this->hotspot->area_name,
            'area_source' => $this->hotspot->area_source,
            'area_classification_status' => $this->hotspot->area_classification_status,
        ];
    }
}