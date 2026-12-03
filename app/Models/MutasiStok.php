<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MutasiStok extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mutasi_stok';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_mutasi_stok';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tanggal_mutasi',
        'id_unit_kerja_asal',
        'id_unit_kerja_tujuan',
        'no_dokumen',
        'catatan',
        'status_penerimaan',
        'diterima_by',
        'diterima_at',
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
            'tanggal_mutasi' => 'date',
            'diterima_at' => 'datetime',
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
     * Accessor untuk total kuantitas vaksin yang dimutasi.
     */
    public function getTotalQtyAttribute(): int
    {
        if ($this->relationLoaded('details')) {
            return (int) $this->details->sum('qty');
        }

        return (int) $this->details()->sum('qty');
    }

    /**
     * Accessor untuk total jenis vaksin yang dimutasi.
     */
    public function getTotalItemsAttribute(): int
    {
        if ($this->relationLoaded('details')) {
            return $this->details->count();
        }

        return $this->details()->count();
    }

    /**
     * Relasi ke Rincian / Detail Mutasi Stok.
     */
    public function details(): HasMany
    {
        return $this->hasMany(MutasiStokDetail::class, 'id_mutasi_stok', 'id_mutasi_stok');
    }

    /**
     * Relasi ke Unit Kerja Asal (Induk).
     */
    public function unitKerjaAsal(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'id_unit_kerja_asal', 'id');
    }

    /**
     * Relasi ke Unit Kerja Tujuan.
     */
    public function unitKerjaTujuan(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'id_unit_kerja_tujuan', 'id');
    }

    /**
     * Relasi ke User yang menerima mutasi di unit tujuan.
     */
    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_by', 'id');
    }

    /**
     * Relasi ke User yang membuat mutasi (petugas pengirim).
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
