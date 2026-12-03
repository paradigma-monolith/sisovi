<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekonsiliasiPengeluaranDetail extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rekonsiliasi_pengeluaran_detail';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_detail';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_rekonsiliasi',
        'id_biaya',
        'nama_layanan_snapshot',
        'sisovi_jumlah',
        'realisasi_jumlah',
        'selisih',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sisovi_jumlah' => 'integer',
            'realisasi_jumlah' => 'integer',
            'selisih' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke Header Rekonsiliasi
     */
    public function rekonsiliasi(): BelongsTo
    {
        return $this->belongsTo(RekonsiliasiPengeluaran::class, 'id_rekonsiliasi', 'id_rekonsiliasi');
    }

    /**
     * Relasi ke Master Jenis Pelayanan
     */
    public function jenisPelayanan(): BelongsTo
    {
        return $this->belongsTo(JenisPelayanan::class, 'id_biaya', 'id_jenis_pelayanan');
    }
}

