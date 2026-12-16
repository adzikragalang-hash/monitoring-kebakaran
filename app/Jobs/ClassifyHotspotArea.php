<?php

namespace App\Jobs;

use App\Events\HotspotCreated;
use App\Models\Hotspot;
use App\Services\AreaClassificationService;
use App\Services\PerhutaniBoundaryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

class ClassifyHotspotArea implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public int $timeout = 55;

    public function __construct(public int $hotspotId)
    {
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(
        AreaClassificationService $classifier,
        PerhutaniBoundaryService $perhutani
    ): void {
        $hotspot = Hotspot::find($this->hotspotId);
        if (! $hotspot || ! in_array($hotspot->area_classification_status, ['pending', 'failed'], true)) {
            return;
        }

        $perhutaniArea = $perhutani->resolveArea((float) $hotspot->latitude, (float) $hotspot->longitude);
        $result = $classifier->classify(
            (float) $hotspot->latitude,
            (float) $hotspot->longitude,
            $perhutaniArea
        );

        $hotspot->fill([
            'is_perhutani' => $perhutaniArea['is_perhutani'],
            'kph' => $perhutaniArea['kph'],
            'bkph' => $perhutaniArea['bkph'],
            'rph' => $perhutaniArea['rph'],
            'petak' => $perhutaniArea['petak'],
            ...$result,
        ])->save();

        if ($result['area_classification_status'] === 'failed') {
            throw new RuntimeException('Klasifikasi kawasan belum berhasil; job akan dicoba ulang.');
        }

        HotspotCreated::dispatch($hotspot->refresh());
    }
}