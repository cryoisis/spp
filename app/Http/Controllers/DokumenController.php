<?php

namespace App\Http\Controllers;

use App\Models\DokumenPembayaran;
use App\Services\DokumenPembayaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenController extends Controller
{
    public function __invoke(
        Request $request,
        DokumenPembayaran $dokumen,
        DokumenPembayaranService $dokumenService,
    ): StreamedResponse {
        Gate::authorize('view', $dokumen);

        abort_unless($dokumenService->adaBerkas($dokumen), 404, 'Berkas dokumen tidak ditemukan.');

        $disk = Storage::disk('local');

        if ($request->boolean('unduh')) {
            return $disk->download($dokumen->path, $dokumen->nama_asli);
        }

        return $disk->response($dokumen->path, $dokumen->nama_asli, [
            'Content-Type' => $dokumen->mime_type,
        ]);
    }
}
