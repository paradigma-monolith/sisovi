<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\JenisPelayanan;
use App\Models\JenisPelayananUnitKerja;
use App\Models\Pendaftaran;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    /**
     * Tampilkan halaman pembuatan kode billing untuk pengguna jasa yang disetujui kesehatannya.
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

        // Ambil data Pendaftaran yang SUDAH pemeriksaan kesehatan dan hasilnya DISETUJUI
        $pendaftaranList = Pendaftaran::with([
            'penggunaJasa',
            'unitKerja',
            'pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'pemeriksaanKesehatan',
            'billing.petugasBilling',
            'antrian',
        ])
        ->whereHas('pemeriksaanKesehatan', function ($q) {
            $q->where('hasil_pemeriksaan', 'disetujui');
        })
        ->whereDate('tanggal_pendaftaran', $tanggal)
        ->when($selectedUnitKerjaId, function ($query, $ukId) {
            $query->where('id_unit_kerja', $ukId);
        })
        ->orderByRaw("
            CASE 
                WHEN NOT EXISTS (SELECT 1 FROM billing WHERE billing.id_pendaftaran = pendaftaran.id_pendaftaran AND billing.kode_billing IS NOT NULL AND TRIM(billing.kode_billing) != '') 
                    THEN 0 
                ELSE 1 
            END ASC
        ")
        ->orderByRaw("(SELECT LENGTH(no_antrian) FROM antrian WHERE antrian.id_pendaftaran = pendaftaran.id_pendaftaran LIMIT 1) ASC")
        ->orderByRaw("(SELECT no_antrian FROM antrian WHERE antrian.id_pendaftaran = pendaftaran.id_pendaftaran LIMIT 1) ASC")
        ->orderBy('id_pendaftaran', 'asc')
        ->get();

        // Ambil jenis pelayanan unit kerja yang tersedia (is_tersedia = 1)
        $pelayananUnitKerja = JenisPelayananUnitKerja::with(['jenisPelayanan'])
            ->where('is_tersedia', true)
            ->get();

        // Ambil master jenis pelayanan yang tersedia pada unit kerja aktif untuk daftar checklist billing
        $availableJpIds = $pelayananUnitKerja
            ->when($selectedUnitKerjaId, function ($collection) use ($selectedUnitKerjaId) {
                return $collection->where('id_unit_kerja', $selectedUnitKerjaId);
            })
            ->pluck('id_jenis_pelayanan')
            ->unique()
            ->values();

        $jenisPelayananList = JenisPelayanan::whereIn('id_jenis_pelayanan', $availableJpIds)
            ->orderBy('kategori', 'asc')
            ->orderBy('id_jenis_pelayanan', 'asc')
            ->get();

        // Seluruh master pelayanan untuk lookup dan kalkulasi total
        $allJenisPelayananList = JenisPelayanan::orderBy('kategori', 'asc')
            ->orderBy('id_jenis_pelayanan', 'asc')
            ->get();

        // Statistik
        $totalPasienDisetujui = $pendaftaranList->count();
        $totalSudahBilling = $pendaftaranList->filter(fn($p) => $p->billing !== null)->count();
        $totalBelumBilling = $pendaftaranList->filter(fn($p) => $p->billing === null)->count();
        $totalNominalBilling = $pendaftaranList->sum(fn($p) => (float) ($p->billing?->total_biaya ?? 0));

        return Inertia::render('Billing/Index', [
            'tanggal' => $tanggal,
            'selectedUnitKerja' => $selectedUnitKerja,
            'isUnitKerjaLocked' => (bool) $officerUnitKerjaId,
            'allUnitKerja' => $allUnitKerja,
            'pendaftaranList' => $pendaftaranList,
            'jenisPelayananList' => $jenisPelayananList,
            'allJenisPelayananList' => $allJenisPelayananList,
            'pelayananUnitKerja' => $pelayananUnitKerja,
            'stats' => [
                'total_disetujui' => $totalPasienDisetujui,
                'sudah_billing' => $totalSudahBilling,
                'belum_billing' => $totalBelumBilling,
                'total_nominal' => $totalNominalBilling,
            ],
        ]);
    }

    /**
     * Simpan / Perbarui data pembuatan kode billing.
     */
    public function store(Request $request, Pendaftaran $pendaftaran)
    {
        if ($pendaftaran->billing && $pendaftaran->billing->status_pembayaran === 'sudah_dibayar') {
            return redirect()->back()->with('error', 'Tagihan ini sudah dibayar (Lunas). Pembayaran harus dibatalkan terlebih dahulu di kasir sebelum kode billing dapat diubah.');
        }

        $billingId = $pendaftaran->billing?->id_billing;

        $validated = $request->validate([
            'kode_billing' => [
                'required',
                'string',
                'max:100',
                'unique:billing,kode_billing,' . ($billingId ?? 'NULL') . ',id_billing',
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_jenis_pelayanan' => ['required', 'integer'],
            'items.*.nama_pelayanan' => ['required', 'string'],
            'items.*.biaya' => ['required', 'numeric', 'min:0'],
            'total_biaya' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'kode_billing.required' => 'Kode billing wajib diisi.',
            'kode_billing.unique' => 'Kode billing ini sudah pernah digunakan. Harap masukkan kode billing yang berbeda.',
            'items.required' => 'Pilih minimal satu jenis pelayanan untuk ditagihkan.',
            'items.min' => 'Pilih minimal satu jenis pelayanan untuk ditagihkan.',
            'total_biaya.required' => 'Total pembayaran wajib terhitung.',
        ]);

        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $idPetugas = $pegawai?->id ?? $user->id;

        DB::transaction(function () use ($pendaftaran, $validated, $idPetugas) {
            Billing::updateOrCreate(
                ['id_pendaftaran' => $pendaftaran->id_pendaftaran],
                [
                    'kode_billing' => $validated['kode_billing'],
                    'total_biaya' => $validated['total_biaya'],
                    'items' => $validated['items'],
                    'status_pembayaran' => $pendaftaran->billing?->status_pembayaran ?? 'belum_dibayar',
                    'id_petugas_billing' => $idPetugas,
                    'tanggal_tagihan' => Carbon::now(),
                    'catatan' => $validated['catatan'] ?? null,
                ]
            );

            // Update loket antrian ke 'Pembayaran' jika masih di 'pemeriksaan kesehatan'
            if ($pendaftaran->antrian && in_array(strtolower($pendaftaran->antrian->loket ?? ''), ['pemeriksaan kesehatan', ''])) {
                $pendaftaran->antrian->update([
                    'loket' => 'Pembayaran',
                ]);
            }
        });

        $nama = $pendaftaran->penggunaJasa?->nama ?? 'Pengguna Jasa';

        return redirect()->back()->with('success', "Kode billing {$validated['kode_billing']} berhasil disimpan untuk {$nama} dengan total biaya " . 'Rp ' . number_format($validated['total_biaya'], 0, ',', '.') . '.');
    }

    /**
     * Hapus kode billing jika terjadi kesalahan input.
     */
    public function destroy(Billing $billing)
    {
        if ($billing->status_pembayaran === 'sudah_dibayar') {
            return redirect()->back()->with('error', 'Kode billing yang sudah dibayar tidak dapat dihapus. Batalkan pembayaran terlebih dahulu di kasir.');
        }

        $kode = $billing->kode_billing;
        $billing->delete();

        return redirect()->back()->with('success', "Kode billing {$kode} berhasil dihapus.");
    }
}

