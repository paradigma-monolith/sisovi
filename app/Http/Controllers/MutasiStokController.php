<?php

namespace App\Http\Controllers;

use App\Models\JenisPelayanan;
use App\Models\MutasiStok;
use App\Models\MutasiStokDetail;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MutasiStokController extends Controller
{
    /**
     * Dapatkan Unit Kerja Induk (Balai Kekarantinaan Kesehatan Kelas I Bandung).
     */
    private function getIndukUnit(): ?UnitKerja
    {
        return UnitKerja::where('is_aktif', 1)
            ->where(function ($q) {
                $q->where('nama_unit_kerja', 'like', '%Balai Kekarantinaan Kesehatan Kelas I Bandung%')
                    ->orWhere('id', 13);
            })
            ->first() ?? UnitKerja::find(13);
    }

    /**
     * Hitung sisa stok vaksin yang tersedia di Induk (Balai Kekarantinaan Kesehatan Kelas I Bandung).
     * Sisa Stok = Total Penerimaan di Induk - Total Mutasi Keluar dari Induk.
     *
     * @param int|null $excludeMutasiId Abaikan mutasi ini (untuk mode edit)
     * @return \Illuminate\Support\Collection
     */
    private function getStokVaksinInduk(?int $excludeMutasiId = null)
    {
        $indukUnit = $this->getIndukUnit();
        $indukId = $indukUnit ? (string) $indukUnit->id : '13';

        // 1. Total kuantitas penerimaan vaksin di Induk
        $penerimaanTotals = \App\Models\PenerimaanStokDetail::whereHas('penerimaanStok', function ($q) use ($indukId) {
            $q->where('id_unit_kerja', $indukId);
        })
            ->select('id_biaya', DB::raw('SUM(qty) as total_masuk'))
            ->groupBy('id_biaya')
            ->pluck('total_masuk', 'id_biaya');

        // 2. Total kuantitas mutasi keluar dari Induk
        $mutasiQuery = MutasiStokDetail::whereHas('mutasiStok', function ($q) use ($indukId, $excludeMutasiId) {
            $q->where('id_unit_kerja_asal', $indukId);
            if ($excludeMutasiId) {
                $q->where('mutasi_stok.id_mutasi_stok', '!=', $excludeMutasiId);
            }
        })
            ->select('id_biaya', DB::raw('SUM(qty) as total_keluar'))
            ->groupBy('id_biaya');

        $mutasiTotals = $mutasiQuery->pluck('total_keluar', 'id_biaya');

        // 3. Ambil data master jenis pelayanan vaksin
        $masterPelayanan = JenisPelayanan::where(function ($q) {
            $q->where('kategori', 'Vaksinasi')
                ->orWhere('nama_pelayanan', 'like', '%vaksin%');
        })
            ->orderBy('nama_pelayanan', 'asc')
            ->get(['id_jenis_pelayanan', 'nama_pelayanan', 'kategori', 'biaya_pelayanan']);

        if ($masterPelayanan->isEmpty()) {
            $masterPelayanan = JenisPelayanan::orderBy('nama_pelayanan', 'asc')->get();
        }

        return $masterPelayanan->map(function ($jp) use ($penerimaanTotals, $mutasiTotals) {
            $masuk = (int) ($penerimaanTotals[$jp->id_jenis_pelayanan] ?? 0);
            $keluar = (int) ($mutasiTotals[$jp->id_jenis_pelayanan] ?? 0);
            $sisa = max(0, $masuk - $keluar);

            return [
                'id_jenis_pelayanan' => $jp->id_jenis_pelayanan,
                'id_biaya' => $jp->id_jenis_pelayanan,
                'nama_pelayanan' => $jp->nama_pelayanan,
                'kategori' => $jp->kategori,
                'biaya_pelayanan' => $jp->biaya_pelayanan,
                'total_masuk' => $masuk,
                'total_keluar' => $keluar,
                'stok_induk' => $sisa,
                'sisa_stok' => $sisa,
            ];
        });
    }

    /**
     * Tampilkan halaman daftar mutasi stok vaksin dari induk ke unit kerja.
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;

        $indukUnit = $this->getIndukUnit();
        $indukId = $indukUnit ? (string) $indukUnit->id : '13';

        // Filter parameter
        $search = $request->input('search');
        $selectedUnitTujuan = $request->input('unit_kerja_tujuan');
        $selectedStatus = $request->input('status');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $isAdmin = $user->is_superadmin;

        // Query Utama Mutasi Stok
        $query = MutasiStok::with([
            'details.jenisPelayanan',
            'unitKerjaAsal',
            'unitKerjaTujuan',
            'penerima.dataPegawai',
            'creator.dataPegawai',
            'updater.dataPegawai',
        ]);

        // Restriksi data untuk user biasa (non-admin)
        if (!$isAdmin) {
            if ($officerUnitKerjaId) {
                $query->where('id_unit_kerja_tujuan', $officerUnitKerjaId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // Filter berdasarkan unit kerja tujuan jika dipilih
        if ($selectedUnitTujuan) {
            $query->where('id_unit_kerja_tujuan', $selectedUnitTujuan);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_dokumen', 'like', "%{$search}%")
                    ->orWhere('catatan', 'like', "%{$search}%")
                    ->orWhereHas('unitKerjaTujuan', function ($uk) use ($search) {
                        $uk->where('nama_unit_kerja', 'like', "%{$search}%");
                    })
                    ->orWhereHas('details.jenisPelayanan', function ($sub) use ($search) {
                        $sub->where('nama_pelayanan', 'like', "%{$search}%");
                    });
            });
        }

        if ($selectedStatus) {
            $query->where('status_penerimaan', $selectedStatus);
        }

        if ($startDate) {
            $query->whereDate('tanggal_mutasi', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('tanggal_mutasi', '<=', $endDate);
        }

        $items = $query->orderBy('tanggal_mutasi', 'desc')
            ->orderBy('id_mutasi_stok', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Hitung Statistik / KPI Cards
        $statsQuery = MutasiStok::query();

        // Restriksi data untuk user biasa (non-admin) pada statistik
        if (!$isAdmin) {
            if ($officerUnitKerjaId) {
                $statsQuery->where('id_unit_kerja_tujuan', $officerUnitKerjaId);
            } else {
                $statsQuery->whereRaw('1 = 0');
            }
        }

        if ($selectedUnitTujuan) {
            $statsQuery->where('id_unit_kerja_tujuan', $selectedUnitTujuan);
        }

        $totalMutasi = (clone $statsQuery)->count();
        $totalDosis = MutasiStokDetail::whereIn('id_mutasi_stok', (clone $statsQuery)->pluck('id_mutasi_stok'))->sum('qty');
        $totalDiterima = (clone $statsQuery)->where('status_penerimaan', 'Diterima')->count();
        $totalDikirim = (clone $statsQuery)->where('status_penerimaan', 'Dikirim')->count();

        // Master Data
        $allUnitKerja = UnitKerja::where('is_aktif', 1)->orderBy('nama_unit_kerja', 'asc')->get();
        $unitKerjaTujuanList = $allUnitKerja->filter(function ($u) use ($indukId) {
            return (string) $u->id !== $indukId;
        })->values();

        $masterPelayanan = JenisPelayanan::where('kategori', 'Vaksinasi')
            ->orWhere('nama_pelayanan', 'like', '%vaksin%')
            ->orderBy('nama_pelayanan', 'asc')
            ->get(['id_jenis_pelayanan', 'nama_pelayanan', 'kategori', 'biaya_pelayanan']);

        if ($masterPelayanan->isEmpty()) {
            $masterPelayanan = JenisPelayanan::orderBy('nama_pelayanan', 'asc')->get();
        }

        // Ketersediaan Stok Vaksin di Induk
        $stokVaksinInduk = $this->getStokVaksinInduk();
        $vaksinTersediaInduk = $stokVaksinInduk->filter(fn($v) => $v['sisa_stok'] > 0)->values();

        return Inertia::render('MutasiStok/Index', [
            'items' => $items,
            'filters' => [
                'search' => $search ?? '',
                'unit_kerja_tujuan' => $selectedUnitTujuan ?? '',
                'status' => $selectedStatus ?? '',
                'start_date' => $startDate ?? '',
                'end_date' => $endDate ?? '',
            ],
            'statistics' => [
                'total_mutasi' => (int) $totalMutasi,
                'total_dosis' => (int) $totalDosis,
                'total_diterima' => (int) $totalDiterima,
                'total_dikirim' => (int) $totalDikirim,
            ],
            'indukUnit' => $indukUnit,
            'unitKerjaTujuanList' => $unitKerjaTujuanList,
            'masterPelayanan' => $masterPelayanan,
            'stokVaksinInduk' => $stokVaksinInduk,
            'vaksinTersediaInduk' => $vaksinTersediaInduk,
            'officerUnitKerjaId' => $officerUnitKerjaId ? (string) $officerUnitKerjaId : null,
            'isIndukOfficer' => !$officerUnitKerjaId || (string) $officerUnitKerjaId === $indukId,
        ]);
    }

    /**
     * Simpan data mutasi stok baru dari Induk ke Unit Kerja Tujuan.
     */
    public function store(Request $request): RedirectResponse
    {
        $indukUnit = $this->getIndukUnit();
        $indukId = $indukUnit ? (string) $indukUnit->id : '13';

        $validated = $request->validate([
            'tanggal_mutasi' => ['required', 'date'],
            'id_unit_kerja_tujuan' => ['required', 'max:50'],
            'no_dokumen' => ['required', 'string', 'max:100'],
            'status_penerimaan' => ['required', 'in:Diterima,Dikirim'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_biaya' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_mutasi.required' => 'Tanggal mutasi wajib diisi.',
            'id_unit_kerja_tujuan.required' => 'Unit kerja tujuan mutasi wajib dipilih.',
            'no_dokumen.required' => 'Nomor dokumen BAST mutasi wajib diisi.',
            'status_penerimaan.required' => 'Status penerimaan wajib dipilih.',
            'items.required' => 'Minimal harus mengisi 1 item vaksin.',
            'items.min' => 'Minimal harus mengisi 1 item vaksin.',
            'items.*.id_biaya.required' => 'Jenis vaksin wajib dipilih.',
            'items.*.qty.required' => 'Jumlah kuantitas wajib diisi.',
            'items.*.qty.min' => 'Jumlah kuantitas minimal 1 dosis.',
        ]);

        // Validasi Ketersediaan Sisa Stok di Induk
        $stokIndukMap = $this->getStokVaksinInduk()->keyBy('id_jenis_pelayanan');
        $requestedPerVaksin = [];
        foreach ($validated['items'] as $item) {
            $idBiaya = (int) $item['id_biaya'];
            $qty = (int) $item['qty'];
            $requestedPerVaksin[$idBiaya] = ($requestedPerVaksin[$idBiaya] ?? 0) + $qty;
        }

        foreach ($requestedPerVaksin as $idBiaya => $totalQty) {
            $vaksin = $stokIndukMap->get($idBiaya);
            $namaVaksin = $vaksin['nama_pelayanan'] ?? "Vaksin #{$idBiaya}";
            $sisaStok = (int) ($vaksin['sisa_stok'] ?? 0);

            if ($sisaStok <= 0) {
                return redirect()->back()->withErrors([
                    'items' => "Vaksin '{$namaVaksin}' tidak memiliki stok yang tersedia di Induk.",
                ])->withInput();
            }

            if ($totalQty > $sisaStok) {
                return redirect()->back()->withErrors([
                    'items' => "Jumlah mutasi vaksin '{$namaVaksin}' ({$totalQty} dosis) melebihi sisa stok yang tersedia di Induk ({$sisaStok} dosis).",
                ])->withInput();
            }
        }

        $authId = auth()->id();

        DB::transaction(function () use ($validated, $indukId, $authId) {
            $isDiterima = $validated['status_penerimaan'] === 'Diterima';

            $header = MutasiStok::create([
                'tanggal_mutasi' => $validated['tanggal_mutasi'],
                'id_unit_kerja_asal' => $indukId, // Selalu dari Induk
                'id_unit_kerja_tujuan' => (string) $validated['id_unit_kerja_tujuan'],
                'no_dokumen' => $validated['no_dokumen'],
                'catatan' => $validated['catatan'] ?? null,
                'status_penerimaan' => $validated['status_penerimaan'],
                'diterima_by' => $isDiterima ? $authId : null,
                'diterima_at' => $isDiterima ? Carbon::now() : null,
                'created_by' => $authId,
                'updated_by' => $authId,
            ]);

            foreach ($validated['items'] as $item) {
                MutasiStokDetail::create([
                    'id_mutasi_stok' => $header->id_mutasi_stok,
                    'id_biaya' => $item['id_biaya'],
                    'qty' => $item['qty'],
                    'keterangan' => $item['keterangan'] ?? null,
                ]);
            }
        });

        $unitTujuan = UnitKerja::find($validated['id_unit_kerja_tujuan']);
        $namaTujuan = $unitTujuan ? $unitTujuan->nama_unit_kerja : "Unit #{$validated['id_unit_kerja_tujuan']}";

        return redirect()->back()->with('success', "Data mutasi stok vaksin ke '{$namaTujuan}' (No. Dokumen: {$validated['no_dokumen']}) berhasil disimpan.");
    }

    /**
     * Perbarui data mutasi stok.
     */
    public function update(Request $request, MutasiStok $mutasiStok): RedirectResponse
    {
        $user = auth()->user();
        if ($mutasiStok->status_penerimaan === 'Diterima' && !$user->is_superadmin) {
            return redirect()->back()->withErrors([
                'error' => 'Data mutasi yang sudah diterima tidak dapat diubah kecuali oleh Administrator.',
            ]);
        }

        $indukUnit = $this->getIndukUnit();
        $indukId = $indukUnit ? (string) $indukUnit->id : '13';

        $validated = $request->validate([
            'tanggal_mutasi' => ['required', 'date'],
            'id_unit_kerja_tujuan' => ['required', 'max:50'],
            'no_dokumen' => ['required', 'string', 'max:100'],
            'status_penerimaan' => ['required', 'in:Diterima,Dikirim'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_biaya' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_mutasi.required' => 'Tanggal mutasi wajib diisi.',
            'id_unit_kerja_tujuan.required' => 'Unit kerja tujuan mutasi wajib dipilih.',
            'no_dokumen.required' => 'Nomor dokumen BAST mutasi wajib diisi.',
            'status_penerimaan.required' => 'Status penerimaan wajib dipilih.',
            'items.required' => 'Minimal harus mengisi 1 item vaksin.',
            'items.min' => 'Minimal harus mengisi 1 item vaksin.',
            'items.*.id_biaya.required' => 'Jenis vaksin wajib dipilih.',
            'items.*.qty.required' => 'Jumlah kuantitas wajib diisi.',
            'items.*.qty.min' => 'Jumlah kuantitas minimal 1 dosis.',
        ]);

        // Validasi Sisa Stok di Induk (mengecualikan mutasi ini agar kuantitas lama dapat disesuaikan)
        $stokIndukMap = $this->getStokVaksinInduk($mutasiStok->id_mutasi_stok)->keyBy('id_jenis_pelayanan');
        $requestedPerVaksin = [];
        foreach ($validated['items'] as $item) {
            $idBiaya = (int) $item['id_biaya'];
            $qty = (int) $item['qty'];
            $requestedPerVaksin[$idBiaya] = ($requestedPerVaksin[$idBiaya] ?? 0) + $qty;
        }

        foreach ($requestedPerVaksin as $idBiaya => $totalQty) {
            $vaksin = $stokIndukMap->get($idBiaya);
            $namaVaksin = $vaksin['nama_pelayanan'] ?? "Vaksin #{$idBiaya}";
            $sisaStok = (int) ($vaksin['sisa_stok'] ?? 0);

            if ($sisaStok <= 0) {
                return redirect()->back()->withErrors([
                    'items' => "Vaksin '{$namaVaksin}' tidak memiliki stok yang tersedia di Induk.",
                ])->withInput();
            }

            if ($totalQty > $sisaStok) {
                return redirect()->back()->withErrors([
                    'items' => "Jumlah mutasi vaksin '{$namaVaksin}' ({$totalQty} dosis) melebihi sisa stok yang tersedia di Induk ({$sisaStok} dosis).",
                ])->withInput();
            }
        }

        $authId = auth()->id();

        DB::transaction(function () use ($mutasiStok, $validated, $indukId, $authId) {
            $isDiterima = $validated['status_penerimaan'] === 'Diterima';
            $diterimaBy = $mutasiStok->diterima_by;
            $diterimaAt = $mutasiStok->diterima_at;

            if ($isDiterima && !$diterimaAt) {
                $diterimaBy = $authId;
                $diterimaAt = Carbon::now();
            } elseif (!$isDiterima) {
                $diterimaBy = null;
                $diterimaAt = null;
            }

            $mutasiStok->update([
                'tanggal_mutasi' => $validated['tanggal_mutasi'],
                'id_unit_kerja_asal' => $indukId,
                'id_unit_kerja_tujuan' => (string) $validated['id_unit_kerja_tujuan'],
                'no_dokumen' => $validated['no_dokumen'],
                'catatan' => $validated['catatan'] ?? null,
                'status_penerimaan' => $validated['status_penerimaan'],
                'diterima_by' => $diterimaBy,
                'diterima_at' => $diterimaAt,
                'updated_by' => $authId,
            ]);

            // Hapus detail lama dan ganti dengan detail baru
            $mutasiStok->details()->delete();

            foreach ($validated['items'] as $item) {
                MutasiStokDetail::create([
                    'id_mutasi_stok' => $mutasiStok->id_mutasi_stok,
                    'id_biaya' => $item['id_biaya'],
                    'qty' => $item['qty'],
                    'keterangan' => $item['keterangan'] ?? null,
                ]);
            }
        });

        return redirect()->back()->with('success', "Data mutasi stok vaksin No. Dokumen '{$validated['no_dokumen']}' berhasil diperbarui.");
    }

    /**
     * Konfirmasi penerimaan mutasi stok oleh unit kerja tujuan.
     */
    public function terima(MutasiStok $mutasiStok): RedirectResponse
    {
        $authId = auth()->id();

        $mutasiStok->update([
            'status_penerimaan' => 'Diterima',
            'diterima_by' => $authId,
            'diterima_at' => Carbon::now(),
            'updated_by' => $authId,
        ]);

        return redirect()->back()->with('success', "Mutasi stok vaksin No. Dokumen '{$mutasiStok->no_dokumen}' berhasil dikonfirmasi Diterima.");
    }

    /**
     * Hapus data mutasi stok.
     */
    public function destroy(MutasiStok $mutasiStok): RedirectResponse
    {
        $noDokumen = $mutasiStok->no_dokumen;
        $mutasiStok->delete();

        return redirect()->back()->with('success', "Data mutasi stok vaksin No. Dokumen '{$noDokumen}' berhasil dihapus.");
    }
}
