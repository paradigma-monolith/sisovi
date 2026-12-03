<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreeningKesehatanDetail extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'screening_kesehatan_detail';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_screening_kesehatan_detail';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_screening_kesehatan',
        'id_pertanyaan_screening',
        'jawaban',
        'keterangan_tambahan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jawaban' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke Screening Kesehatan
     */
    public function screeningKesehatan(): BelongsTo
    {
        return $this->belongsTo(ScreeningKesehatan::class, 'id_screening_kesehatan', 'id_screening_kesehatan');
    }

    /**
     * Relasi ke Pertanyaan Screening
     */
    public function pertanyaanScreening(): BelongsTo
    {
        return $this->belongsTo(PertanyaanScreening::class, 'id_pertanyaan_screening', 'id_pertanyaan_screening');
    }
}

