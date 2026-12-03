<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenggunaJasa extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pengguna_jasa';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_pengguna_jasa';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'negara_tujuan',
        'tanggal_berangkat',
        'tanggal_lahir',
        'no_passport',
        'nama',
        'nama_passport',
        'email',
        'no_hp',
        'usia',
        'jenis_kelamin',
        'tinggi_badan',
        'berat_badan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_berangkat' => 'date',
            'tanggal_lahir' => 'date',
            'usia' => 'integer',
            'tinggi_badan' => 'decimal:2',
            'berat_badan' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Mutator untuk tinggi_badan: simpan 2 angka di belakang koma (format 0.00).
     */
    public function setTinggiBadanAttribute(mixed $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['tinggi_badan'] = null;
            return;
        }

        $normalized = str_replace(',', '.', (string) $value);
        $this->attributes['tinggi_badan'] = is_numeric($normalized) ? round((float) $normalized, 2) : null;
    }

    /**
     * Mutator untuk berat_badan: simpan 2 angka di belakang koma (format 0.00).
     */
    public function setBeratBadanAttribute(mixed $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['berat_badan'] = null;
            return;
        }

        $normalized = str_replace(',', '.', (string) $value);
        $this->attributes['berat_badan'] = is_numeric($normalized) ? round((float) $normalized, 2) : null;
    }

    /**
     * Relasi ke Pendaftaran.
     */
    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'id_pengguna_jasa', 'id_pengguna_jasa');
    }
}

