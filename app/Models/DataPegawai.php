<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class DataPegawai extends Model
{
    use HasFactory;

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
    protected $table = 'pegawai';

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
        'user_id',
        'nip',
        'nama_lengkap',
        'gelar_depan',
        'gelar_belakang',
        'unit_kerja_id',
        'jabatan_id',
        'golongan_id',
        'substansi_id',
        'tim_kerja_id',
        'status_pegawai_id',
        'status_bekerja',
        'no_telp',
        'masa_kerja',
        'tgl_awal_masa',
        'pelatihan_jafung_data',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tgl_awal_masa' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'id_data_pegawai',
        'id_unit_kerja',
        'nama',
        'nama_lengkap_gelar',
    ];

    /**
     * Accessor for backward compatibility with id_data_pegawai.
     */
    public function getIdDataPegawaiAttribute(): ?int
    {
        return $this->attributes['id'] ?? null;
    }

    /**
     * Accessor for backward compatibility with id_unit_kerja.
     */
    public function getIdUnitKerjaAttribute(): ?int
    {
        return $this->attributes['unit_kerja_id'] ?? null;
    }

    /**
     * Accessor for backward compatibility with nama.
     */
    public function getNamaAttribute(): ?string
    {
        return $this->attributes['nama_lengkap'] ?? null;
    }

    /**
     * Accessor untuk nama lengkap beserta gelar depan dan belakang.
     */
    public function getNamaLengkapGelarAttribute(): string
    {
        $parts = [];
        if (!empty($this->gelar_depan)) {
            $parts[] = trim($this->gelar_depan);
        }
        $parts[] = trim($this->nama_lengkap ?? '');
        $nama = implode(' ', array_filter($parts));
        if (!empty($this->gelar_belakang)) {
            $nama .= ', ' . trim($this->gelar_belakang);
        }
        return $nama ?: ($this->nama_lengkap ?? '');
    }

    /**
     * Relasi ke User (bkkr3927_simply2.users)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Relasi ke Unit Kerja (bkkr3927_simply2.master_unit_kerja)
     */
    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id', 'id');
    }

    /**
     * Relasi ke Master Jabatan (bkkr3927_simply2.master_jabatan)
     */
    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(MasterJabatan::class, 'jabatan_id', 'id');
    }
}

