<?php

namespace App\Support;

use App\Models\Fee;
use App\Models\Student;

class DaftarBiayaGuard
{
    public static function warning(Student $student): ?array
    {
        $year = trim((string) ($student->tahun_angkatan ?? ''));
        $manageUrl = route('fees.index');

        if ($year === '') {
            return [
                'tahun_angkatan' => '',
                'title' => 'Daftar Biaya Belum Tersedia',
                'message' => 'Tahun Angkatan siswa belum diisi. Lengkapi data siswa atau tambahkan Daftar Biaya terlebih dahulu.',
                'manage_url' => $manageUrl,
            ];
        }

        if (Fee::where('tahun_angkatan', $year)->exists()) {
            return null;
        }

        return [
            'tahun_angkatan' => $year,
            'title' => 'Daftar Biaya Belum Tersedia',
            'message' => "Daftar Biaya untuk Tahun Angkatan {$year} belum tersedia. Tambahkan data Daftar Biaya terlebih dahulu.",
            'manage_url' => $manageUrl,
        ];
    }
}
