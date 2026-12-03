<?php

namespace App\Http\Controllers;

use App\Models\DataPegawai;
use App\Models\HakAksesPegawai;
use App\Models\Petugas;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class PegawaiKontrolController extends Controller
{
    /**
     * Tampilkan halaman kontrol data pegawai dan hak akses khusus SISOVI.
     * Hanya menampilkan data pegawai yang berstatus Aktif.
     */
    public function index(Request $request): Response
    {
        $search = $request->input('search');
        $unitKerjaId = $request->input('unit_kerja_id');
        $selectedRole = $request->input('role');
        $statusAkses = $request->input('status_akses'); // 'semua', 'aktif', 'nonaktif'
        $page = (int) $request->input('page', 1);
        $perPage = 15;

        // 1. Query Pegawai Aktif (status_bekerja = 'Aktif' dan user.status_aktif = 1)
        $query = DataPegawai::where('status_bekerja', 'Aktif')
            ->whereHas('user', function ($q) {
                $q->where('status_aktif', 1);
            })
            ->with(['user', 'unitKerja', 'jabatan']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($u) use ($search) {
                      $u->where('username', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($unitKerjaId) {
            $query->where('unit_kerja_id', $unitKerjaId);
        }

        // Urutkan akun Superadmin utama (Eka Rahayu) di posisi teratas, lalu abjad nama
        $rawPegawai = $query->orderByRaw("CASE WHEN user_id = 175 OR nama_lengkap LIKE '%EKA RAHAYU%' THEN 0 ELSE 1 END")
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        // 2. Ambil data hak akses dan foto profil petugas yang tersimpan di SISOVI
        $allHakAkses = HakAksesPegawai::all()->keyBy('user_id');
        $allPetugas = Petugas::all()->keyBy('user_id');
        $rolePresets = HakAksesPegawai::getRolePresets();

        // 3. Mapping data pegawai lengkap dengan hak akses SISOVI
        $mapped = $rawPegawai->map(function ($p) use ($allHakAkses, $allPetugas, $rolePresets) {
            $uId = $p->user_id;
            $isSuper = HakAksesPegawai::isProtectedSuperadmin($uId, $p->user?->username, $p->user?->name);

            $hakAkses = $allHakAkses->get($uId);
            $petugas = $allPetugas->get($uId);

            $role = 'Petugas Pelayanan';
            $isAktif = true;
            $isSuperadmin = false;
            $catatan = null;

            if ($isSuper) {
                $role = 'Superadmin';
                $isSuperadmin = true;
                $isAktif = true;
                $permissions = $rolePresets['Superadmin']['permissions'];
            } elseif ($hakAkses) {
                $role = $hakAkses->role === 'Admin' ? 'Administrator' : $hakAkses->role;
                if (!in_array($role, ['Superadmin', 'Administrator', 'Petugas Pelayanan', 'Kasir'])) {
                    $role = 'Petugas Pelayanan';
                }
                $isSuperadmin = (bool) $hakAkses->is_superadmin;
                $isAktif = (bool) $hakAkses->is_aktif;
                $catatan = $hakAkses->catatan;
                $permissions = [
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
                ];
            } else {
                // Pegawai aktif yang datanya belum masuk ke tabel hak_akses_pegawai:
                // Hanya bisa melihat halaman menu utama (tidak memiliki akses modul operasional)
                $role = 'Belum Diatur';
                $isSuperadmin = false;
                $isAktif = false;
                $permissions = [
                    'akses_antrian' => false,
                    'akses_pemeriksaan' => false,
                    'akses_billing' => false,
                    'akses_pembayaran' => false,
                    'akses_icv' => false,
                    'akses_rekonsiliasi' => false,
                    'akses_master_pelayanan' => false,
                    'akses_master_screening' => false,
                    'akses_penerimaan_stok' => false,
                    'akses_mutasi_stok' => false,
                    'akses_laporan_stok' => false,
                    'akses_kontrol_pegawai' => false,
                ];
            }

            return [
                'id' => $p->id,
                'user_id' => $uId,
                'nip' => $p->nip,
                'nama_lengkap' => $p->nama_lengkap,
                'nama_lengkap_gelar' => $p->nama_lengkap_gelar,
                'username' => $p->user?->username,
                'unit_kerja_id' => $p->unit_kerja_id,
                'nama_unit_kerja' => $p->unitKerja?->nama_unit_kerja ?? 'Tidak Terdaftar',
                'jabatan' => $p->jabatan?->nama_jabatan ?? 'Pegawai',
                'no_telp' => $p->no_telp,
                'status_bekerja' => $p->status_bekerja,
                'foto_url' => $petugas?->foto_url ?? null,
                'is_protected_superadmin' => $isSuper,
                'has_hak_akses' => ($hakAkses !== null || $isSuper),
                'role' => $role,
                'is_superadmin' => $isSuperadmin,
                'is_aktif' => $isAktif,
                'catatan' => $catatan,
                'permissions' => $permissions,
            ];
        });

        // 4. Hitung Statistik Keseluruhan Pegawai Aktif (4 Role Utama + Belum Diatur)
        $totalPegawaiAktif = $mapped->count();
        $totalSuperadmin = $mapped->where('role', 'Superadmin')->count();
        $totalAdmin = $mapped->whereIn('role', ['Administrator', 'Admin'])->count();
        $totalPelayanan = $mapped->where('role', 'Petugas Pelayanan')->count();
        $totalKasir = $mapped->where('role', 'Kasir')->count();
        $totalBelumDiatur = $mapped->where('role', 'Belum Diatur')->count();
        $totalNonaktifAkses = $mapped->where('is_aktif', false)->count();

        // 5. Filter Koleksi berdasarkan Role & Status Akses
        $filtered = $mapped;
        if ($selectedRole) {
            if ($selectedRole === 'Administrator') {
                $filtered = $filtered->whereIn('role', ['Administrator', 'Admin']);
            } else {
                $filtered = $filtered->where('role', $selectedRole);
            }
        }
        if ($statusAkses === 'aktif') {
            $filtered = $filtered->where('is_aktif', true);
        } elseif ($statusAkses === 'nonaktif') {
            $filtered = $filtered->where('is_aktif', false)->where('has_hak_akses', true);
        } elseif ($statusAkses === 'belum_diatur') {
            $filtered = $filtered->where('has_hak_akses', false);
        }

        // 6. Manual Pagination
        $totalFiltered = $filtered->count();
        $slicedItems = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $slicedItems,
            $totalFiltered,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // 7. Master Unit Kerja untuk Dropdown Filter
        $unitKerjaList = UnitKerja::where('is_aktif', 1)
            ->orderBy('nama_unit_kerja', 'asc')
            ->get(['id', 'nama_unit_kerja', 'kode', 'lokasi']);

        return Inertia::render('PegawaiKontrol/Index', [
            'items' => $paginator,
            'filters' => [
                'search' => $search ?? '',
                'unit_kerja_id' => $unitKerjaId ?? '',
                'role' => $selectedRole ?? '',
                'status_akses' => $statusAkses ?? '',
            ],
            'statistics' => [
                'total_pegawai_aktif' => $totalPegawaiAktif,
                'total_superadmin' => $totalSuperadmin,
                'total_admin' => $totalAdmin,
                'total_pelayanan' => $totalPelayanan,
                'total_kasir' => $totalKasir,
                'total_belum_diatur' => $totalBelumDiatur,
                'total_nonaktif_akses' => $totalNonaktifAkses,
            ],
            'unitKerjaList' => $unitKerjaList,
            'rolePresets' => $rolePresets,
        ]);
    }

    /**
     * Perbarui hak akses pegawai tertentu di SISOVI.
     */
    public function updateHakAkses(Request $request, int $userId): RedirectResponse
    {
        $targetUser = User::find($userId);
        if (!$targetUser) {
            return redirect()->back()->with('error', 'User pegawai tidak ditemukan.');
        }

        // Proteksi Superadmin Utama: Akun Eka Rahayu tidak dapat diubah
        if (HakAksesPegawai::isProtectedSuperadmin($userId, $targetUser->username, $targetUser->name)) {
            return redirect()->back()->with('error', 'Akun Superadmin Utama (Eka Rahayu) memiliki hak akses penuh permanen dan tidak dapat diubah atau dinonaktifkan.');
        }

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:Superadmin,Administrator,Petugas Pelayanan,Kasir'],
            'is_aktif' => ['required', 'boolean'],
            'akses_antrian' => ['boolean'],
            'akses_pemeriksaan' => ['boolean'],
            'akses_billing' => ['boolean'],
            'akses_pembayaran' => ['boolean'],
            'akses_icv' => ['boolean'],
            'akses_rekonsiliasi' => ['boolean'],
            'akses_master_pelayanan' => ['boolean'],
            'akses_master_screening' => ['boolean'],
            'akses_penerimaan_stok' => ['boolean'],
            'akses_mutasi_stok' => ['boolean'],
            'akses_laporan_stok' => ['boolean'],
            'akses_kontrol_pegawai' => ['boolean'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $authId = Auth::id();
        $isSuperadminRole = ($validated['role'] === 'Superadmin');

        // Sesuaikan permissions berdasarkan role
        $rolePresets = HakAksesPegawai::getRolePresets();
        $preset = $rolePresets[$validated['role']]['permissions'] ?? null;

        $payload = [
            'pegawai_id' => $targetUser->dataPegawai?->id,
            'role' => $validated['role'],
            'is_superadmin' => $isSuperadminRole,
            'is_aktif' => $validated['is_aktif'],
            'catatan' => $validated['catatan'] ?? null,
            'updated_by' => $authId,
        ];

        $modules = [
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
        ];

        foreach ($modules as $mod) {
            if ($validated['role'] === 'Superadmin' || $validated['role'] === 'Administrator') {
                $payload[$mod] = true;
            } elseif ($preset) {
                // Gunakan nilai checkbox inputan jika ada, atau default preset
                $payload[$mod] = array_key_exists($mod, $validated)
                    ? (bool) $validated[$mod]
                    : (bool) ($preset[$mod] ?? false);
            } else {
                $payload[$mod] = (bool) ($validated[$mod] ?? false);
            }
        }

        HakAksesPegawai::updateOrCreate(
            ['user_id' => $userId],
            array_merge($payload, ['created_by' => $authId])
        );

        $namaPegawai = $targetUser->dataPegawai?->nama_lengkap_gelar ?? $targetUser->name ?? "User #{$userId}";
        return redirect()->back()->with('success', "Hak akses SISOVI untuk '{$namaPegawai}' berhasil diperbarui sebagai [{$validated['role']}].");
    }

    /**
     * Ubah status akses SISOVI pegawai secara cepat (Aktifkan / Nonaktifkan).
     */
    public function toggleStatusAkses(Request $request, int $userId): RedirectResponse
    {
        $targetUser = User::find($userId);
        if (!$targetUser) {
            return redirect()->back()->with('error', 'User pegawai tidak ditemukan.');
        }

        if (HakAksesPegawai::isProtectedSuperadmin($userId, $targetUser->username, $targetUser->name)) {
            return redirect()->back()->with('error', 'Status akses Superadmin Utama (Eka Rahayu) tidak dapat dinonaktifkan.');
        }

        $record = HakAksesPegawai::where('user_id', $userId)->first();
        if (!$record) {
            return redirect()->back()->with('error', "Pegawai ini belum dikonfigurasikan hak aksesnya di SISOVI. Silakan gunakan tombol 'Atur Hak Akses' terlebih dahulu.");
        }

        $newStatus = !$record->is_aktif;

        $record->update([
            'is_aktif' => $newStatus,
            'updated_by' => Auth::id(),
        ]);

        $namaPegawai = $targetUser->dataPegawai?->nama_lengkap_gelar ?? $targetUser->name ?? "User #{$userId}";
        $labelStatus = $newStatus ? 'diizinkan mengakses' : 'dinonaktifkan dari';

        return redirect()->back()->with('success', "Pegawai '{$namaPegawai}' berhasil {$labelStatus} sistem SISOVI.");
    }
}
