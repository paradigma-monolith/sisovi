<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HakAksesPegawai extends Model
{
    use HasFactory;

    /**
     * The connection name for the model.
     *
     * @var string
     */
    protected $connection = 'mysql';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'hak_akses_pegawai';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_hak_akses';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'pegawai_id',
        'role',
        'is_superadmin',
        'is_aktif',
        'akses_antrian',
        'akses_pemeriksaan',
        'akses_billing',
        'akses_pembayaran',
        'akses_icv',
        'akses_rekonsiliasi',
        'akses_master_pelayanan',
        'akses_master_screening',
        'akses_penerimaan_stok',
        'akses_mutasi_stok',
        'akses_laporan_stok',
        'akses_kontrol_pegawai',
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
            'is_superadmin' => 'boolean',
            'is_aktif' => 'boolean',
            'akses_antrian' => 'boolean',
            'akses_pemeriksaan' => 'boolean',
            'akses_billing' => 'boolean',
            'akses_pembayaran' => 'boolean',
            'akses_icv' => 'boolean',
            'akses_rekonsiliasi' => 'boolean',
            'akses_master_pelayanan' => 'boolean',
            'akses_master_screening' => 'boolean',
            'akses_penerimaan_stok' => 'boolean',
            'akses_mutasi_stok' => 'boolean',
            'akses_laporan_stok' => 'boolean',
            'akses_kontrol_pegawai' => 'boolean',
        ];
    }

    /**
     * Cek apakah user adalah Superadmin permanen yang terlindungi (Eka Rahayu).
     */
    public static function isProtectedSuperadmin(int|string|null $userId, ?string $username = null, ?string $name = null): bool
    {
        $id = (int) $userId;

        // Akun Eka Rahayu (User ID 175 / NIP 240554 / nama Eka Rahayu)
        if ($id === 175) {
            return true;
        }

        if ($username && in_array(strtolower(trim($username)), ['240554', 'ekarahayu'])) {
            return true;
        }

        if ($name && str_contains(strtolower($name), 'eka rahayu')) {
            return true;
        }

        // Jika user yang sedang login adalah Eka Rahayu dan mencocokkan ID dirinya
        if (auth()->check() && auth()->id() === $id && str_contains(strtolower(auth()->user()->name), 'eka rahayu')) {
            return true;
        }

        return false;
    }

    /**
     * Preset hak akses per role (Superadmin, Administrator, Petugas Pelayanan, Kasir).
     */
    public static function getRolePresets(): array
    {
        return [
            'Superadmin' => [
                'label' => 'Superadmin (Akses Penuh)',
                'permissions' => [
                    'akses_antrian' => true,
                    'akses_pemeriksaan' => true,
                    'akses_billing' => true,
                    'akses_pembayaran' => true,
                    'akses_icv' => true,
                    'akses_rekonsiliasi' => true,
                    'akses_master_pelayanan' => true,
                    'akses_master_screening' => true,
                    'akses_penerimaan_stok' => true,
                    'akses_mutasi_stok' => true,
                    'akses_laporan_stok' => true,
                    'akses_kontrol_pegawai' => true,
                ],
            ],
            'Administrator' => [
                'label' => 'Administrator (Akses Seluruh Modul)',
                'permissions' => [
                    'akses_antrian' => true,
                    'akses_pemeriksaan' => true,
                    'akses_billing' => true,
                    'akses_pembayaran' => true,
                    'akses_icv' => true,
                    'akses_rekonsiliasi' => true,
                    'akses_master_pelayanan' => true,
                    'akses_master_screening' => true,
                    'akses_penerimaan_stok' => true,
                    'akses_mutasi_stok' => true,
                    'akses_laporan_stok' => true,
                    'akses_kontrol_pegawai' => true,
                ],
            ],
            'Petugas Pelayanan' => [
                'label' => 'Petugas Pelayanan / Medis',
                'permissions' => [
                    'akses_antrian' => true,
                    'akses_pemeriksaan' => true,
                    'akses_billing' => true,
                    'akses_pembayaran' => true,
                    'akses_icv' => true,
                    'akses_rekonsiliasi' => true,
                    'akses_master_pelayanan' => false,
                    'akses_master_screening' => false,
                    'akses_penerimaan_stok' => false,
                    'akses_mutasi_stok' => false,
                    'akses_laporan_stok' => true,
                    'akses_kontrol_pegawai' => false,
                ],
            ],
            'Kasir' => [
                'label' => 'Kasir / Bendahara Penerimaan',
                'permissions' => [
                    'akses_antrian' => true,
                    'akses_pemeriksaan' => false,
                    'akses_billing' => true,
                    'akses_pembayaran' => true,
                    'akses_icv' => true,
                    'akses_rekonsiliasi' => true,
                    'akses_master_pelayanan' => false,
                    'akses_master_screening' => false,
                    'akses_penerimaan_stok' => false,
                    'akses_mutasi_stok' => false,
                    'akses_laporan_stok' => true,
                    'akses_kontrol_pegawai' => false,
                ],
            ],
        ];
    }

    /**
     * Dapatkan hak akses untuk user tertentu, atau buat hak akses default jika belum ada.
     */
    public static function getOrCreateForUser(User $user): self
    {
        $isSuper = self::isProtectedSuperadmin($user->id, $user->username, $user->name);

        $record = self::where('user_id', $user->id)->first();

        if ($record) {
            // Jika akun adalah protected superadmin, pastikan selalu superadmin penuh
            if ($isSuper && (!$record->is_superadmin || $record->role !== 'Superadmin' || !$record->is_aktif)) {
                $record->update([
                    'role' => 'Superadmin',
                    'is_superadmin' => true,
                    'is_aktif' => true,
                    'akses_antrian' => true,
                    'akses_pemeriksaan' => true,
                    'akses_billing' => true,
                    'akses_pembayaran' => true,
                    'akses_icv' => true,
                    'akses_rekonsiliasi' => true,
                    'akses_master_pelayanan' => true,
                    'akses_master_screening' => true,
                    'akses_penerimaan_stok' => true,
                    'akses_mutasi_stok' => true,
                    'akses_laporan_stok' => true,
                    'akses_kontrol_pegawai' => true,
                ]);
            }
            return $record;
        }

        // Buat record baru
        $pegawai = $user->dataPegawai;
        $defaultRole = $isSuper ? 'Superadmin' : 'Petugas Pelayanan';
        $presets = self::getRolePresets()[$defaultRole]['permissions'];

        return self::create([
            'user_id' => $user->id,
            'pegawai_id' => $pegawai?->id,
            'role' => $defaultRole,
            'is_superadmin' => $isSuper,
            'is_aktif' => true,
            'akses_antrian' => $presets['akses_antrian'] ?? true,
            'akses_pemeriksaan' => $presets['akses_pemeriksaan'] ?? true,
            'akses_billing' => $presets['akses_billing'] ?? true,
            'akses_pembayaran' => $presets['akses_pembayaran'] ?? true,
            'akses_icv' => $presets['akses_icv'] ?? true,
            'akses_rekonsiliasi' => $presets['akses_rekonsiliasi'] ?? true,
            'akses_master_pelayanan' => $presets['akses_master_pelayanan'] ?? false,
            'akses_master_screening' => $presets['akses_master_screening'] ?? false,
            'akses_penerimaan_stok' => $presets['akses_penerimaan_stok'] ?? false,
            'akses_mutasi_stok' => $presets['akses_mutasi_stok'] ?? false,
            'akses_laporan_stok' => $presets['akses_laporan_stok'] ?? true,
            'akses_kontrol_pegawai' => $presets['akses_kontrol_pegawai'] ?? false,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
    }

    /**
     * Relasi ke User SIMPLY2.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Relasi ke Pegawai SIMPLY2.
     */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(DataPegawai::class, 'pegawai_id', 'id');
    }
}
