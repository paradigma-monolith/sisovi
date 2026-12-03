<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pendaftaran extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pendaftaran';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_pendaftaran';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_pengguna_jasa',
        'id_unit_kerja',
        'tanggal_pendaftaran',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pendaftaran' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke Pengguna Jasa
     */
    public function penggunaJasa(): BelongsTo
    {
        return $this->belongsTo(PenggunaJasa::class, 'id_pengguna_jasa', 'id_pengguna_jasa');
    }

    /**
     * Relasi ke Unit Kerja
     */
    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'id_unit_kerja', 'id');
    }

    /**
     * Relasi ke Pengguna Jasa Pelayanan
     */
    public function pelayanan(): HasMany
    {
        return $this->hasMany(PenggunaJasaPelayanan::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Relasi ke Screening Kesehatan
     */
    public function screeningKesehatan(): HasOne
    {
        return $this->hasOne(ScreeningKesehatan::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Relasi ke Pemeriksaan Kesehatan
     */
    public function pemeriksaanKesehatan(): HasOne
    {
        return $this->hasOne(PemeriksaanKesehatan::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Relasi ke Antrian
     */
    public function antrian(): HasOne
    {
        return $this->hasOne(Antrian::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Relasi ke Billing
     */
    public function billing(): HasOne
    {
        return $this->hasOne(Billing::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Relasi ke Pengambilan ICV
     */
    public function pengambilanIcv(): HasOne
    {
        return $this->hasOne(PengambilanIcv::class, 'id_pendaftaran', 'id_pendaftaran');
    }
}

