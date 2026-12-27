<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanExport;
use App\Http\Controllers\Controller;
use App\Models\Obat;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class UnduhLaporanController extends Controller
{
    public function __invoke(string $data, string $format): Response
    {
        [$judul, $kolom, $baris] = match ($data) {
            'dokter' => [
                'Data Dokter',
                ['Nama', 'Email', 'Poli', 'No. HP'],
                User::where('role', 'dokter')->select('nama', 'email', 'id_poli', 'no_hp')
                    ->with('poli:id,nama_poli')->orderBy('nama')->orderBy('id')->get()
                    ->map(fn (User $dokter): array => [
                        $dokter->nama, $dokter->email, $dokter->poli?->nama_poli, $dokter->no_hp,
                    ])->all(),
            ],
            'pasien' => [
                'Data Pasien',
                ['Nama', 'No. Rekam Medis', 'Email', 'No. HP'],
                User::where('role', 'pasien')->orderBy('nama')->orderBy('id')
                    ->get(['nama', 'no_rm', 'email', 'no_hp'])
                    ->map(fn (User $pasien): array => [
                        $pasien->nama, $pasien->no_rm, $pasien->email, $pasien->no_hp,
                    ])->all(),
            ],
            'obat' => [
                'Data Obat',
                ['Nama Obat', 'Kemasan', 'Harga (Rp)', 'Stok'],
                Obat::orderBy('nama_obat')->orderBy('id')->get(['nama_obat', 'kemasan', 'harga', 'stok'])
                    ->map(fn (Obat $obat): array => [
                        $obat->nama_obat, $obat->kemasan, $obat->harga, $obat->stok,
                    ])->all(),
            ],
        };

        $namaFile = "data-{$data}.{$format}";
        $respons = match ($format) {
            'xlsx' => $this->unduhExcel($kolom, $baris, $namaFile),
            'pdf' => Pdf::loadView('admin.laporan.pdf', compact('judul', 'kolom', 'baris'))->download($namaFile),
        };
        $respons->headers->set('Cache-Control', 'private, no-store');

        return $respons;
    }

    private function unduhExcel(array $kolom, array $baris, string $namaFile): BinaryFileResponse
    {
        $binderSebelumnya = Cell::getValueBinder();

        try {
            return Excel::download(new LaporanExport($kolom, $baris), $namaFile);
        } finally {
            // Laravel Excel sets the binder globally while writing a workbook.
            Cell::setValueBinder($binderSebelumnya);
        }
    }
}
