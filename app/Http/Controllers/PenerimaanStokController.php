<?php

namespace App\Http\Controllers;

use App\Models\JenisPelayanan;
use App\Models\PenerimaanStok;
use App\Models\PenerimaanStokDetail;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PenerimaanStokController extends Controller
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
     * Tampilkan halaman daftar penerimaan stok vaksin dari pusat.
     * Sesuai ketentuan: Penerimaan dari pusat HANYA masuk ke Induk (BKK Kelas I Bandung)
     * dan sumber HANYA dari Pusat (Kemenkes RI).
     */
    public function index(Request $request): Response
    {
        $indukUnit = $this->getIndukUnit();
        $indukId = $indukUnit ? (string) $indukUnit->id : '13';

        // Filter parameter
        $search = $request->input('search');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Query Utama Penerimaan Stok (hanya untuk unit induk)
        $query = PenerimaanStok::with([
            'details.jenisPelayanan',
            'unitKerja',
            'creator.dataPegawai',
            'updater.dataPegawai',
        ])
        ->where('id_unit_kerja', $indukId);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_dokumen', 'like', "%{$search}%")
                  ->orWhere('catatan', 'like', "%{$search}%")
                  ->orWhereHas('details.jenisPelayanan', function ($sub) use ($search) {
                      $sub->where('nama_pelayanan', 'like', "%{$search}%");
                  });
            });
        }

        if ($startDate) {
            $query->whereDate('tanggal_penerimaan', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('tanggal_penerimaan', '<=', $endDate);
        }

        $items = $query->orderBy('tanggal_penerimaan', 'desc')
            ->orderBy('id_penerimaan_stok', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Hitung Statistik / KPI Cards Induk
        $statsQuery = PenerimaanStok::where('id_unit_kerja', $indukId);

        $totalTransaksi = (clone $statsQuery)->count();
        $totalDosis = PenerimaanStokDetail::whereIn('id_penerimaan_stok', (clone $statsQuery)->pluck('id_penerimaan_stok'))
            ->sum('qty');

        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $bulanIniQuery = (clone $statsQuery)->whereBetween('tanggal_penerimaan', [$startOfMonth, $endOfMonth]);
        $transaksiBulanIni = (clone $bulanIniQuery)->count();
        $dosisBulanIni = PenerimaanStokDetail::whereIn('id_penerimaan_stok', (clone $bulanIniQuery)->pluck('id_penerimaan_stok'))
            ->sum('qty');

        // Master Data untuk Formulir Input
        $masterPelayanan = JenisPelayanan::where('kategori', 'Vaksinasi')
            ->orWhere('nama_pelayanan', 'like', '%vaksin%')
            ->orderBy('nama_pelayanan', 'asc')
            ->get(['id_jenis_pelayanan', 'nama_pelayanan', 'kategori', 'biaya_pelayanan']);

        if ($masterPelayanan->isEmpty()) {
            $masterPelayanan = JenisPelayanan::orderBy('nama_pelayanan', 'asc')->get();
        }

        return Inertia::render('PenerimaanStok/Index', [
            'items' => $items,
            'filters' => [
                'search' => $search ?? '',
                'start_date' => $startDate ?? '',
                'end_date' => $endDate ?? '',
            ],
            'statistics' => [
                'total_transaksi' => (int) $totalTransaksi,
                'total_dosis' => (int) $totalDosis,
                'transaksi_bulan_ini' => (int) $transaksiBulanIni,
                'dosis_bulan_ini' => (int) $dosisBulanIni,
            ],
            'masterPelayanan' => $masterPelayanan,
            'indukUnit' => $indukUnit,
        ]);
    }

    /**
     * Simpan data penerimaan stok vaksin baru.
     * Penerimaan stok dari pusat HANYA masuk ke Induk (BKK Kelas I Bandung) dan bersumber dari Pusat.
     */
    public function store(Request $request): RedirectResponse
    {
        $indukUnit = $this->getIndukUnit();
        $indukId = $indukUnit ? (string) $indukUnit->id : '13';

        $validated = $request->validate([
            'tanggal_penerimaan' => ['required', 'date'],
            'no_dokumen' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_biaya' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_penerimaan.required' => 'Tanggal penerimaan wajib diisi.',
            'no_dokumen.required' => 'Nomor dokumen / surat pengantar dari pusat wajib diisi.',
            'items.required' => 'Minimal harus mengisi 1 item vaksin.',
            'items.min' => 'Minimal harus mengisi 1 item vaksin.',
            'items.*.id_biaya.required' => 'Jenis vaksin wajib dipilih.',
            'items.*.qty.required' => 'Jumlah kuantitas wajib diisi.',
            'items.*.qty.min' => 'Jumlah kuantitas minimal 1.',
        ]);

        $authId = auth()->id();

        DB::transaction(function () use ($validated, $indukId, $authId) {
            $header = PenerimaanStok::create([
                'tanggal_penerimaan' => $validated['tanggal_penerimaan'],
                'id_unit_kerja' => $indukId, // Selalu Induk
                'no_dokumen' => $validated['no_dokumen'],
                'sumber_penerimaan' => 'Pusat (Kemenkes RI)', // Selalu Pusat
                'catatan' => $validated['catatan'] ?? null,
                'created_by' => $authId,
                'updated_by' => $authId,
            ]);

            foreach ($validated['items'] as $item) {
                PenerimaanStokDetail::create([
                    'id_penerimaan_stok' => $header->id_penerimaan_stok,
                    'id_biaya' => $item['id_biaya'],
                    'qty' => $item['qty'],
                    'keterangan' => $item['keterangan'] ?? null,
                ]);
            }
        });

        return redirect()->back()->with('success', "Data penerimaan stok vaksin dari Pusat No. Dokumen '{$validated['no_dokumen']}' berhasil dicatat di Induk.");
    }

    /**
     * Perbarui data penerimaan stok vaksin.
     */
    public function update(Request $request, PenerimaanStok $penerimaanStok): RedirectResponse
    {
        $indukUnit = $this->getIndukUnit();
        $indukId = $indukUnit ? (string) $indukUnit->id : '13';

        $validated = $request->validate([
            'tanggal_penerimaan' => ['required', 'date'],
            'no_dokumen' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_biaya' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_penerimaan.required' => 'Tanggal penerimaan wajib diisi.',
            'no_dokumen.required' => 'Nomor dokumen / surat pengantar dari pusat wajib diisi.',
            'items.required' => 'Minimal harus mengisi 1 item vaksin.',
            'items.min' => 'Minimal harus mengisi 1 item vaksin.',
            'items.*.id_biaya.required' => 'Jenis vaksin wajib dipilih.',
            'items.*.qty.required' => 'Jumlah kuantitas wajib diisi.',
            'items.*.qty.min' => 'Jumlah kuantitas minimal 1.',
        ]);

        $authId = auth()->id();

        DB::transaction(function () use ($penerimaanStok, $validated, $indukId, $authId) {
            $penerimaanStok->update([
                'tanggal_penerimaan' => $validated['tanggal_penerimaan'],
                'id_unit_kerja' => $indukId,
                'no_dokumen' => $validated['no_dokumen'],
                'sumber_penerimaan' => 'Pusat (Kemenkes RI)',
                'catatan' => $validated['catatan'] ?? null,
                'updated_by' => $authId,
            ]);

            // Hapus detail lama dan ganti dengan detail baru
            $penerimaanStok->details()->delete();

            foreach ($validated['items'] as $item) {
                PenerimaanStokDetail::create([
                    'id_penerimaan_stok' => $penerimaanStok->id_penerimaan_stok,
                    'id_biaya' => $item['id_biaya'],
                    'qty' => $item['qty'],
                    'keterangan' => $item['keterangan'] ?? null,
                ]);
            }
        });

        return redirect()->back()->with('success', "Data penerimaan stok vaksin No. Dokumen '{$validated['no_dokumen']}' berhasil diperbarui.");
    }

    /**
     * Hapus data penerimaan stok vaksin.
     */
    public function destroy(PenerimaanStok $penerimaanStok): RedirectResponse
    {
        $noDokumen = $penerimaanStok->no_dokumen;
        $penerimaanStok->delete();

        return redirect()->back()->with('success', "Data penerimaan stok vaksin No. Dokumen '{$noDokumen}' berhasil dihapus.");
    }
}
