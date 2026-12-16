<?php

namespace App\Http\Controllers;

use App\Models\PerhutaniArea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class PerhutaniUploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:add,update'],
            'kph' => ['required', 'string', 'max:120'],
            'file' => ['required', 'file', 'extensions:kmz', 'max:30720'],
        ], [
            'mode.required' => 'Pilih fitur tambah atau update KPH.',
            'mode.in' => 'Fitur pengelolaan KPH tidak valid.',
            'kph.required' => 'Isi nama KPH yang akan ditambahkan atau diperbarui.',
            'file.required' => 'Pilih file KMZ yang akan diunggah.',
            'file.extensions' => 'File harus berformat .kmz.',
            'file.max' => 'Ukuran file maksimal 30 MB.',
        ]);
        $kphName = trim($validated['kph']);
        $existingKph = PerhutaniArea::query()
            ->whereRaw('LOWER(kph) = ?', [mb_strtolower($kphName)])
            ->exists();
        if ($validated['mode'] === 'add' && $existingKph) {
            return response()->json([
                'message' => 'Nama KPH tersebut sudah ada. Gunakan fitur Update KPH.',
            ], 422);
        }
        if ($validated['mode'] === 'update' && !$existingKph) {
            return response()->json([
                'message' => 'KPH yang dipilih tidak ditemukan. Muat ulang halaman dan coba lagi.',
            ], 422);
        }

        try {
            $originalName = str_replace('\\', '/', $validated['file']->getClientOriginalName());
            $exitCode = Artisan::call('perhutani:import-kmz', [
                'path' => $validated['file']->getRealPath(),
                '--replace-kph' => true,
                '--kph-name' => $kphName,
                '--dataset' => pathinfo($originalName, PATHINFO_FILENAME).'_'.$kphName,
            ]);
            $output = trim(Artisan::output());
        } catch (\RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        if ($exitCode !== 0) {
            return response()->json([
                'message' => $output !== '' ? $output : 'File KMZ gagal diimpor.',
            ], 422);
        }

        return response()->json([
            'message' => $output !== ''
                ? $output.' Data KPH '.$kphName.($validated['mode'] === 'update'
                    ? ' yang lama telah diganti.'
                    : ' berhasil ditambahkan.')
                : 'Data KPH '.$kphName.($validated['mode'] === 'update'
                    ? ' berhasil diperbarui.'
                    : ' berhasil ditambahkan.'),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kph' => ['required', 'string', 'max:120'],
        ], [
            'kph.required' => 'Pilih KPH yang akan dihapus.',
        ]);

        $deletedCount = PerhutaniArea::query()
            ->where('kph', $validated['kph'])
            ->delete();

        if ($deletedCount === 0) {
            return response()->json([
                'message' => 'KPH tidak ditemukan atau datanya sudah dihapus.',
            ], 404);
        }

        return response()->json([
            'message' => "KPH {$validated['kph']} berhasil dihapus beserta "
                .number_format($deletedCount, 0, ',', '.').' petak.',
        ]);
    }
}
