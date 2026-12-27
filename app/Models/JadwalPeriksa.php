<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class JadwalPeriksa extends Model
{
    protected $table = 'jadwal_periksa';

    protected $fillable = [
        'id_dokter',
        'hari',
        'jam_mulai',
        'jam_selesai',
    ];

    public function dokter()
    {
        return $this->belongsTo(User::class, 'id_dokter');
    }

    public function daftarPolis()
    {
        return $this->hasMany(DaftarPoli::class, 'id_jadwal');
    }

    public function tanggalTerdekat(): ?CarbonImmutable
    {
        $hariJadwal = array_search($this->hari, ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], true);
        if ($hariJadwal === false) {
            return null;
        }

        $sekarang = CarbonImmutable::now('Asia/Jakarta');
        $selisihHari = ($hariJadwal - $sekarang->dayOfWeek + 7) % 7;
        if ($selisihHari === 0 && $sekarang->format('H:i:s') >= $this->jam_selesai) {
            $selisihHari = 7;
        }

        return $sekarang->startOfDay()->addDays($selisihHari);
    }
}
