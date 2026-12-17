<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JurusanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jurusans = [
            [
                'kode' => 'TKJ',
                'nama' => 'Teknik Komputer dan Jaringan',
                'deskripsi' => 'Program keahlian Teknik Komputer dan Jaringan',
                'tahun_berdiri' => 2010,
                'is_active' => true,
            ],
            [
                'kode' => 'RPL',
                'nama' => 'Rekayasa Perangkat Lunak',
                'deskripsi' => 'Program keahlian Rekayasa Perangkat Lunak',
                'tahun_berdiri' => 2012,
                'is_active' => true,
            ],
            [
                'kode' => 'MM',
                'nama' => 'Multimedia',
                'deskripsi' => 'Program keahlian Multimedia',
                'tahun_berdiri' => 2013,
                'is_active' => true,
            ],
            [
                'kode' => 'AKL',
                'nama' => 'Akuntansi dan Keuangan Lembaga',
                'deskripsi' => 'Program keahlian Akuntansi dan Keuangan Lembaga',
                'tahun_berdiri' => 2011,
                'is_active' => true,
            ],
            [
                'kode' => 'OTKP',
                'nama' => 'Otomatisasi dan Tata Kelola Perkantoran',
                'deskripsi' => 'Program keahlian Otomatisasi dan Tata Kelola Perkantoran',
                'tahun_berdiri' => 2014,
                'is_active' => true,
            ],
        ];

        foreach ($jurusans as $jurusan) {
            DB::table('jurusans')->updateOrInsert(
                ['kode' => $jurusan['kode']],
                $jurusan
            );
        }
    }
}
