<?php

namespace App\Jobs;

use App\Events\HotspotCreated;
use App\Models\Hotspot;
use App\Services\AdministrativeAreaService;
use App\Services\GeocodeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ResolveHotspotRegion implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 55;

    public function __construct(public int $hotspotId)
    {
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(
        AdministrativeAreaService $administrative,
        GeocodeService $geocode
    ): void {
        $hotspot = Hotspot::find($this->hotspotId);
        if (
            ! $hotspot
            || (! empty($hotspot->kabupaten) && ! empty($hotspot->kecamatan) && ! empty($hotspot->desa))
        ) {
            return;
        }

        $region = $administrative->resolveRegion(
            (float) $hotspot->latitude,
            (float) $hotspot->longitude
        );
        if (empty($region['kabupaten']) || empty($region['kecamatan']) || empty($region['desa'])) {
            $region = $administrative->mergeRegion(
                $region,
                $geocode->getRegion(
                    (float) $hotspot->latitude,
                    (float) $hotspot->longitude
                )
            );
        }

        $updates = [];
        foreach (['kabupaten', 'kecamatan', 'desa'] as $field) {
            if (empty($hotspot->{$field}) && ! empty($region[$field])) {
                $updates[$field] = $region[$field];
            }
        }

        if ($updates === []) {
            return;
        }

        $hotspot->fill($updates)->save();

        try {
            HotspotCreated::dispatch($hotspot->refresh());
        } catch (\Throwable $exception) {
            Log::warning('Gagal mengirim pembaruan wilayah hotspot realtime.', [
                'hotspot_id' => $hotspot->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
