<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Models\Panggilan;
use App\Models\Pendaftaran;
use App\Models\PengambilanIcv;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class InputIcvController extends Controller
{
    /**
     * Tampilkan halaman input & pengambilan ICV bagi pengguna jasa yang pembayarannya sudah lunas.
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;
        $namaPetugas = $pegawai?->nama_lengkap ?? $user->nama ?? $user->name ?? 'Petugas';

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

        // Ambil data pendaftaran yang SUDAH melakukan pembayaran dan berstatus LUNAS (sudah_dibayar)
        $pendaftaranList = Pendaftaran::with([
            'penggunaJasa',
            'unitKerja',
            'pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'pemeriksaanKesehatan',
            'billing.petugasBilling',
            'billing.petugasKasir',
            'antrian',
            'pengambilanIcv.petugas',
        ])
        ->whereHas('billing', function ($q) {
            $q->where('status_pembayaran', 'sudah_dibayar');
        })
        ->where(function ($query) use ($tanggal) {
            $query->whereDate('tanggal_pendaftaran', $tanggal)
                ->orWhereHas('billing', function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_bayar', $tanggal);
                });
        })
        ->when($selectedUnitKerjaId, function ($query, $ukId) {
            $query->where('id_unit_kerja', $ukId);
        })
        ->orderByRaw("
            CASE
                WHEN NOT EXISTS (
                    SELECT 1 FROM pengambilan_icv
                    WHERE pengambilan_icv.id_pendaftaran = pendaftaran.id_pendaftaran
                    AND pengambilan_icv.nomor_sertifikat_icv IS NOT NULL
                    AND TRIM(pengambilan_icv.nomor_sertifikat_icv) != ''
                ) THEN 0
                ELSE 1
            END ASC
        ")
        ->orderByRaw("(SELECT LENGTH(no_antrian) FROM antrian WHERE antrian.id_pendaftaran = pendaftaran.id_pendaftaran LIMIT 1) ASC")
        ->orderByRaw("(SELECT no_antrian FROM antrian WHERE antrian.id_pendaftaran = pendaftaran.id_pendaftaran LIMIT 1) ASC")
        ->orderBy('id_pendaftaran', 'asc')
        ->get();

        // Statistik Pengambilan / Input ICV
        $totalLunas = $pendaftaranList->count();
        $sudahInputIcv = $pendaftaranList->filter(fn($p) => !empty($p->pengambilanIcv?->nomor_sertifikat_icv))->count();
        $belumInputIcv = $totalLunas - $sudahInputIcv;
        $sudahDiambil = $pendaftaranList->filter(fn($p) => $p->pengambilanIcv?->status_ambil === 'sudah_diambil')->count();

        return Inertia::render('InputIcv/Index', [
            'tanggal' => $tanggal,
            'selectedUnitKerja' => $selectedUnitKerja,
            'isUnitKerjaLocked' => (bool) $officerUnitKerjaId,
            'allUnitKerja' => $allUnitKerja,
            'pendaftaranList' => $pendaftaranList,
            'namaPetugasLogin' => $namaPetugas,
            'stats' => [
                'total_lunas' => $totalLunas,
                'belum_icv' => $belumInputIcv,
                'sudah_icv' => $sudahInputIcv,
                'sudah_diambil' => $sudahDiambil,
            ],
        ]);
    }

    /**
     * Panggil Antrian ke Loket Pengambilan ICV.
     */
    public function panggil(Request $request, Antrian $antrian): RedirectResponse
    {
        $namaPenggunaJasa = $antrian->pendaftaran?->penggunaJasa?->nama ?? 'Pengguna Jasa';
        $tanggal = Carbon::parse($antrian->tanggal_pelayanan)->toDateString();

        Panggilan::updateOrCreate(
            [
                'id_pendaftaran' => $antrian->id_pendaftaran,
                'tanggal' => $tanggal,
                'loket' => 'pengambilan icv',
            ],
            [
                'nomor_antrian' => $antrian->no_antrian,
                'nama_pengguna_jasa' => $namaPenggunaJasa,
                'status' => 1,
            ]
        );

        $antrian->update([
            'loket' => 'Pengambilan ICV',
        ]);

        return redirect()->back()->with('success', "Nomor antrian {$antrian->no_antrian} ({$namaPenggunaJasa}) berhasil dipanggil ke Loket Pengambilan ICV.");
    }

    /**
     * Simpan / Perbarui data input nomor sertifikat ICV pengguna jasa yang sudah lunas.
     */
    public function store(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        if (!$pendaftaran->billing || $pendaftaran->billing->status_pembayaran !== 'sudah_dibayar') {
            return redirect()->back()->with('error', 'Pengguna jasa ini belum melunasi pembayaran kode billing. Input ICV hanya dapat dilakukan setelah pembayaran berstatus Lunas.');
        }

        $validated = $request->validate([
            'jenis_icv' => ['required', 'string', 'in:E-ICV,Buku ICV,Buku ICV & E-ICV'],
            'nomor_sertifikat_icv' => ['required', 'string', 'max:100'],
            'nomor_buku_icv' => ['nullable', 'string', 'max:100'],
            'status_ambil' => ['required', 'in:belum_diambil,sudah_diambil'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'jenis_icv.required' => 'Jenis sertifikat ICV wajib dipilih.',
            'jenis_icv.in' => 'Jenis sertifikat ICV tidak valid.',
            'nomor_sertifikat_icv.required' => 'Nomor sertifikat / buku ICV wajib diisi.',
            'nomor_sertifikat_icv.max' => 'Nomor sertifikat ICV maksimal 100 karakter.',
            'status_ambil.required' => 'Status pengambilan ICV wajib dipilih.',
        ]);

        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $idPetugas = $pegawai?->id ?? $user->id;
        $namaPetugas = $pegawai?->nama_lengkap ?? $user->nama ?? $user->name ?? 'Petugas';

        DB::transaction(function () use ($pendaftaran, $validated, $idPetugas, $namaPetugas) {
            $existing = $pendaftaran->pengambilanIcv;
            $tanggalDiambil = $validated['status_ambil'] === 'sudah_diambil'
                ? ($existing?->tanggal_diambil ?? Carbon::now())
                : null;

            PengambilanIcv::updateOrCreate(
                ['id_pendaftaran' => $pendaftaran->id_pendaftaran],
                [
                    'jenis_icv' => $validated['jenis_icv'],
                    'nomor_sertifikat_icv' => trim($validated['nomor_sertifikat_icv']),
                    'nomor_buku_icv' => !empty($validated['nomor_buku_icv']) ? trim($validated['nomor_buku_icv']) : null,
                    'status_ambil' => $validated['status_ambil'],
                    'tanggal_diambil' => $tanggalDiambil,
                    'id_petugas' => $idPetugas,
                    'catatan' => $validated['catatan'] ?? null,
                ]
            );

            if ($pendaftaran->antrian) {
                $pendaftaran->antrian->update([
                    'loket' => 'Pengambilan ICV',
                    'status' => 'selesai',
                    'dilayani_oleh' => $pendaftaran->antrian->dilayani_oleh ?: $namaPetugas,
                ]);
            }
        });

        $namaPasien = $pendaftaran->penggunaJasa?->nama ?? 'Pengguna Jasa';

        return redirect()->back()->with('success', "Data ICV ({$validated['jenis_icv']}: {$validated['nomor_sertifikat_icv']}) untuk {$namaPasien} berhasil disimpan.");
    }

    /**
     * Hapus data input ICV jika terjadi kesalahan pengisian.
     */
    public function destroy(PengambilanIcv $pengambilanIcv): RedirectResponse
    {
        $nomor = $pengambilanIcv->nomor_sertifikat_icv;
        $pengambilanIcv->delete();

        return redirect()->back()->with('success', "Data input ICV ({$nomor}) berhasil dihapus.");
    }
}
