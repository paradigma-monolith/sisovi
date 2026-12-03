<?php

namespace App\Http\Controllers;

use App\Models\JenisPelayanan;
use App\Models\Pendaftaran;
use App\Models\RekonsiliasiPengeluaran;
use App\Models\RekonsiliasiPengeluaranDetail;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RekonsiliasiPengeluaranController extends Controller
{
    /**
     * Tampilkan halaman rekonsiliasi pengeluaran per hari & unit kerja.
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;

        // Tanggal filter (default hari ini)
        $tanggal = $request->input('tanggal');
        if (!$tanggal || !strtotime($tanggal)) {
            $tanggal = Carbon::today()->toDateString();
        }

        // Tentukan Unit Kerja: Wajib unit kerja petugas yang login jika ada
        $allUnitKerja = [];
        if ($officerUnitKerjaId) {
            $selectedUnitKerjaId = $officerUnitKerjaId;
            $selectedUnitKerja = $pegawai?->unitKerja ?? UnitKerja::find($officerUnitKerjaId);
        } else {
            $allUnitKerja = UnitKerja::where('is_aktif', 1)->orderBy('nama_unit_kerja', 'asc')->get();
            $selectedUnitKerjaId = $request->input('unit_kerja_id', $allUnitKerja->first()?->id);
            $selectedUnitKerja = $selectedUnitKerjaId ? UnitKerja::find($selectedUnitKerjaId) : null;
        }

        // Ambil data rekonsiliasi tersimpan untuk tanggal & unit kerja terpilih
        $rekonsiliasi = null;
        if ($selectedUnitKerjaId) {
            $rekonsiliasi = RekonsiliasiPengeluaran::with([
                'details',
                'creator.dataPegawai',
                'updater.dataPegawai',
                'unitKerja',
            ])
            ->where('tanggal_rekonsiliasi', $tanggal)
            ->where('id_unit_kerja', $selectedUnitKerjaId)
            ->first();
        }

        // Hitung pengeluaran langsung dari sistem SISOVI pada tanggal & unit kerja tersebut
        $masterPelayanan = JenisPelayanan::orderBy('kategori', 'asc')
            ->orderBy('id_jenis_pelayanan', 'asc')
            ->get();

        $sisoviCounts = $this->calculateSisoviPengeluaran($tanggal, $selectedUnitKerjaId, $masterPelayanan);

        // Bentuk baris data rekonsiliasi (gabungan data master + sistem SISOVI + rekonsiliasi tersimpan)
        $existingDetailsMap = $rekonsiliasi ? $rekonsiliasi->details->keyBy('id_biaya') : collect();

        $items = $masterPelayanan->map(function ($jp) use ($sisoviCounts, $existingDetailsMap, $rekonsiliasi) {
            $existing = $existingDetailsMap->get($jp->id_jenis_pelayanan);
            $sisoviJml = $sisoviCounts[$jp->id_jenis_pelayanan] ?? 0;

            if ($existing) {
                // Jika sudah ada rekonsiliasi tersimpan
                // Jika masih bisa diedit (hari ini), gunakan sisovi_jumlah realtime sistem agar tetap sinkron
                $sisoviAktif = ($rekonsiliasi && $rekonsiliasi->is_editable) ? $sisoviJml : $existing->sisovi_jumlah;
                $realisasiJml = $existing->realisasi_jumlah;
                $selisih = $realisasiJml - $sisoviAktif;

                return [
                    'id_biaya' => $jp->id_jenis_pelayanan,
                    'nama_layanan' => $jp->nama_pelayanan,
                    'kategori' => $jp->kategori,
                    'biaya_pelayanan' => (float) $jp->biaya_pelayanan,
                    'sisovi_jumlah' => $sisoviAktif,
                    'realisasi_jumlah' => $realisasiJml,
                    'selisih' => $selisih,
                    'is_saved' => true,
                ];
            } else {
                // Belum disimpan untuk tanggal ini: default realisasi disamakan dengan sisovi untuk memudahkan
                return [
                    'id_biaya' => $jp->id_jenis_pelayanan,
                    'nama_layanan' => $jp->nama_pelayanan,
                    'kategori' => $jp->kategori,
                    'biaya_pelayanan' => (float) $jp->biaya_pelayanan,
                    'sisovi_jumlah' => $sisoviJml,
                    'realisasi_jumlah' => $sisoviJml,
                    'selisih' => 0,
                    'is_saved' => false,
                ];
            }
        });

        // Riwayat rekonsiliasi unit kerja ini (15 data terakhir)
        $historyList = [];
        if ($selectedUnitKerjaId) {
            $historyList = RekonsiliasiPengeluaran::with(['details', 'creator.dataPegawai'])
                ->where('id_unit_kerja', $selectedUnitKerjaId)
                ->orderBy('tanggal_rekonsiliasi', 'desc')
                ->take(15)
                ->get()
                ->map(function ($r) {
                    $totalSisovi = $r->details->sum('sisovi_jumlah');
                    $totalRealisasi = $r->details->sum('realisasi_jumlah');
                    $totalSelisih = $totalRealisasi - $totalSisovi;

                    return [
                        'id_rekonsiliasi' => $r->id_rekonsiliasi,
                        'tanggal_rekonsiliasi' => $r->tanggal_rekonsiliasi->toDateString(),
                        'catatan' => $r->catatan,
                        'is_editable' => $r->is_editable,
                        'total_sisovi' => $totalSisovi,
                        'total_realisasi' => $totalRealisasi,
                        'total_selisih' => $totalSelisih,
                        'created_by_name' => $r->creator?->name ?? 'Petugas',
                        'created_at' => $r->created_at?->format('d/m/Y H:i'),
                    ];
                });
        }

        // Aturan edit: hanya bisa edit jika tanggal rekonsiliasi adalah hari ini
        $isToday = Carbon::parse($tanggal)->isToday();
        $canEdit = $isToday;

        return Inertia::render('Rekonsiliasi/Index', [
            'tanggal' => $tanggal,
            'isToday' => $isToday,
            'canEdit' => $canEdit,
            'selectedUnitKerja' => $selectedUnitKerja,
            'isUnitKerjaLocked' => (bool) $officerUnitKerjaId,
            'allUnitKerja' => $allUnitKerja,
            'rekonsiliasi' => $rekonsiliasi,
            'items' => $items,
            'historyList' => $historyList,
            'stats' => [
                'total_layanan' => $items->count(),
                'total_sisovi' => $items->sum('sisovi_jumlah'),
                'total_realisasi' => $items->sum('realisasi_jumlah'),
                'total_selisih' => $items->sum('selisih'),
            ],
        ]);
    }

    /**
     * Simpan / Perbarui data rekonsiliasi pengeluaran.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_rekonsiliasi' => ['required', 'date'],
            'id_unit_kerja' => ['required'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_biaya' => ['required', 'integer'],
            'items.*.nama_layanan' => ['required', 'string'],
            'items.*.sisovi_jumlah' => ['required', 'integer', 'min:0'],
            'items.*.realisasi_jumlah' => ['required', 'integer', 'min:0'],
        ], [
            'tanggal_rekonsiliasi.required' => 'Tanggal rekonsiliasi wajib diisi.',
            'id_unit_kerja.required' => 'Unit kerja wajib ditentukan.',
            'items.required' => 'Daftar pengeluaran layanan tidak boleh kosong.',
            'items.*.realisasi_jumlah.min' => 'Jumlah realisasi pengeluaran minimal 0.',
        ]);

        $tanggal = Carbon::parse($validated['tanggal_rekonsiliasi'])->toDateString();

        // Aturan: setelah input rekonsiliasi hari ini maka bisa edit sebelum besok (hanya hari ini)
        if (!Carbon::parse($tanggal)->isToday()) {
            return redirect()->back()->with('error', 'Rekonsiliasi untuk tanggal lampau sudah terkunci dan tidak dapat diubah (hanya dapat diedit sebelum besok).');
        }

        $userId = auth()->id();

        DB::transaction(function () use ($validated, $tanggal, $userId) {
            $rekonsiliasi = RekonsiliasiPengeluaran::updateOrCreate(
                [
                    'tanggal_rekonsiliasi' => $tanggal,
                    'id_unit_kerja' => (string) $validated['id_unit_kerja'],
                ],
                [
                    'catatan' => $validated['catatan'] ?? null,
                    'updated_by' => $userId,
                ]
            );

            if (!$rekonsiliasi->created_by) {
                $rekonsiliasi->update(['created_by' => $userId]);
            }

            // Simpan / update setiap baris detail
            foreach ($validated['items'] as $item) {
                $sisovi = (int) $item['sisovi_jumlah'];
                $realisasi = (int) $item['realisasi_jumlah'];
                $selisih = $realisasi - $sisovi;

                RekonsiliasiPengeluaranDetail::updateOrCreate(
                    [
                        'id_rekonsiliasi' => $rekonsiliasi->id_rekonsiliasi,
                        'id_biaya' => $item['id_biaya'],
                    ],
                    [
                        'nama_layanan_snapshot' => $item['nama_layanan'],
                        'sisovi_jumlah' => $sisovi,
                        'realisasi_jumlah' => $realisasi,
                        'selisih' => $selisih,
                    ]
                );
            }
        });

        return redirect()->back()->with('success', 'Data rekonsiliasi pengeluaran tanggal ' . Carbon::parse($tanggal)->translatedFormat('d F Y') . ' berhasil disimpan.');
    }

    /**
     * Hitung pengeluaran layanan dari sistem SISOVI langsung berdasarkan tanggal & unit kerja.
     */
    protected function calculateSisoviPengeluaran(string $tanggal, ?int $unitKerjaId, $masterPelayanan): array
    {
        $counts = [];
        foreach ($masterPelayanan as $jp) {
            $counts[$jp->id_jenis_pelayanan] = 0;
        }

        if (!$unitKerjaId) {
            return $counts;
        }

        // Ambil seluruh pendaftaran pada tanggal & unit kerja tersebut beserta relasi pelayanan dan billing
        $pendaftarans = Pendaftaran::whereDate('tanggal_pendaftaran', $tanggal)
            ->where('id_unit_kerja', $unitKerjaId)
            ->with([
                'pelayanan.jenisPelayananUnitKerja',
                'billing',
                'pemeriksaanKesehatan',
            ])
            ->get();

        foreach ($pendaftarans as $p) {
            // 1. Jika pendaftaran sudah memiliki billing dengan rincian items:
            if ($p->billing && is_array($p->billing->items) && count($p->billing->items) > 0) {
                foreach ($p->billing->items as $item) {
                    $jpId = $item['id_jenis_pelayanan'] ?? null;
                    if ($jpId && isset($counts[$jpId])) {
                        $counts[$jpId]++;
                    }
                }
            } else {
                // 2. Jika belum dibuatkan billing:
                // A. Layanan Vaksinasi yang dipilih pendaftar
                foreach ($p->pelayanan as $pel) {
                    $jpId = $pel->jenisPelayananUnitKerja?->id_jenis_pelayanan;
                    if ($jpId && isset($counts[$jpId])) {
                        $counts[$jpId]++;
                    }
                }

                // B. Pemeriksaan Kesehatan & E-ICV jika pengguna jasa sudah diperiksa/disetujui
                if ($p->pemeriksaanKesehatan && in_array(strtolower($p->pemeriksaanKesehatan->hasil_pemeriksaan ?? ''), ['disetujui', 'selesai'])) {
                    $pemkes = $masterPelayanan->first(fn($m) => str_contains(strtolower($m->nama_pelayanan), 'pemeriksaan kesehatan'));
                    if ($pemkes && isset($counts[$pemkes->id_jenis_pelayanan])) {
                        $counts[$pemkes->id_jenis_pelayanan]++;
                    }
                    $eicv = $masterPelayanan->first(fn($m) => str_contains(strtolower($m->nama_pelayanan), 'e-icv') || str_contains(strtolower($m->nama_pelayanan), 'icv'));
                    if ($eicv && isset($counts[$eicv->id_jenis_pelayanan])) {
                        $counts[$eicv->id_jenis_pelayanan]++;
                    }
                }
            }
        }

        return $counts;
    }
}

