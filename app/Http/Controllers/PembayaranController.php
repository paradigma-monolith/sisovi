<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Models\Billing;
use App\Models\Panggilan;
use App\Models\Pendaftaran;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PembayaranController extends Controller
{
    /**
     * Tampilkan halaman kasir pembayaran dengan data yang kode billingnya sudah ada.
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;
        $namaPetugas = $pegawai?->nama_lengkap ?? $user->nama ?? $user->name ?? 'Kasir';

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

        // Ambil data pendaftaran yang SUDAH memiliki kode billing
        $pendaftaranList = Pendaftaran::with([
            'penggunaJasa',
            'unitKerja',
            'pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'pemeriksaanKesehatan',
            'billing.petugasBilling',
            'billing.petugasKasir',
            'antrian',
        ])
        ->whereHas('billing', function ($q) {
            $q->whereNotNull('kode_billing')->where('kode_billing', '!=', '');
        })
        ->whereDate('tanggal_pendaftaran', $tanggal)
        ->when($selectedUnitKerjaId, function ($query, $ukId) {
            $query->where('id_unit_kerja', $ukId);
        })
        ->orderBy('id_pendaftaran', 'desc')
        ->get();

        // Statistik Kasir & Pembayaran
        $totalTagihan = $pendaftaranList->count();
        $sudahDibayar = $pendaftaranList->filter(fn($p) => $p->billing?->status_pembayaran === 'sudah_dibayar')->count();
        $belumDibayar = $pendaftaranList->filter(fn($p) => $p->billing?->status_pembayaran === 'belum_dibayar')->count();
        $totalNominalTagihan = $pendaftaranList->sum(fn($p) => (float) ($p->billing?->total_biaya ?? 0));
        $totalNominalDiterima = $pendaftaranList
            ->filter(fn($p) => $p->billing?->status_pembayaran === 'sudah_dibayar')
            ->sum(fn($p) => (float) ($p->billing?->total_biaya ?? 0));

        return Inertia::render('Pembayaran/Index', [
            'tanggal' => $tanggal,
            'selectedUnitKerja' => $selectedUnitKerja,
            'isUnitKerjaLocked' => (bool) $officerUnitKerjaId,
            'allUnitKerja' => $allUnitKerja,
            'pendaftaranList' => $pendaftaranList,
            'namaPetugasLogin' => $namaPetugas,
            'stats' => [
                'total_tagihan' => $totalTagihan,
                'sudah_dibayar' => $sudahDibayar,
                'belum_dibayar' => $belumDibayar,
                'total_nominal_tagihan' => $totalNominalTagihan,
                'total_nominal_diterima' => $totalNominalDiterima,
            ],
        ]);
    }

    /**
     * Panggil Antrian ke Loket Kasir / Pembayaran
     */
    public function panggil(Request $request, Antrian $antrian)
    {
        $namaPenggunaJasa = $antrian->pendaftaran?->penggunaJasa?->nama ?? 'Pengguna Jasa';
        $tanggal = Carbon::parse($antrian->tanggal_pelayanan)->toDateString();

        Panggilan::updateOrCreate(
            [
                'id_pendaftaran' => $antrian->id_pendaftaran,
                'tanggal' => $tanggal,
                'loket' => 'pembayaran',
            ],
            [
                'nomor_antrian' => $antrian->no_antrian,
                'nama_pengguna_jasa' => $namaPenggunaJasa,
                'status' => 1,
            ]
        );

        $antrian->update([
            'status' => 'dipanggil',
            'loket' => 'Pembayaran',
        ]);

        return redirect()->back()->with('success', "Nomor antrian {$antrian->no_antrian} berhasil dipanggil ke Loket Pembayaran.");
    }

    /**
     * Tandai Antrian Sedang Dilayani oleh Kasir
     */
    public function layani(Request $request, Antrian $antrian)
    {
        $user = auth()->user();
        $namaPetugas = $user->dataPegawai?->nama_lengkap ?? $user->nama ?? $user->name ?? 'Kasir';
        $namaPenggunaJasa = $antrian->pendaftaran?->penggunaJasa?->nama ?? 'Pengguna Jasa';

        $antrian->update([
            'status' => 'sedang_dilayani',
            'dilayani_oleh' => $namaPetugas,
            'loket' => 'Pembayaran',
            'id_petugas' => $user->dataPegawai?->id ?? $antrian->id_petugas,
        ]);

        return redirect()->back()->with('success', "Pengguna jasa {$namaPenggunaJasa} ({$antrian->no_antrian}) kini dilayani oleh {$namaPetugas}.");
    }

    /**
     * Proses transaksi pembayaran dan cetak struk otomatis.
     */
    public function bayar(Request $request, Billing $billing)
    {
        $totalBiaya = (float) $billing->total_biaya;

        $validated = $request->validate([
            'metode_pembayaran' => ['required', 'string', 'in:tunai,qris,debit,transfer'],
            'nominal_bayar' => ['required', 'numeric', "min:{$totalBiaya}"],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'metode_pembayaran.required' => 'Pilih metode pembayaran (Tunai / QRIS / Debit / Transfer).',
            'nominal_bayar.required' => 'Nominal uang yang diserahkan/dibayarkan wajib diisi.',
            'nominal_bayar.min' => 'Nominal bayar tidak boleh kurang dari total tagihan (Rp ' . number_format($totalBiaya, 0, ',', '.') . ').',
        ]);

        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $idKasir = $pegawai?->id ?? $user->id;
        $namaKasir = $pegawai?->nama_lengkap ?? $user->nama ?? $user->name ?? 'Kasir';

        $nominalBayar = (float) $validated['nominal_bayar'];
        $kembalian = max(0, $nominalBayar - $totalBiaya);

        DB::transaction(function () use ($billing, $validated, $idKasir, $nominalBayar, $kembalian, $namaKasir) {
            $billing->update([
                'status_pembayaran' => 'sudah_dibayar',
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'nominal_bayar' => $nominalBayar,
                'kembalian' => $kembalian,
                'id_petugas_kasir' => $idKasir,
                'tanggal_bayar' => Carbon::now(),
                'catatan' => $validated['catatan'] ?? $billing->catatan,
            ]);

            // Update status antrian menjadi selesai di loket pembayaran dan diarahkan ke Pengambilan ICV
            if ($billing->pendaftaran && $billing->pendaftaran->antrian) {
                $billing->pendaftaran->antrian->update([
                    'status' => 'selesai',
                    'loket' => 'Pengambilan ICV',
                    'dilayani_oleh' => $namaKasir,
                ]);
            }
        });

        $namaPasien = $billing->pendaftaran?->penggunaJasa?->nama ?? 'Pengguna Jasa';

        return redirect()->back()->with([
            'success' => "Pembayaran untuk {$namaPasien} ({$billing->kode_billing}) sebesar Rp " . number_format($totalBiaya, 0, ',', '.') . " berhasil disimpan.",
            'auto_print_billing_id' => $billing->id_billing,
        ]);
    }

    /**
     * Batalkan status pembayaran (kembali ke belum dibayar).
     */
    public function batalBayar(Request $request, Billing $billing)
    {
        $kode = $billing->kode_billing;

        DB::transaction(function () use ($billing) {
            $billing->update([
                'status_pembayaran' => 'belum_dibayar',
                'tanggal_bayar' => null,
                'id_petugas_kasir' => null,
                'nominal_bayar' => null,
                'kembalian' => null,
            ]);

            if ($billing->pendaftaran && $billing->pendaftaran->antrian) {
                $billing->pendaftaran->antrian->update([
                    'status' => 'menunggu',
                    'loket' => 'Pembayaran',
                ]);
            }
        });

        return redirect()->back()->with('success', "Pembayaran untuk kode billing {$kode} berhasil dibatalkan (status kembali Belum Dibayar).");
    }
}

