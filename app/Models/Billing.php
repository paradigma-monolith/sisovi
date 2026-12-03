<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Billing extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'billing';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_billing';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_pendaftaran',
        'kode_billing',
        'total_biaya',
        'nominal_bayar',
        'kembalian',
        'items',
        'status_pembayaran',
        'metode_pembayaran',
        'id_petugas_billing',
        'id_petugas_kasir',
        'tanggal_tagihan',
        'tanggal_bayar',
        'catatan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_biaya' => 'decimal:2',
            'nominal_bayar' => 'decimal:2',
            'kembalian' => 'decimal:2',
            'items' => 'array',
            'tanggal_tagihan' => 'datetime',
            'tanggal_bayar' => 'datetime',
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
     * Relasi ke Petugas Pembuat Billing (DataPegawai / bkkr3927_simply2.pegawai)
     */
    public function petugasBilling(): BelongsTo
    {
        return $this->belongsTo(DataPegawai::class, 'id_petugas_billing', 'id');
    }

    /**
     * Relasi ke Petugas Kasir (DataPegawai / bkkr3927_simply2.pegawai)
     */
    public function petugasKasir(): BelongsTo
    {
        return $this->belongsTo(DataPegawai::class, 'id_petugas_kasir', 'id');
    }
}

