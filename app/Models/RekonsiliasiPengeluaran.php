<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RekonsiliasiPengeluaran extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rekonsiliasi_pengeluaran';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_rekonsiliasi';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tanggal_rekonsiliasi',
        'id_unit_kerja',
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
            'tanggal_rekonsiliasi' => 'date',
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
        'is_editable',
    ];

    /**
     * Cek apakah rekonsiliasi masih dapat diedit.
     * Aturan: Setelah input rekonsiliasi hari ini maka bisa edit sebelum besok.
     */
    public function getIsEditableAttribute(): bool
    {
        if (empty($this->tanggal_rekonsiliasi)) {
            return false;
        }

        return Carbon::parse($this->tanggal_rekonsiliasi)->isToday();
    }

    /**
     * Relasi ke Detail Rekonsiliasi
     */
    public function details(): HasMany
    {
        return $this->hasMany(RekonsiliasiPengeluaranDetail::class, 'id_rekonsiliasi', 'id_rekonsiliasi');
    }

    /**
     * Relasi ke Unit Kerja (bkkr3927_simply2.master_unit_kerja)
     */
    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'id_unit_kerja', 'id');
    }

    /**
     * Relasi ke Petugas Pembuat
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Relasi ke Petugas Pengubah
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }
}

