<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Alumni extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'jurusan_id', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin',
        'alamat', 'provinsi', 'kabupaten_kota', 'kecamatan', 'kelurahan', 'kode_pos',
        'tahun_lulus', 'is_siswa_kelas_12', 'perlu_verifikasi_bkk', 'verified_at', 'wali_kelas', 'nis', 'nisn', 'status',
        'pekerjaan', 'nama_perusahaan', 'posisi', 'penghasilan', 'tanggal_mulai_kerja',
        'nama_pt', 'jurusan_pt', 'tahun_mulai_kuliah', 'keahlian', 'pengalaman',
        'portofolio_path', 'portofolio_asli',
        'kontak_darurat_nama', 'kontak_darurat_hubungan', 'kontak_darurat_telepon',
        'izin_tampil_perusahaan', 'izin_penghasilan', 'contact_update_token', 'deletion_requested_at',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_mulai_kerja' => 'date',
        'penghasilan' => 'decimal:2',
        'keahlian' => 'array',
        'pengalaman' => 'array',
        'is_siswa_kelas_12' => 'boolean',
        'perlu_verifikasi_bkk' => 'boolean',
        'verified_at' => 'datetime',
        'izin_tampil_perusahaan' => 'boolean',
        'izin_penghasilan' => 'boolean',
        'deletion_requested_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function jurusan() { return $this->belongsTo(Jurusan::class); }
    public function sertifikats() { return $this->hasMany(Sertifikat::class); }
    public function lamarans() { return $this->hasMany(Lamaran::class); }
    public function recommendations() { return $this->hasMany(LowonganRecommendation::class); }
    public function penempatans() { return $this->hasMany(Penempatan::class); }
    public function tracerInvitations() { return $this->hasMany(TracerInvitation::class); }
    public function contactLogs() { return $this->hasMany(AlumniContactLog::class)->latest(); }

    public function getKeahlianTextAttribute(): string
    {
        if (is_array($this->keahlian)) {
            return implode(', ', array_filter($this->keahlian));
        }
        return (string) ($this->keahlian ?? '');
    }

    public function getStatusLabelAttribute()
    {
        $labels = [
            'bekerja' => 'Bekerja', 'kuliah' => 'Kuliah', 'wirausaha' => 'Wirausaha',
            'belum_bekerja' => 'Belum Bekerja', 'lainnya' => 'Lainnya',
        ];
        return $labels[$this->status] ?? $this->status;
    }

    public function getJenisKelaminLabelAttribute()
    {
        return $this->jenis_kelamin === 'L' ? 'Laki-laki' : ($this->jenis_kelamin === 'P' ? 'Perempuan' : '-');
    }
}
