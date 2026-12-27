<x-layouts.app title="Hasil Pemeriksaan">
    <a href="{{ route('pasien.riwayat.index') }}" class="btn btn-ghost mb-3">Kembali ke Riwayat</a>

    <div class="grid max-w-3xl gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <header>
            <h1 class="text-2xl font-bold text-slate-800">Hasil Pemeriksaan</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $kunjungan->jadwalPeriksa?->dokter?->poli?->nama_poli ?? 'Poliklinik' }}
                · {{ $kunjungan->jadwalPeriksa?->dokter?->nama ?? 'Dokter' }}
                · Antrean {{ $kunjungan->no_antrian }}
            </p>
        </header>

        <section>
            <h2 class="font-semibold text-slate-800">Catatan Dokter</h2>
            <p class="mt-1 whitespace-pre-line text-slate-700">{{ $kunjungan->periksaTerakhir->catatan ?: 'Tidak ada catatan.' }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-slate-800">Daftar Obat</h2>
            <ul class="mt-1 list-inside list-disc text-slate-700">
                @forelse ($kunjungan->periksaTerakhir->detailPeriksas as $detail)
                    <li>{{ $detail->obat?->nama_obat ?? 'Data obat tidak tersedia' }}</li>
                @empty
                    <li>Tidak ada obat yang diresepkan.</li>
                @endforelse
            </ul>
        </section>

        <div class="flex flex-wrap justify-between gap-2 rounded-lg bg-slate-50 p-4 font-semibold text-slate-800">
            <span>Total biaya</span>
            <span>Rp{{ number_format($kunjungan->periksaTerakhir->biaya_periksa, 0, ',', '.') }}</span>
        </div>
    </div>
</x-layouts.app>
