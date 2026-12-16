<?php

namespace App\Services;

class AreaClassificationService
{
    public function classify(float $lat, float $lng, array $perhutaniArea = []): array
    {
        $isPerhutani = (bool) ($perhutaniArea['is_perhutani'] ?? false);

        return [
            'area_category' => $isPerhutani ? 'perhutani' : 'non_perhutani',
            'area_name' => $isPerhutani ? 'Kawasan Perhutani' : 'Kawasan Non-Perhutani',
            'area_source' => 'perhutani_local',
            'area_source_data' => array_filter([
                'kph' => $perhutaniArea['kph'] ?? null,
                'bkph' => $perhutaniArea['bkph'] ?? null,
                'rph' => $perhutaniArea['rph'] ?? null,
                'petak' => $perhutaniArea['petak'] ?? null,
            ]),
            'area_classification_status' => 'matched',
            'area_checked_at' => now(),
        ];
    }
}
