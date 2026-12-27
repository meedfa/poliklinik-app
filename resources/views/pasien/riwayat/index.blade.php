<x-layouts.app title="Riwayat Pendaftaran">
    <h1 class="mb-6 text-2xl font-bold text-slate-800">Riwayat Pendaftaran</h1>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="table w-full">
            <thead class="bg-slate-50">
                <tr>
                    <th scope="col">Poli</th>
                    <th scope="col">Dokter</th>
                    <th scope="col">Tanggal jadwal</th>
                    <th scope="col">Antrean</th>
                    <th scope="col">Status</th>
                    <th scope="col">Hasil</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendaftaranPoli as $kunjungan)
                    <tr>
                        <td>{{ $kunjungan->jadwalPeriksa?->dokter?->poli?->nama_poli ?? '—' }}</td>
                        <td>{{ $kunjungan->jadwalPeriksa?->dokter?->nama ?? '—' }}</td>
                        <td>{{ $kunjungan->tanggal_jadwal?->format('d/m/Y') ?? 'Tanggal tidak tercatat' }}</td>
                        <td>{{ $kunjungan->no_antrian }}</td>
                        @if ($kunjungan->periksaTerakhir)
                            <td><span class="badge badge-success">Sudah diperiksa</span></td>
                            <td><a class="btn btn-sm btn-outline" href="{{ route('pasien.riwayat.show', $kunjungan) }}">Detail</a></td>
                        @else
                            <td><span class="badge badge-warning">Belum diperiksa</span></td>
                            <td>—</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center">Belum ada pendaftaran poli.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $pendaftaranPoli->links() }}</div>
</x-layouts.app>
