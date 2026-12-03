<?php

namespace App\Http\Controllers;

use App\Models\JenisPelayanan;
use App\Models\JenisPelayananUnitKerja;
use App\Models\UnitKerja;
use App\Models\UnitKerjaVaksinasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class JenisPelayananController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $search = $request->input('search');
        $kategori = $request->input('kategori');
        $activeTab = $request->input('tab', 'pelayanan');

        $query = JenisPelayanan::with('unitKerjaPelayanan.updater:id,name,username');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelayanan', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        if ($kategori) {
            $query->where('kategori', $kategori);
        }

        $items = $query->orderByRaw("FIELD(kategori, 'Umum', 'Sertifikat', 'Vaksinasi')")
            ->orderBy('nama_pelayanan', 'asc')
            ->paginate(10)
            ->withQueryString();

        $kategoriList = JenisPelayanan::distinct()
            ->whereNotNull('kategori')
            ->pluck('kategori')
            ->values();

        // Ambil semua daftar pelayanan untuk pemetaan per-unit kerja
        $allPelayananList = JenisPelayanan::orderByRaw("FIELD(kategori, 'Umum', 'Sertifikat', 'Vaksinasi')")
            ->orderBy('nama_pelayanan', 'asc')
            ->get(['id_jenis_pelayanan', 'nama_pelayanan', 'kategori', 'biaya_pelayanan']);

        // Ambil pengaturan kontrol vaksinasi unit kerja dari database SISOVI
        $vaksinasiSettings = UnitKerjaVaksinasi::all()->keyBy('id_unit_kerja');

        // Ambil semua relasi jenis_pelayanan_unit_kerja dengan updater
        $allUnitKerjaPelayanan = JenisPelayananUnitKerja::with('updater:id,name,username')->get();

        // Ambil daftar unit kerja aktif dari database bkkr3927_simply2.master_unit_kerja (is_aktif = 1)
        $unitKerjaQuery = UnitKerja::where('is_aktif', 1)->orderBy('nama_unit_kerja', 'asc');

        // Jika user bukan superadmin/administrator, filter hanya unit kerjanya sendiri
        if (!Auth::user()->is_superadmin && Auth::user()->role !== 'Administrator') {
            $userUnitKerjaId = Auth::user()->dataPegawai?->unit_kerja_id;
            if ($userUnitKerjaId) {
                $unitKerjaQuery->where('id', $userUnitKerjaId);
            }
        }

        $rawUnitKerja = $unitKerjaQuery->get(['id', 'kode', 'nama_unit_kerja', 'lokasi', 'is_aktif']);

        $unitKerjaList = $rawUnitKerja->map(function ($uk) use ($vaksinasiSettings, $allUnitKerjaPelayanan) {
            $id = $uk->id;
            $setting = $vaksinasiSettings->get($id);
            $isVaksinasi = $setting ? (bool) $setting->is_vaksinasi : true;

            $pelayananForThisUnit = $allUnitKerjaPelayanan->where('id_unit_kerja', $id);
            $totalTersedia = $pelayananForThisUnit->where('is_tersedia', 1)->count();
            $totalBuka = $pelayananForThisUnit->where('is_pendaftaran_buka', 1)->count();

            // Pemetaan ketersediaan per id_jenis_pelayanan
            $servicesMap = [];
            foreach ($pelayananForThisUnit as $p) {
                $servicesMap[$p->id_jenis_pelayanan] = [
                    'is_tersedia' => (bool) $p->is_tersedia,
                    'is_pendaftaran_buka' => (bool) $p->is_pendaftaran_buka,
                    'updated_by_name' => $p->updater?->name,
                ];
            }

            return [
                'id' => $id,
                'id_unit_kerja' => $id,
                'kode' => $uk->kode,
                'nama_unit_kerja' => $uk->nama_unit_kerja,
                'lokasi' => $uk->lokasi,
                'is_aktif' => (bool) $uk->is_aktif,
                'is_vaksinasi' => $isVaksinasi,
                'catatan' => $setting?->catatan,
                'total_tersedia' => $totalTersedia,
                'total_buka' => $totalBuka,
                'services_map' => $servicesMap,
            ];
        });

        return Inertia::render('JenisPelayanan/Index', [
            'items' => $items,
            'filters' => [
                'search' => $search,
                'kategori' => $kategori,
                'tab' => $activeTab,
            ],
            'kategoriList' => $kategoriList,
            'unitKerjaList' => $unitKerjaList,
            'allPelayananList' => $allPelayananList,
        ]);
    }

    /**
     * Update ketersediaan unit kerja untuk jenis pelayanan tertentu.
     */
    public function updateUnitKerja(Request $request, JenisPelayanan $jenisPelayanan): RedirectResponse
    {
        $validated = $request->validate([
            'unit_kerja' => ['required', 'array'],
            'unit_kerja.*.id_unit_kerja' => ['required', 'integer'],
            'unit_kerja.*.is_tersedia' => ['required', 'boolean'],
            'unit_kerja.*.is_pendaftaran_buka' => ['required', 'boolean'],
        ]);

        $authId = Auth::id();

        DB::transaction(function () use ($jenisPelayanan, $validated, $authId) {
            foreach ($validated['unit_kerja'] as $row) {
                JenisPelayananUnitKerja::updateOrCreate(
                    [
                        'id_jenis_pelayanan' => $jenisPelayanan->id_jenis_pelayanan,
                        'id_unit_kerja' => $row['id_unit_kerja'],
                    ],
                    [
                        'is_tersedia' => $row['is_tersedia'],
                        'is_pendaftaran_buka' => $row['is_pendaftaran_buka'],
                        'updated_by' => $authId,
                        'created_by' => $authId,
                    ]
                );
            }
        });

        return redirect()->back()->with('success', "Pengaturan unit kerja untuk pelayanan '{$jenisPelayanan->nama_pelayanan}' berhasil disimpan.");
    }

    /**
     * Update kontrol unit kerja penyedia pelayanan vaksinasi.
     */
    public function updateUnitKerjaVaksinasi(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()->is_superadmin || Auth::user()->role === 'Administrator', 403, 'Akses ditolak.');

        $validated = $request->validate([
            'id_unit_kerja' => ['required', 'integer'],
            'is_vaksinasi' => ['required', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $authId = Auth::id();

        UnitKerjaVaksinasi::updateOrCreate(
            ['id_unit_kerja' => $validated['id_unit_kerja']],
            [
                'is_vaksinasi' => $validated['is_vaksinasi'],
                'catatan' => $validated['catatan'] ?? null,
                'updated_by' => $authId,
                'created_by' => $authId,
            ]
        );

        // Jika dinonaktifkan (is_vaksinasi = false), otomatis tutup pendaftaran vaksinasi di unit ini pada jenis_pelayanan_unit_kerja
        if (!$validated['is_vaksinasi']) {
            $vaksinasiPelayananIds = JenisPelayanan::where('kategori', 'Vaksinasi')->pluck('id_jenis_pelayanan');
            JenisPelayananUnitKerja::where('id_unit_kerja', $validated['id_unit_kerja'])
                ->whereIn('id_jenis_pelayanan', $vaksinasiPelayananIds)
                ->update([
                    'is_pendaftaran_buka' => false,
                    'updated_by' => $authId,
                ]);
        }

        $unit = UnitKerja::find($validated['id_unit_kerja']);
        $unitName = $unit ? $unit->nama_unit_kerja : "Unit Kerja #{$validated['id_unit_kerja']}";
        $statusText = $validated['is_vaksinasi'] ? 'diaktifkan sebagai penyedia' : 'dinonaktifkan dari penyedia';

        return redirect()->back()->with('success', "{$unitName} berhasil {$statusText} pelayanan vaksinasi.");
    }

    /**
     * Bulk update kontrol unit kerja vaksinasi (semua aktif / semua nonaktif).
     */
    public function bulkUpdateUnitKerjaVaksinasi(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()->is_superadmin || Auth::user()->role === 'Administrator', 403, 'Akses ditolak.');

        $validated = $request->validate([
            'is_vaksinasi' => ['required', 'boolean'],
        ]);

        $authId = Auth::id();
        $units = UnitKerja::where('is_aktif', 1)->get();

        foreach ($units as $unit) {
            UnitKerjaVaksinasi::updateOrCreate(
                ['id_unit_kerja' => $unit->id],
                [
                    'is_vaksinasi' => $validated['is_vaksinasi'],
                    'updated_by' => $authId,
                    'created_by' => $authId,
                ]
            );

            if (!$validated['is_vaksinasi']) {
                $vaksinasiPelayananIds = JenisPelayanan::where('kategori', 'Vaksinasi')->pluck('id_jenis_pelayanan');
                JenisPelayananUnitKerja::where('id_unit_kerja', $unit->id)
                    ->whereIn('id_jenis_pelayanan', $vaksinasiPelayananIds)
                    ->update([
                        'is_pendaftaran_buka' => false,
                        'updated_by' => $authId,
                    ]);
            }
        }

        $statusText = $validated['is_vaksinasi'] ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->back()->with('success', "Semua unit kerja berhasil {$statusText} sebagai penyedia pelayanan vaksinasi.");
    }

    /**
     * Update ketersediaan pelayanan untuk unit kerja tertentu.
     */
    public function updatePelayananByUnitKerja(Request $request, int $idUnitKerja): RedirectResponse
    {
        if (!Auth::user()->is_superadmin && Auth::user()->role !== 'Administrator') {
            $userUnitKerjaId = Auth::user()->dataPegawai?->unit_kerja_id;
            abort_unless($userUnitKerjaId == $idUnitKerja, 403, 'Akses ditolak. Anda hanya dapat mengubah ketersediaan pelayanan di unit kerja Anda sendiri.');
        }

        $validated = $request->validate([
            'pelayanan' => ['required', 'array'],
            'pelayanan.*.id_jenis_pelayanan' => ['required', 'integer'],
            'pelayanan.*.is_tersedia' => ['required', 'boolean'],
            'pelayanan.*.is_pendaftaran_buka' => ['required', 'boolean'],
        ]);

        $authId = Auth::id();

        DB::transaction(function () use ($idUnitKerja, $validated, $authId) {
            foreach ($validated['pelayanan'] as $row) {
                JenisPelayananUnitKerja::updateOrCreate(
                    [
                        'id_jenis_pelayanan' => $row['id_jenis_pelayanan'],
                        'id_unit_kerja' => $idUnitKerja,
                    ],
                    [
                        'is_tersedia' => $row['is_tersedia'],
                        'is_pendaftaran_buka' => $row['is_pendaftaran_buka'],
                        'updated_by' => $authId,
                        'created_by' => $authId,
                    ]
                );
            }
        });

        $unit = UnitKerja::find($idUnitKerja);
        $unitName = $unit ? $unit->nama_unit_kerja : "Unit Kerja #{$idUnitKerja}";

        return redirect()->back()->with('success', "Pengaturan ketersediaan pelayanan untuk '{$unitName}' berhasil disimpan.");
    }

    /**
     * Store a newly created resource (supports both single and multiple insert).
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()->is_superadmin || Auth::user()->role === 'Administrator', 403, 'Akses ditolak.');

        // Mendukung multiple insert jika dikirim payload berupa array 'items'
        if ($request->has('items') && is_array($request->input('items'))) {
            $validated = $request->validate([
                'items' => ['required', 'array', 'min:1'],
                'items.*.nama_pelayanan' => ['required', 'string', 'max:255'],
                'items.*.kategori' => ['required', 'string', 'max:255'],
                'items.*.biaya_pelayanan' => ['required', 'numeric', 'min:0'],
            ], [
                'items.min' => 'Minimal harus mengisi 1 data jenis pelayanan.',
                'items.*.nama_pelayanan.required' => 'Nama pelayanan wajib diisi.',
                'items.*.kategori.required' => 'Kategori wajib diisi.',
                'items.*.biaya_pelayanan.required' => 'Biaya pelayanan wajib diisi.',
                'items.*.biaya_pelayanan.numeric' => 'Biaya pelayanan harus berupa angka.',
            ]);

            $authId = Auth::id();
            $count = 0;

            foreach ($validated['items'] as $item) {
                JenisPelayanan::create([
                    'nama_pelayanan' => $item['nama_pelayanan'],
                    'kategori' => $item['kategori'],
                    'biaya_pelayanan' => $item['biaya_pelayanan'],
                    'created_by' => $authId,
                ]);
                $count++;
            }

            return redirect()->back()->with('success', "{$count} data jenis pelayanan berhasil ditambahkan.");
        }

        // Single insert
        $validated = $request->validate([
            'nama_pelayanan' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:255'],
            'biaya_pelayanan' => ['required', 'numeric', 'min:0'],
        ], [
            'nama_pelayanan.required' => 'Nama pelayanan wajib diisi.',
            'kategori.required' => 'Kategori wajib diisi.',
            'biaya_pelayanan.required' => 'Biaya pelayanan wajib diisi.',
            'biaya_pelayanan.numeric' => 'Biaya pelayanan harus berupa angka.',
        ]);

        $validated['created_by'] = Auth::id();

        JenisPelayanan::create($validated);

        return redirect()->back()->with('success', 'Data jenis pelayanan berhasil ditambahkan.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, JenisPelayanan $jenisPelayanan): RedirectResponse
    {
        abort_unless(Auth::user()->is_superadmin || Auth::user()->role === 'Administrator', 403, 'Akses ditolak.');

        $validated = $request->validate([
            'nama_pelayanan' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:255'],
            'biaya_pelayanan' => ['required', 'numeric', 'min:0'],
        ], [
            'nama_pelayanan.required' => 'Nama pelayanan wajib diisi.',
            'kategori.required' => 'Kategori wajib diisi.',
            'biaya_pelayanan.required' => 'Biaya pelayanan wajib diisi.',
            'biaya_pelayanan.numeric' => 'Biaya pelayanan harus berupa angka.',
        ]);

        $validated['updated_by'] = Auth::id();

        $jenisPelayanan->update($validated);

        return redirect()->back()->with('success', 'Data jenis pelayanan berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(JenisPelayanan $jenisPelayanan): RedirectResponse
    {
        abort_unless(Auth::user()->is_superadmin || Auth::user()->role === 'Administrator', 403, 'Akses ditolak.');

        $jenisPelayanan->delete();

        return redirect()->back()->with('success', 'Data jenis pelayanan berhasil dihapus.');
    }
}
