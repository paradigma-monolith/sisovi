<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The database connection that should be used by the model.
     *
     * @var string
     */
    protected $connection = 'db_luar';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'status_aktif',
        'avatar_path',
        'catatan_pribadi',
        'social_links',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'name',
        'id_user',
        'is_superadmin',
        'role',
    ];

    /**
     * Accessor for backward compatibility with id_user.
     */
    public function getIdUserAttribute(): ?int
    {
        return $this->attributes['id'] ?? null;
    }

    /**
     * Accessor untuk mengecek status Superadmin / Administrator.
     */
    public function getIsSuperadminAttribute(): bool
    {
        if (HakAksesPegawai::isProtectedSuperadmin($this->id, $this->username, $this->name)) {
            return true;
        }

        $hak = $this->relationLoaded('hakAkses') ? $this->hakAkses : HakAksesPegawai::where('user_id', $this->id)->first();
        if (!$hak || !$hak->is_aktif) {
            return false;
        }

        return (bool) ($hak->is_superadmin || in_array($hak->role, ['Superadmin', 'Administrator', 'Admin']));
    }

    /**
     * Accessor untuk mendapatkan role pengguna.
     */
    public function getRoleAttribute(): ?string
    {
        if (HakAksesPegawai::isProtectedSuperadmin($this->id, $this->username, $this->name)) {
            return 'Superadmin';
        }

        $hak = $this->relationLoaded('hakAkses') ? $this->hakAkses : HakAksesPegawai::where('user_id', $this->id)->first();
        return $hak?->role;
    }

    /**
     * Accessor for name to maintain compatibility with Breeze templates and displays.
     */
    public function getNameAttribute(): ?string
    {
        return $this->dataPegawai?->nama_lengkap_gelar
            ?? $this->dataPegawai?->nama_lengkap
            ?? $this->attributes['name']
            ?? $this->attributes['username']
            ?? null;
    }

    /**
     * Sambungkan user.id dan pegawai.user_id
     */
    public function dataPegawai(): HasOne
    {
        return $this->hasOne(DataPegawai::class, 'user_id', 'id');
    }

    /**
     * Sambungkan user.id dan petugas.user_id (tabel petugas di SISOVI)
     */
    public function petugas(): HasOne
    {
        return $this->hasOne(Petugas::class, 'user_id', 'id');
    }

    /**
     * Sambungkan user.id dan hak_akses_pegawai.user_id (tabel hak akses di SISOVI)
     */
    public function hakAkses(): HasOne
    {
        return $this->hasOne(HakAksesPegawai::class, 'user_id', 'id');
    }

    /**
     * Cek apakah user memiliki hak akses ke fitur/modul tertentu di SISOVI.
     */
    public function canAccess(string $feature): bool
    {
        if (HakAksesPegawai::isProtectedSuperadmin($this->id, $this->username, $this->name)) {
            return true;
        }

        $hak = $this->relationLoaded('hakAkses') ? $this->hakAkses : HakAksesPegawai::where('user_id', $this->id)->first();
        if (!$hak || !$hak->is_aktif) {
            return false;
        }

        if ($hak->is_superadmin || $hak->role === 'Superadmin' || $hak->role === 'Administrator' || $hak->role === 'Admin') {
            return true;
        }

        $col = str_starts_with($feature, 'akses_') ? $feature : 'akses_' . $feature;
        return (bool) ($hak->$col ?? false);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'status_aktif' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

