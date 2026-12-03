<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $petugas = null;
        $hakAkses = null;

        if ($user) {
            $user->loadMissing(['dataPegawai.unitKerja']);
            $petugas = \App\Models\Petugas::where('user_id', $user->id)->first();
            $hakAkses = \App\Models\HakAksesPegawai::where('user_id', $user->id)->first();

            // Proteksi akun Superadmin utama (Eka Rahayu) selalu aktif dan terdaftar
            if (!$hakAkses && \App\Models\HakAksesPegawai::isProtectedSuperadmin($user->id, $user->username, $user->name)) {
                $hakAkses = \App\Models\HakAksesPegawai::getOrCreateForUser($user);
            }
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'id_user' => $user->id,
                    'username' => $user->username,
                    'nama' => $user->dataPegawai?->nama_lengkap_gelar ?? $user->dataPegawai?->nama_lengkap ?? $user->name ?? $user->username,
                    'name' => $user->name,
                    'email' => $user->email,
                    'nip' => $user->dataPegawai?->nip ?? null,
                    'unit_kerja' => $user->dataPegawai?->unitKerja?->nama_unit_kerja ?? null,
                    'nama_unit_kerja' => $user->dataPegawai?->unitKerja?->nama_unit_kerja ?? null,
                    'foto_url' => $petugas?->foto_url ?? null,
                    'foto_profil' => $petugas?->foto_profil ?? null,
                    'role' => $hakAkses?->role ?? (\App\Models\HakAksesPegawai::isProtectedSuperadmin($user->id, $user->username, $user->name) ? 'Superadmin' : null),
                    'is_superadmin' => (bool) (($hakAkses?->is_superadmin ?? false) || \App\Models\HakAksesPegawai::isProtectedSuperadmin($user->id, $user->username, $user->name)),
                    'is_protected_superadmin' => \App\Models\HakAksesPegawai::isProtectedSuperadmin($user->id, $user->username, $user->name),
                    'has_hak_akses' => (bool) ($hakAkses !== null),
                    'hak_akses' => $hakAkses ? [
                        'role' => $hakAkses->role,
                        'is_superadmin' => (bool) $hakAkses->is_superadmin,
                        'is_aktif' => (bool) $hakAkses->is_aktif,
                        'akses_antrian' => (bool) $hakAkses->akses_antrian,
                        'akses_pemeriksaan' => (bool) $hakAkses->akses_pemeriksaan,
                        'akses_billing' => (bool) $hakAkses->akses_billing,
                        'akses_pembayaran' => (bool) $hakAkses->akses_pembayaran,
                        'akses_icv' => (bool) $hakAkses->akses_icv,
                        'akses_rekonsiliasi' => (bool) $hakAkses->akses_rekonsiliasi,
                        'akses_master_pelayanan' => (bool) $hakAkses->akses_master_pelayanan,
                        'akses_master_screening' => (bool) $hakAkses->akses_master_screening,
                        'akses_penerimaan_stok' => (bool) $hakAkses->akses_penerimaan_stok,
                        'akses_mutasi_stok' => (bool) $hakAkses->akses_mutasi_stok,
                        'akses_laporan_stok' => (bool) $hakAkses->akses_laporan_stok,
                        'akses_kontrol_pegawai' => (bool) $hakAkses->akses_kontrol_pegawai,
                    ] : null,
                    'pegawai' => $user->dataPegawai ? [
                        'id' => $user->dataPegawai->id,
                        'id_data_pegawai' => $user->dataPegawai->id,
                        'nip' => $user->dataPegawai->nip,
                        'nama_lengkap' => $user->dataPegawai->nama_lengkap,
                        'nama' => $user->dataPegawai->nama_lengkap,
                        'nama_lengkap_gelar' => $user->dataPegawai->nama_lengkap_gelar,
                        'gelar_depan' => $user->dataPegawai->gelar_depan,
                        'gelar_belakang' => $user->dataPegawai->gelar_belakang,
                        'unit_kerja_id' => $user->dataPegawai->unit_kerja_id,
                        'unit_kerja' => $user->dataPegawai->unitKerja ? [
                            'id' => $user->dataPegawai->unitKerja->id,
                            'id_unit_kerja' => $user->dataPegawai->unitKerja->id,
                            'kode' => $user->dataPegawai->unitKerja->kode,
                            'nama_unit_kerja' => $user->dataPegawai->unitKerja->nama_unit_kerja,
                            'unit_kerja' => $user->dataPegawai->unitKerja->nama_unit_kerja,
                            'lokasi' => $user->dataPegawai->unitKerja->lokasi,
                            'is_aktif' => $user->dataPegawai->unitKerja->is_aktif,
                        ] : null,
                    ] : null,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
                'auto_print_billing_id' => fn () => $request->session()->get('auto_print_billing_id'),
            ],
        ];
    }
}
