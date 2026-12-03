<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisPelayanan extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'jenis_pelayanan';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_jenis_pelayanan';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_pelayanan',
        'kategori',
        'biaya_pelayanan',
        'created_by',
        'updated_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'biaya_pelayanan' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke pengaturan ketersediaan di unit kerja
     */
    public function unitKerjaPelayanan(): HasMany
    {
        return $this->hasMany(JenisPelayananUnitKerja::class, 'id_jenis_pelayanan', 'id_jenis_pelayanan');
    }

    /**
     * Alias relasi ke jenis pelayanan unit kerja
     */
    public function jenisPelayananUnitKerja(): HasMany
    {
        return $this->hasMany(JenisPelayananUnitKerja::class, 'id_jenis_pelayanan', 'id_jenis_pelayanan');
    }
}

