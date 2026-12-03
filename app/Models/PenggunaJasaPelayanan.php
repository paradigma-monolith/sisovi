<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenggunaJasaPelayanan extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pengguna_jasa_pelayanan';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_pengguna_jasa_pelayanan';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_pendaftaran',
        'id_jenis_pelayanan_unit_kerja',
    ];

    /**
     * Relasi ke Pendaftaran
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Relasi ke Jenis Pelayanan Unit Kerja
     */
    public function jenisPelayananUnitKerja(): BelongsTo
    {
        return $this->belongsTo(JenisPelayananUnitKerja::class, 'id_jenis_pelayanan_unit_kerja', 'id_jenis_pelayanan_unit_kerja');
    }
}

