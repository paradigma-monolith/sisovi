<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\HakAksesPegawai;
use App\Models\Pendaftaran;
use App\Models\PertanyaanScreening;
use App\Models\UnitKerja;
use App\Services\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /**
     * Tampilkan halaman utama Laporan (Vaksinasi & Billing).
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;
        $hakAkses = HakAksesPegawai::where('user_id', $user->id)->first();
        $isSuperOrAdmin = HakAksesPegawai::isProtectedSuperadmin($user->id, $user->username, $user->name)
            || (bool) ($hakAkses?->is_superadmin)
            || in_array($hakAkses?->role, ['Superadmin', 'Administrator', 'Admin'])
            || (bool) $user->is_superadmin;

        // 1. Tentukan Unit Kerja
        $allUnitKerja = UnitKerja::where('is_aktif', 1)->orderBy('nama_unit_kerja', 'asc')->get();
        if ($isSuperOrAdmin) {
            $selectedUnitKerjaId = $request->input('unit_kerja_id') ?: null;
            $selectedUnitKerja = $selectedUnitKerjaId ? UnitKerja::find($selectedUnitKerjaId) : null;
            $isUnitKerjaLocked = false;
        } elseif ($officerUnitKerjaId) {
            $selectedUnitKerjaId = $officerUnitKerjaId;
            $selectedUnitKerja = $pegawai?->unitKerja ?? UnitKerja::find($officerUnitKerjaId);
            $isUnitKerjaLocked = true;
        } else {
            $selectedUnitKerjaId = $request->input('unit_kerja_id') ?: null;
            $selectedUnitKerja = $selectedUnitKerjaId ? UnitKerja::find($selectedUnitKerjaId) : null;
            $isUnitKerjaLocked = false;
        }

        // 2. Filter Rentang Tanggal (Default: Awal Bulan Berjalan s/d Hari Ini)
        $tanggalMulai = $request->input('tanggal_mulai', Carbon::now()->startOfMonth()->toDateString());
        $tanggalSelesai = $request->input('tanggal_selesai', Carbon::now()->toDateString());
        $activeTab = $request->input('tab', 'vaksinasi');  // 'vaksinasi' atau 'billing'
        $statusVaksinasi = $request->input('status_vaksinasi', 'semua');
        $statusPembayaran = $request->input('status_pembayaran', 'semua');
        $search = $request->input('search', '');

        // 3. Query Laporan Vaksinasi
        $vaksinasiQuery = Pendaftaran::with([
            'penggunaJasa',
            'unitKerja',
            'pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'pemeriksaanKesehatan',
            'antrian',
            'billing',
        ])
            ->whereBetween('tanggal_pendaftaran', [$tanggalMulai . ' 00:00:00', $tanggalSelesai . ' 23:59:59'])
            ->when($selectedUnitKerjaId, function ($query, $ukId) {
                $query->where('id_unit_kerja', $ukId);
            })
            ->when($statusVaksinasi !== 'semua', function ($query) use ($statusVaksinasi) {
                if ($statusVaksinasi === 'disetujui') {
                    $query->whereHas('pemeriksaanKesehatan', fn($q) => $q->where('hasil_pemeriksaan', 'disetujui'));
                } elseif ($statusVaksinasi === 'ditunda') {
                    $query->whereHas('pemeriksaanKesehatan', fn($q) => $q->where('hasil_pemeriksaan', 'ditunda'));
                } elseif ($statusVaksinasi === 'ditolak') {
                    $query->whereHas('pemeriksaanKesehatan', fn($q) => $q->where('hasil_pemeriksaan', 'ditolak'));
                } elseif ($statusVaksinasi === 'belum_diperiksa') {
                    $query->whereDoesntHave('pemeriksaanKesehatan');
                }
            })
            ->when($search, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub
                        ->whereHas('penggunaJasa', function ($pj) use ($q) {
                            $pj
                                ->where('nama', 'like', "%{$q}%")
                                ->orWhere('no_passport', 'like', "%{$q}%")
                                ->orWhere('nik', 'like', "%{$q}%");
                        })
                        ->orWhereHas('antrian', fn($a) => $a->where('no_antrian', 'like', "%{$q}%"));
                });
            })
            ->orderBy('tanggal_pendaftaran', 'desc')
            ->orderBy('id_pendaftaran', 'desc');

        $laporanVaksinasi = $vaksinasiQuery->get();

        // 4. Query Laporan Billing
        $billingQuery = Billing::with([
            'pendaftaran.penggunaJasa',
            'pendaftaran.unitKerja',
            'pendaftaran.pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'petugasBilling',
        ])
            ->whereBetween('created_at', [$tanggalMulai . ' 00:00:00', $tanggalSelesai . ' 23:59:59'])
            ->when($selectedUnitKerjaId, function ($query, $ukId) {
                $query->whereHas('pendaftaran', fn($p) => $p->where('id_unit_kerja', $ukId));
            })
            ->when($statusPembayaran !== 'semua', function ($query) use ($statusPembayaran) {
                $query->where('status_pembayaran', $statusPembayaran);
            })
            ->when($search, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub
                        ->where('kode_billing', 'like', "%{$q}%")
                        ->orWhere('nomor_struk', 'like', "%{$q}%")
                        ->orWhereHas('pendaftaran.penggunaJasa', function ($pj) use ($q) {
                            $pj
                                ->where('nama', 'like', "%{$q}%")
                                ->orWhere('no_passport', 'like', "%{$q}%");
                        });
                });
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('id_billing', 'desc');

        $laporanBilling = $billingQuery->get();

        // 5. Statistik Ringkasan
        $statsVaksinasi = [
            'total_pasien' => $laporanVaksinasi->count(),
            'disetujui' => $laporanVaksinasi->filter(fn($p) => $p->pemeriksaanKesehatan?->hasil_pemeriksaan === 'disetujui')->count(),
            'ditunda' => $laporanVaksinasi->filter(fn($p) => $p->pemeriksaanKesehatan?->hasil_pemeriksaan === 'ditunda')->count(),
            'ditolak' => $laporanVaksinasi->filter(fn($p) => $p->pemeriksaanKesehatan?->hasil_pemeriksaan === 'ditolak')->count(),
            'belum_diperiksa' => $laporanVaksinasi->filter(fn($p) => $p->pemeriksaanKesehatan === null)->count(),
        ];

        $statsBilling = [
            'total_billing' => $laporanBilling->count(),
            'total_nominal' => (float) $laporanBilling->sum('total_biaya'),
            'total_lunas' => (float) $laporanBilling->where('status_pembayaran', 'sudah_dibayar')->sum('total_biaya'),
            'total_belum_lunas' => (float) $laporanBilling->where('status_pembayaran', 'belum_dibayar')->sum('total_biaya'),
            'jumlah_lunas' => $laporanBilling->where('status_pembayaran', 'sudah_dibayar')->count(),
            'jumlah_belum_lunas' => $laporanBilling->where('status_pembayaran', 'belum_dibayar')->count(),
        ];

        return Inertia::render('Laporan/Index', [
            'activeTab' => $activeTab,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'selectedUnitKerja' => $selectedUnitKerja,
            'selectedUnitKerjaId' => $selectedUnitKerjaId,
            'isUnitKerjaLocked' => $isUnitKerjaLocked,
            'allUnitKerja' => $allUnitKerja,
            'statusVaksinasi' => $statusVaksinasi,
            'statusPembayaran' => $statusPembayaran,
            'search' => $search,
            'laporanVaksinasi' => $laporanVaksinasi,
            'laporanBilling' => $laporanBilling,
            'statsVaksinasi' => $statsVaksinasi,
            'statsBilling' => $statsBilling,
        ]);
    }

    /**
     * Export Excel (.xls XML Spreadsheet) untuk Laporan Vaksinasi.
     */
    public function exportVaksinasi(Request $request): StreamedResponse
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;
        $hakAkses = HakAksesPegawai::where('user_id', $user->id)->first();
        $isSuperOrAdmin = HakAksesPegawai::isProtectedSuperadmin($user->id, $user->username, $user->name)
            || (bool) ($hakAkses?->is_superadmin)
            || in_array($hakAkses?->role, ['Superadmin', 'Administrator', 'Admin'])
            || (bool) $user->is_superadmin;

        if ($isSuperOrAdmin) {
            $selectedUnitKerjaId = $request->input('unit_kerja_id') ?: null;
        } elseif ($officerUnitKerjaId) {
            $selectedUnitKerjaId = $officerUnitKerjaId;
        } else {
            $selectedUnitKerjaId = $request->input('unit_kerja_id') ?: null;
        }

        $tanggalMulai = $request->input('tanggal_mulai', Carbon::now()->startOfMonth()->toDateString());
        $tanggalSelesai = $request->input('tanggal_selesai', Carbon::now()->toDateString());
        $statusVaksinasi = $request->input('status_vaksinasi', 'semua');
        $search = $request->input('search', '');

        $query = Pendaftaran::with([
            'penggunaJasa',
            'unitKerja',
            'pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'pemeriksaanKesehatan',
            'antrian',
            'screeningKesehatan.details.pertanyaanScreening',
        ])
            ->whereBetween('tanggal_pendaftaran', [$tanggalMulai . ' 00:00:00', $tanggalSelesai . ' 23:59:59'])
            ->when($selectedUnitKerjaId, function ($q, $ukId) {
                $q->where('id_unit_kerja', $ukId);
            })
            ->when($statusVaksinasi !== 'semua', function ($q) use ($statusVaksinasi) {
                if ($statusVaksinasi === 'disetujui') {
                    $q->whereHas('pemeriksaanKesehatan', fn($sub) => $sub->where('hasil_pemeriksaan', 'disetujui'));
                } elseif ($statusVaksinasi === 'ditunda') {
                    $q->whereHas('pemeriksaanKesehatan', fn($sub) => $sub->where('hasil_pemeriksaan', 'ditunda'));
                } elseif ($statusVaksinasi === 'ditolak') {
                    $q->whereHas('pemeriksaanKesehatan', fn($sub) => $sub->where('hasil_pemeriksaan', 'ditolak'));
                } elseif ($statusVaksinasi === 'belum_diperiksa') {
                    $q->whereDoesntHave('pemeriksaanKesehatan');
                }
            })
            ->when($search, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub
                        ->whereHas('penggunaJasa', function ($pj) use ($s) {
                            $pj
                                ->where('nama', 'like', "%{$s}%")
                                ->orWhere('no_passport', 'like', "%{$s}%")
                                ->orWhere('nik', 'like', "%{$s}%");
                        })
                        ->orWhereHas('antrian', fn($a) => $a->where('no_antrian', 'like', "%{$s}%"));
                });
            })
            ->orderBy('tanggal_pendaftaran', 'asc')
            ->orderBy('id_pendaftaran', 'asc');

        $data = $query->get();
        $unitKerjaName = $selectedUnitKerjaId ? (UnitKerja::find($selectedUnitKerjaId)?->nama_unit_kerja ?? 'Semua Unit') : 'Semua Unit Kerja';
        $filename = 'Laporan_Vaksinasi_' . Carbon::parse($tanggalMulai)->format('Ymd') . '_sd_' . Carbon::parse($tanggalSelesai)->format('Ymd') . '.xlsx';

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        return response()->streamDownload(function () use ($data, $tanggalMulai, $tanggalSelesai, $unitKerjaName) {
            echo $this->buildVaksinasiXlsx($data, $tanggalMulai, $tanggalSelesai, $unitKerjaName);
        }, $filename, $headers);
    }

    /**
     * Export Excel (.xlsx OpenXML) untuk Laporan Billing.
     */
    public function exportBilling(Request $request): StreamedResponse
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;
        $hakAkses = HakAksesPegawai::where('user_id', $user->id)->first();
        $isSuperOrAdmin = HakAksesPegawai::isProtectedSuperadmin($user->id, $user->username, $user->name)
            || (bool) ($hakAkses?->is_superadmin)
            || in_array($hakAkses?->role, ['Superadmin', 'Administrator', 'Admin'])
            || (bool) $user->is_superadmin;

        if ($isSuperOrAdmin) {
            $selectedUnitKerjaId = $request->input('unit_kerja_id') ?: null;
        } elseif ($officerUnitKerjaId) {
            $selectedUnitKerjaId = $officerUnitKerjaId;
        } else {
            $selectedUnitKerjaId = $request->input('unit_kerja_id') ?: null;
        }

        $tanggalMulai = $request->input('tanggal_mulai', Carbon::now()->startOfMonth()->toDateString());
        $tanggalSelesai = $request->input('tanggal_selesai', Carbon::now()->toDateString());
        $statusPembayaran = $request->input('status_pembayaran', 'semua');
        $search = $request->input('search', '');

        $query = Billing::with([
            'pendaftaran.penggunaJasa',
            'pendaftaran.unitKerja',
            'pendaftaran.pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'petugasBilling',
        ])
            ->whereBetween('created_at', [$tanggalMulai . ' 00:00:00', $tanggalSelesai . ' 23:59:59'])
            ->when($selectedUnitKerjaId, function ($q, $ukId) {
                $q->whereHas('pendaftaran', fn($p) => $p->where('id_unit_kerja', $ukId));
            })
            ->when($statusPembayaran !== 'semua', function ($q) use ($statusPembayaran) {
                $q->where('status_pembayaran', $statusPembayaran);
            })
            ->when($search, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub
                        ->where('kode_billing', 'like', "%{$s}%")
                        ->orWhere('nomor_struk', 'like', "%{$s}%")
                        ->orWhereHas('pendaftaran.penggunaJasa', function ($pj) use ($s) {
                            $pj
                                ->where('nama', 'like', "%{$s}%")
                                ->orWhere('no_passport', 'like', "%{$s}%");
                        });
                });
            })
            ->orderBy('created_at', 'asc')
            ->orderBy('id_billing', 'asc');

        $data = $query->get();
        $unitKerjaName = $selectedUnitKerjaId ? (UnitKerja::find($selectedUnitKerjaId)?->nama_unit_kerja ?? 'Semua Unit') : 'Semua Unit Kerja';
        $filename = 'Laporan_Billing_' . Carbon::parse($tanggalMulai)->format('Ymd') . '_sd_' . Carbon::parse($tanggalSelesai)->format('Ymd') . '.xlsx';

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        return response()->streamDownload(function () use ($data, $tanggalMulai, $tanggalSelesai, $unitKerjaName) {
            echo $this->buildBillingXlsx($data, $tanggalMulai, $tanggalSelesai, $unitKerjaName);
        }, $filename, $headers);
    }

    /**
     * Bangun file .xlsx (OpenXML) untuk Laporan Vaksinasi.
     * Tampilan screening sesuai format Kemenkes/BKK (Screening Kesehatan, Screening TB, Screening WUS).
     */
    private function buildVaksinasiXlsx($data, $tanggalMulai, $tanggalSelesai, $unitKerjaName): string
    {
        $mulaiFmt = Carbon::parse($tanggalMulai)->translatedFormat('d F Y');
        $selesaiFmt = Carbon::parse($tanggalSelesai)->translatedFormat('d F Y');

        $pertanyaanUmum = PertanyaanScreening::where('is_active', true)
            ->whereRaw("LOWER(kategori) = 'umum'")
            ->orderBy('no_urut', 'asc')
            ->get();

        $pertanyaanTb = PertanyaanScreening::where('is_active', true)
            ->whereRaw("LOWER(kategori) = 'tbc'")
            ->orderBy('no_urut', 'asc')
            ->get();

        $pertanyaanWus = PertanyaanScreening::where('is_active', true)
            ->whereRaw("LOWER(kategori) = 'wus'")
            ->orderBy('no_urut', 'asc')
            ->get();

        $writer = SimpleXlsxWriter::create('Laporan Vaksinasi');

        // Lebar kolom dasar (16 kolom pertama)
        $columnWidths = [
            5,   // 1: No
            12,  // 2: Tanggal
            12,  // 3: No. Antrian
            26,  // 4: Nama Pengguna Jasa
            15,  // 5: No. Paspor
            6,   // 6: JK
            8,   // 7: Usia
            18,  // 8: Negara Tujuan
            24,  // 9: Layanan / Vaksin
            25,  // 10: Lokasi Unit Kerja
            22,  // 11: Petugas
            15,  // 12: Keputusan
            14,  // 13: Sistol (mmHg)
            14,  // 14: Diastol (mmHg)
            12,  // 15: Suhu (°C)
            18,  // 16: Detak Jantung (bpm)
        ];

        // Lebar kolom Screening Kesehatan (Umum)
        foreach ($pertanyaanUmum as $q) {
            $columnWidths[] = 22; // Pertanyaan
            $columnWidths[] = 16; // Keterangan
        }
        $columnWidths[] = 12; // Total Kes

        // Lebar kolom Screening TB
        foreach ($pertanyaanTb as $q) {
            $columnWidths[] = 22; // Pertanyaan
            $columnWidths[] = 16; // Keterangan
        }
        $columnWidths[] = 12; // Total TB

        // Lebar kolom Screening WUS
        foreach ($pertanyaanWus as $q) {
            $columnWidths[] = 24; // Pertanyaan
            $columnWidths[] = 18; // Keterangan
        }

        // Catatan Petugas
        $columnWidths[] = 25;

        $writer->setColumns($columnWidths);

        // Header Dokumen Resmi
        $writer->addRow([
            ['value' => 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG', 'style' => 'title']
        ], 24);

        $writer->addRow([
            ['value' => 'LAPORAN PELAYANAN VAKSINASI INTERNASIONAL (SISOVI)', 'style' => 'subtitle']
        ], 20);

        $writer->addRow([
            ['value' => "Periode: {$mulaiFmt} s/d {$selesaiFmt} | Lokasi: {$unitKerjaName} | Total Data: " . $data->count() . ' Pasien', 'style' => 'subtitle']
        ], 18);

        // Baris Pemisah
        $writer->addRow([], 10);

        // ==========================================
        // DUA BARIS HEADER TABEL (Row 5 & Row 6)
        // ==========================================
        $baseHeaderLabels = [
            'No',
            'Tanggal',
            'No. Antrian',
            'Nama Pengguna Jasa',
            'No. Paspor',
            'JK',
            'Usia',
            'Negara Tujuan',
            'Layanan / Vaksin',
            'Lokasi Unit Kerja',
            'Petugas', // Diubah dari Petugas / Dokter
            'Keputusan',
            'Sistol (mmHg)',
            'Diastol (mmHg)',
            'Suhu (°C)',
            'Detak Jantung (bpm)',
        ];

        $currentCol = 1;
        $row5 = [];
        $row6 = [];

        // 1. Kolom Dasar (1 s/d 16)
        foreach ($baseHeaderLabels as $label) {
            $row5[] = ['value' => $label, 'style' => 'header'];
            $row6[] = ['value' => '', 'style' => 'header'];

            $colLetter = SimpleXlsxWriter::colLetter($currentCol);
            $writer->mergeCells("{$colLetter}5:{$colLetter}6");
            $currentCol++;
        }

        // 2. Kategori: Screening Kesehatan (Umum)
        $startColKes = $currentCol;
        $row5[] = ['value' => 'Screening Kesehatan', 'style' => 'header'];

        foreach ($pertanyaanUmum as $q) {
            $row6[] = ['value' => $q->pertanyaan, 'style' => 'header'];
            $row6[] = ['value' => 'Keterangan', 'style' => 'header'];
        }
        $row6[] = ['value' => 'Total Kes', 'style' => 'header'];

        $numUmumCols = ($pertanyaanUmum->count() * 2) + 1;
        for ($i = 1; $i < $numUmumCols; $i++) {
            $row5[] = ['value' => '', 'style' => 'header'];
        }
        $endColKes = $currentCol + $numUmumCols - 1;
        $writer->mergeCells(SimpleXlsxWriter::colLetter($startColKes) . '5:' . SimpleXlsxWriter::colLetter($endColKes) . '5');
        $currentCol += $numUmumCols;

        // 3. Kategori: Screening TB
        $startColTb = $currentCol;
        $row5[] = ['value' => 'Screening TB', 'style' => 'header'];

        foreach ($pertanyaanTb as $q) {
            $row6[] = ['value' => $q->pertanyaan, 'style' => 'header'];
            $row6[] = ['value' => 'Keterangan', 'style' => 'header'];
        }
        $row6[] = ['value' => 'Total TB', 'style' => 'header'];

        $numTbCols = ($pertanyaanTb->count() * 2) + 1;
        for ($i = 1; $i < $numTbCols; $i++) {
            $row5[] = ['value' => '', 'style' => 'header'];
        }
        $endColTb = $currentCol + $numTbCols - 1;
        $writer->mergeCells(SimpleXlsxWriter::colLetter($startColTb) . '5:' . SimpleXlsxWriter::colLetter($endColTb) . '5');
        $currentCol += $numTbCols;

        // 4. Kategori: Screening WUS (jika ada)
        if ($pertanyaanWus->isNotEmpty()) {
            $startColWus = $currentCol;
            $row5[] = ['value' => 'Screening WUS', 'style' => 'header'];

            foreach ($pertanyaanWus as $q) {
                $row6[] = ['value' => $q->pertanyaan, 'style' => 'header'];
                $row6[] = ['value' => 'Keterangan', 'style' => 'header'];
            }

            $numWusCols = $pertanyaanWus->count() * 2;
            for ($i = 1; $i < $numWusCols; $i++) {
                $row5[] = ['value' => '', 'style' => 'header'];
            }
            $endColWus = $currentCol + $numWusCols - 1;
            $writer->mergeCells(SimpleXlsxWriter::colLetter($startColWus) . '5:' . SimpleXlsxWriter::colLetter($endColWus) . '5');
            $currentCol += $numWusCols;
        }

        // 5. Catatan Petugas
        $row5[] = ['value' => 'Catatan Petugas', 'style' => 'header'];
        $row6[] = ['value' => '', 'style' => 'header'];
        $colCatatanLetter = SimpleXlsxWriter::colLetter($currentCol);
        $writer->mergeCells("{$colCatatanLetter}5:{$colCatatanLetter}6");

        // Tambahkan Header Row 5 dan Row 6 ke Writer
        $writer->addRow($row5, 24);
        $writer->addRow($row6, 28);

        // ==========================================
        // DATA ROWS
        // ==========================================
        $no = 1;
        foreach ($data as $item) {
            $pj = $item->penggunaJasa;
            $pk = $item->pemeriksaanKesehatan;
            $antrian = $item->antrian;
            $layananNames = $item->pelayanan?->map(fn($p) => $p->jenisPelayananUnitKerja?->jenisPelayanan?->nama_pelayanan ?? $p->jenisPelayanan?->nama_pelayanan ?? 'Vaksinasi')->filter()->implode(', ') ?: '-';
            $tglFmt = $item->tanggal_pendaftaran ? Carbon::parse($item->tanggal_pendaftaran)->format('d/m/Y') : '-';

            $statusStr = match ($pk?->hasil_pemeriksaan) {
                'disetujui' => 'Disetujui',
                'ditunda' => 'Ditunda',
                'ditolak' => 'Ditolak',
                default => 'Belum Diperiksa'
            };

            $statusStyle = match ($pk?->hasil_pemeriksaan) {
                'disetujui' => 'badge_green',
                'ditunda' => 'badge_yellow',
                'ditolak' => 'badge_red',
                default => 'center'
            };

            // Tanda Vital per Kolom
            $sistolVal = $pk?->sistol !== null ? (int)$pk->sistol : '-';
            $diastolVal = $pk?->diastol !== null ? (int)$pk->diastol : '-';
            $suhuVal = $pk?->suhu !== null ? (float)$pk->suhu : '-';
            $heartrateVal = $pk?->heartrate !== null ? (int)$pk->heartrate : '-';

            // Mapping Screening Details Pasien
            $screeningMap = [];
            if ($item->screeningKesehatan && $item->screeningKesehatan->details) {
                foreach ($item->screeningKesehatan->details as $d) {
                    $screeningMap[$d->id_pertanyaan_screening] = [
                        'jawaban' => (int)$d->jawaban,
                        'keterangan' => trim((string)$d->keterangan_tambahan),
                    ];
                }
            }
            $isScreened = !empty($screeningMap);

            $rowCells = [
                ['value' => $no++, 'type' => 'number', 'style' => 'center'],
                ['value' => $tglFmt, 'type' => 'string', 'style' => 'center'],
                ['value' => $antrian?->no_antrian ?? '-', 'type' => 'string', 'style' => 'center'],
                ['value' => $pj?->nama ?? '-', 'type' => 'string', 'style' => 'left'],
                ['value' => $pj?->no_passport ?? '-', 'type' => 'string', 'style' => 'center'],
                ['value' => $pj?->jenis_kelamin ?? '-', 'type' => 'string', 'style' => 'center'],
                ['value' => $pj?->usia ? $pj->usia . ' Thn' : '-', 'type' => 'string', 'style' => 'center'],
                ['value' => $pj?->negara_tujuan ?? '-', 'type' => 'string', 'style' => 'left'],
                ['value' => $layananNames, 'type' => 'string', 'style' => 'left'],
                ['value' => $item->unitKerja?->nama_unit_kerja ?? '-', 'type' => 'string', 'style' => 'left'],
                ['value' => $pk?->nama_dokter ?? $antrian?->dilayani_oleh ?? '-', 'type' => 'string', 'style' => 'left'],
                ['value' => $statusStr, 'type' => 'string', 'style' => $statusStyle],
                ['value' => $sistolVal, 'type' => is_numeric($sistolVal) ? 'number' : 'string', 'style' => 'center'],
                ['value' => $diastolVal, 'type' => is_numeric($diastolVal) ? 'number' : 'string', 'style' => 'center'],
                ['value' => $suhuVal, 'type' => is_numeric($suhuVal) ? 'number' : 'string', 'style' => 'center'],
                ['value' => $heartrateVal, 'type' => is_numeric($heartrateVal) ? 'number' : 'string', 'style' => 'center'],
            ];

            // Isi Kolom Screening Kesehatan (Umum)
            $totalKes = 0;
            foreach ($pertanyaanUmum as $q) {
                if (!$isScreened) {
                    $jVal = '-';
                    $kVal = '';
                } else {
                    $ans = $screeningMap[$q->id_pertanyaan_screening] ?? ['jawaban' => 0, 'keterangan' => ''];
                    $jVal = $ans['jawaban'];
                    $kVal = $ans['keterangan'];
                    if ($jVal === 1) {
                        $totalKes++;
                    }
                }
                $rowCells[] = ['value' => $jVal, 'type' => is_numeric($jVal) ? 'number' : 'string', 'style' => 'center'];
                $rowCells[] = ['value' => $kVal, 'type' => 'string', 'style' => 'left'];
            }
            $rowCells[] = ['value' => $isScreened ? $totalKes : '-', 'type' => $isScreened ? 'number' : 'string', 'style' => 'center'];

            // Isi Kolom Screening TB
            $totalTb = 0;
            foreach ($pertanyaanTb as $q) {
                if (!$isScreened) {
                    $jVal = '-';
                    $kVal = '';
                } else {
                    $ans = $screeningMap[$q->id_pertanyaan_screening] ?? ['jawaban' => 0, 'keterangan' => ''];
                    $jVal = $ans['jawaban'];
                    $kVal = $ans['keterangan'];
                    if ($jVal === 1) {
                        $totalTb++;
                    }
                }
                $rowCells[] = ['value' => $jVal, 'type' => is_numeric($jVal) ? 'number' : 'string', 'style' => 'center'];
                $rowCells[] = ['value' => $kVal, 'type' => 'string', 'style' => 'left'];
            }
            $rowCells[] = ['value' => $isScreened ? $totalTb : '-', 'type' => $isScreened ? 'number' : 'string', 'style' => 'center'];

            // Isi Kolom Screening WUS (jika ada)
            if ($pertanyaanWus->isNotEmpty()) {
                foreach ($pertanyaanWus as $q) {
                    if (!$isScreened || $pj?->jenis_kelamin === 'L') {
                        $jVal = '-';
                        $kVal = $pj?->jenis_kelamin === 'L' ? 'Tidak Berlaku (L)' : '';
                    } else {
                        $ans = $screeningMap[$q->id_pertanyaan_screening] ?? ['jawaban' => 0, 'keterangan' => ''];
                        $jVal = $ans['jawaban'];
                        $kVal = $ans['keterangan'];
                    }
                    $rowCells[] = ['value' => $jVal, 'type' => is_numeric($jVal) ? 'number' : 'string', 'style' => 'center'];
                    $rowCells[] = ['value' => $kVal, 'type' => 'string', 'style' => 'left'];
                }
            }

            // Catatan Petugas
            $rowCells[] = ['value' => $pk?->catatan_petugas ?? '-', 'type' => 'string', 'style' => 'left'];

            $writer->addRow($rowCells, 20);
        }

        return $writer->output();
    }

    /**
     * Bangun file .xlsx (OpenXML) untuk Laporan Billing.
     */
    private function buildBillingXlsx($data, $tanggalMulai, $tanggalSelesai, $unitKerjaName): string
    {
        $mulaiFmt = Carbon::parse($tanggalMulai)->translatedFormat('d F Y');
        $selesaiFmt = Carbon::parse($tanggalSelesai)->translatedFormat('d F Y');
        $totalNominalSemua = (float) $data->sum('total_biaya');
        $totalLunas = (float) $data->where('status_pembayaran', 'sudah_dibayar')->sum('total_biaya');
        $totalBelumLunas = (float) $data->where('status_pembayaran', '!=', 'sudah_dibayar')->sum('total_biaya');

        $writer = SimpleXlsxWriter::create('Laporan Billing');

        // Lebar Kolom
        $writer->setColumns([
            5,   // 1: No
            12,  // 2: Tgl Tagihan
            18,  // 3: Kode Billing
            16,  // 4: Nomor Struk
            26,  // 5: Nama Pengguna Jasa
            15,  // 6: No. Paspor
            24,  // 7: Layanan / Item
            25,  // 8: Lokasi Unit Kerja
            18,  // 9: Total Biaya (Rp)
            15,  // 10: Status Bayar
            15,  // 11: Metode Bayar
            18,  // 12: Tgl Bayar
            22,  // 13: Petugas Kasir / Billing
        ]);

        // Header Dokumen Resmi
        $writer->addRow([
            ['value' => 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG', 'style' => 'title']
        ], 24);

        $writer->addRow([
            ['value' => 'LAPORAN PENERBITAN KODE BILLING SIMPONI & PENERIMAAN PNBP', 'style' => 'subtitle']
        ], 20);

        $writer->addRow([
            ['value' => "Periode: {$mulaiFmt} s/d {$selesaiFmt} | Lokasi: {$unitKerjaName} | Lunas: Rp " . number_format($totalLunas, 0, ',', '.') . " | Belum Lunas: Rp " . number_format($totalBelumLunas, 0, ',', '.'), 'style' => 'subtitle']
        ], 18);

        // Baris Pemisah
        $writer->addRow([], 10);

        // Header Kolom Tabel
        $headers = [
            'No',
            'Tgl Tagihan',
            'Kode Billing',
            'Nomor Struk',
            'Nama Pengguna Jasa',
            'No. Paspor',
            'Layanan / Item',
            'Lokasi Unit Kerja',
            'Total Biaya (Rp)',
            'Status Bayar',
            'Metode Bayar',
            'Tgl Bayar',
            'Petugas',
        ];

        $headerRow = [];
        foreach ($headers as $h) {
            $headerRow[] = ['value' => $h, 'style' => 'header'];
        }
        $writer->addRow($headerRow, 26);

        // Baris Data Billing
        $no = 1;
        foreach ($data as $item) {
            $p = $item->pendaftaran;
            $pj = $p?->penggunaJasa;
            $layananNames = $p?->pelayanan?->map(fn($pel) => $pel->jenisPelayananUnitKerja?->jenisPelayanan?->nama_pelayanan ?? $pel->jenisPelayanan?->nama_pelayanan ?? 'Pelayanan')->filter()->implode(', ') ?: '-';
            $tglTagihan = $item->tanggal_tagihan ? Carbon::parse($item->tanggal_tagihan)->format('d/m/Y') : ($item->created_at ? Carbon::parse($item->created_at)->format('d/m/Y') : '-');
            $tglBayar = $item->tanggal_bayar ? Carbon::parse($item->tanggal_bayar)->format('d/m/Y H:i') : '-';

            $statusStr = match ($item->status_pembayaran) {
                'sudah_dibayar' => 'Lunas',
                'pengembalian_dana' => 'Refund',
                default => 'Belum Bayar'
            };

            $statusStyle = match ($item->status_pembayaran) {
                'sudah_dibayar' => 'badge_green',
                default => 'badge_yellow'
            };

            $petugasName = $item->petugasBilling?->nama_lengkap ?? $item->petugasBilling?->nama ?? '-';

            $writer->addRow([
                ['value' => $no++, 'type' => 'number', 'style' => 'center'],
                ['value' => $tglTagihan, 'type' => 'string', 'style' => 'center'],
                ['value' => $item->kode_billing ?? '-', 'type' => 'string', 'style' => 'center'],
                ['value' => $item->nomor_struk ?? '-', 'type' => 'string', 'style' => 'center'],
                ['value' => $pj?->nama ?? '-', 'type' => 'string', 'style' => 'left'],
                ['value' => $pj?->no_passport ?? '-', 'type' => 'string', 'style' => 'center'],
                ['value' => $layananNames, 'type' => 'string', 'style' => 'left'],
                ['value' => $p?->unitKerja?->nama_unit_kerja ?? '-', 'type' => 'string', 'style' => 'left'],
                ['value' => (float)($item->total_biaya ?? 0), 'type' => 'currency', 'style' => 'currency'],
                ['value' => $statusStr, 'type' => 'string', 'style' => $statusStyle],
                ['value' => strtoupper($item->metode_pembayaran ?? '-'), 'type' => 'string', 'style' => 'center'],
                ['value' => $tglBayar, 'type' => 'string', 'style' => 'center'],
                ['value' => $petugasName, 'type' => 'string', 'style' => 'left'],
            ], 20);
        }

        // Summary Total Row
        $writer->addRow([
            ['value' => '', 'style' => 'total_label'],
            ['value' => '', 'style' => 'total_label'],
            ['value' => '', 'style' => 'total_label'],
            ['value' => '', 'style' => 'total_label'],
            ['value' => '', 'style' => 'total_label'],
            ['value' => '', 'style' => 'total_label'],
            ['value' => '', 'style' => 'total_label'],
            ['value' => 'TOTAL KESELURUHAN:', 'style' => 'total_label'],
            ['value' => $totalNominalSemua, 'type' => 'currency', 'style' => 'total_currency'],
            ['value' => 'Lunas: ' . $data->where('status_pembayaran', 'sudah_dibayar')->count(), 'style' => 'total_label'],
            ['value' => '', 'style' => 'total_label'],
            ['value' => '', 'style' => 'total_label'],
            ['value' => '', 'style' => 'total_label'],
        ], 22);

        return $writer->output();
    }
}
