<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenerimaanStok extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'penerimaan_stok';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_penerimaan_stok';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tanggal_penerimaan',
        'id_unit_kerja',
        'no_dokumen',
        'sumber_penerimaan',
        'catatan',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_penerimaan' => 'date',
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
        'total_qty',
        'total_items',
    ];

    /**
     * Accessor untuk total kuantitas vaksin yang diterima.
     */
    public function getTotalQtyAttribute(): int
    {
        if ($this->relationLoaded('details')) {
            return (int) $this->details->sum('qty');
        }

        return (int) $this->details()->sum('qty');
    }

    /**
     * Accessor untuk total jenis vaksin yang diterima.
     */
    public function getTotalItemsAttribute(): int
    {
        if ($this->relationLoaded('details')) {
            return $this->details->count();
        }

        return $this->details()->count();
    }

    /**
     * Relasi ke Rincian / Detail Penerimaan Stok.
     */
    public function details(): HasMany
    {
        return $this->hasMany(PenerimaanStokDetail::class, 'id_penerimaan_stok', 'id_penerimaan_stok');
    }

    /**
     * Relasi ke Unit Kerja penerima (di database SIMPLY2).
     */
    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'id_unit_kerja', 'id');
    }

    /**
     * Relasi ke User yang mencatat transaksi (petugas penerima).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Relasi ke User yang terakhir memperbarui.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }
}
