<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        body { font: 11px "DejaVu Sans", sans-serif; color: #1e293b; }
        h1 { font-size: 19px; margin: 0 0 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 7px; text-align: left; word-wrap: break-word; }
        th { background: #eff6ff; }
    </style>
</head>
<body>
    <h1>{{ $judul }} Poliklinik</h1>
    <table>
        <thead>
            <tr>
                @foreach ($kolom as $namaKolom)
                    <th scope="col">{{ $namaKolom }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($baris as $rekaman)
                <tr>
                    @foreach ($rekaman as $nilai)
                        <td>{{ $nilai ?? '—' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($kolom) }}">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
