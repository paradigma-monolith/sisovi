<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Model;

class UnitKerja extends Model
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
    protected $table = 'master_unit_kerja';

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
        'kode',
        'nama_unit_kerja',
        'lokasi',
        'is_aktif',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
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
        'id_unit_kerja',
        'unit_kerja',
        'is_vaksinasi',
    ];

    /**
     * The "booted" method of the model.
     * Tampilkan hanya unit kerja yang aktif (is_aktif = 1).
     */
    protected static function booted(): void
    {
        static::addGlobalScope('aktif', function (Builder $query) {
            $query->where('is_aktif', 1);
        });
    }

    /**
     * Accessor for backward compatibility with id_unit_kerja.
     */
    public function getIdUnitKerjaAttribute(): ?int
    {
        return $this->attributes['id'] ?? null;
    }

    /**
     * Accessor for backward compatibility with unit_kerja.
     */
    public function getUnitKerjaAttribute(): ?string
    {
        return $this->attributes['nama_unit_kerja'] ?? null;
    }

    /**
     * Accessor untuk mengecek apakah unit kerja menyediakan pelayanan vaksinasi.
     * Default true jika belum ada record di unit_kerja_vaksinasi.
     */
    public function getIsVaksinasiAttribute(): bool
    {
        if ($this->relationLoaded('settingVaksinasi')) {
            return $this->settingVaksinasi ? (bool) $this->settingVaksinasi->is_vaksinasi : true;
        }

        $setting = UnitKerjaVaksinasi::where('id_unit_kerja', $this->attributes['id'] ?? 0)->first();
        return $setting ? (bool) $setting->is_vaksinasi : true;
    }

    /**
     * Relasi ke pengaturan vaksinasi di database SISOVI.
     */
    public function settingVaksinasi(): HasOne
    {
        return $this->hasOne(UnitKerjaVaksinasi::class, 'id_unit_kerja', 'id');
    }

    /**
     * Relasi ke data pegawai.
     */
    public function dataPegawai(): HasMany
    {
        return $this->hasMany(DataPegawai::class, 'unit_kerja_id', 'id');
    }
}

