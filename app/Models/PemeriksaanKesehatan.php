<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemeriksaanKesehatan extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pemeriksaan_kesehatan';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_pemeriksaan_kesehatan';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_pendaftaran',
        'hasil_pemeriksaan',
        'catatan_petugas',
        'tanggal_pemeriksaan',
        'nama_dokter',
        'id_petugas',
        'sistol',
        'diastol',
        'suhu',
        'heartrate',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pemeriksaan' => 'datetime',
            'sistol' => 'integer',
            'diastol' => 'integer',
            'suhu' => 'float',
            'heartrate' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke Pendaftaran
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Relasi ke Petugas (DataPegawai / bkkr3927_simply2.pegawai)
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(DataPegawai::class, 'id_petugas', 'id');
    }
}

