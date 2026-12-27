<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatPendaftaranController extends Controller
{
    public function index(Request $request): View
    {
        $pendaftaranPoli = DaftarPoli::whereBelongsTo($request->user(), 'pasien')
            ->with(['jadwalPeriksa.dokter.poli', 'periksaTerakhir'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(15);

        return view('pasien.riwayat.index', compact('pendaftaranPoli'));
    }

    public function show(Request $request, int $pendaftaran): View
    {
        $kunjungan = DaftarPoli::whereBelongsTo($request->user(), 'pasien')
            ->whereHas('periksaTerakhir')
            ->with(['jadwalPeriksa.dokter.poli', 'periksaTerakhir.detailPeriksas.obat'])
            ->findOrFail($pendaftaran);

        return view('pasien.riwayat.show', compact('kunjungan'));
    }
}
