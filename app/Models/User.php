<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'nis', 'nisn', 'name', 'email', 'phone', 'password', 'avatar',
    'is_active', 'jurusan_id', 'data_consent', 'data_consent_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'data_consent' => 'boolean',
            'data_consent_at' => 'datetime',
        ];
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function alumni()
    {
        return $this->hasOne(Alumni::class);
    }

    public function perusahaan()
    {
        return $this->hasOne(Perusahaan::class);
    }

    public function perusahaanMember()
    {
        return $this->hasOne(PerusahaanMember::class);
    }

    public function resolvePerusahaan(): ?Perusahaan
    {
        if ($this->perusahaan) {
            return $this->perusahaan;
        }

        $member = $this->perusahaanMember()->with('perusahaan')->first();
        if ($member) {
            return $member->perusahaan;
        }

        // Pulihkan akun role perusahaan (mis. dibuat lewat Pengguna & Peran) yang belum punya profil perusahaan
        if ($this->hasRole('perusahaan') && ! Perusahaan::withTrashed()->where('user_id', $this->id)->exists()) {
            $created = Perusahaan::create([
                'user_id' => $this->id,
                'nama_perusahaan' => $this->name ?: 'Perusahaan Mitra',
                'nama_pic' => $this->name ?: 'PIC Perusahaan',
                'email_pic' => $this->email,
                'no_pic' => $this->phone,
                'status_verifikasi' => 'disetujui',
                'diverifikasi_pada' => now(),
            ]);
            $this->setRelation('perusahaan', $created);

            return $created;
        }

        return null;
    }

    public function perusahaanTeamRole(): ?string
    {
        if ($this->perusahaan()->exists()) {
            return 'owner';
        }

        if ($memberRole = $this->perusahaanMember()->value('peran')) {
            return $memberRole;
        }

        if ($this->hasRole('perusahaan') && $this->resolvePerusahaan()) {
            return 'owner';
        }

        return null;
    }

    public function isPerusahaanAdmin(): bool
    {
        return in_array($this->perusahaanTeamRole(), ['owner', 'admin_perusahaan'], true);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Role::class, 'user_roles')
            ->withTimestamps();
    }

    public function hasRole($role): bool
    {
        if (is_string($role)) {
            return $this->roles->contains('name', $role);
        }
        return $this->roles->contains('id', $role->id);
    }

    public function hasAnyRole($roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }
        return false;
    }
}
