<?php

use App\Http\Controllers\AntrianController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\InputIcvController;
use App\Http\Controllers\JenisPelayananController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MutasiStokController;
use App\Http\Controllers\PegawaiKontrolController;
use App\Http\Controllers\PendaftaranScreeningController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PemeriksaanController;
use App\Http\Controllers\PenerimaanStokController;
use App\Http\Controllers\PertanyaanScreeningController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\RekonsiliasiPengeluaranController;
use App\Http\Controllers\ScreeningController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('screening.create');
});

// Halaman Publik Screening Kesehatan Pengguna Jasa
Route::get('/screening', [ScreeningController::class, 'create'])->name('screening.create');
Route::post('/screening', [ScreeningController::class, 'store'])->name('screening.store');
Route::get('/screening/sukses/{id}', [ScreeningController::class, 'success'])->name('screening.success');

Route::middleware(['auth'])->group(function () {
    // Halaman Menu Utama (Dashboard) - Dapat diakses oleh semua pegawai terautentikasi
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    // Pendaftaran Screening Langsung di Tempat oleh Petugas
    Route::middleware('hak.akses:akses_antrian,akses_pemeriksaan')->group(function () {
        Route::get('/pendaftaran-screening', [PendaftaranScreeningController::class, 'create'])->name('pendaftaran-screening.create');
        Route::post('/pendaftaran-screening', [PendaftaranScreeningController::class, 'store'])->name('pendaftaran-screening.store');
    });

    // Profil Petugas & Update Foto
    Route::post('/petugas/update-foto', [PetugasController::class, 'updateFoto'])->name('petugas.update-foto');
    Route::post('/petugas/hapus-foto', [PetugasController::class, 'hapusFoto'])->name('petugas.hapus-foto');

    // 1. Antrian Pelayanan & Cetak Antrian
    Route::middleware('hak.akses:akses_antrian')->group(function () {
        Route::get('/antrian', [AntrianController::class, 'index'])->name('antrian.index');
        Route::post('/antrian/{pendaftaran}/generate', [AntrianController::class, 'generate'])->name('antrian.generate');
        Route::post('/antrian/{pendaftaran}/generate-tunda', [AntrianController::class, 'generateTundaBaru'])->name('antrian.generate-tunda');
        Route::put('/antrian/pengguna-jasa/{penggunaJasa}', [AntrianController::class, 'updatePenggunaJasa'])->name('antrian.update-pengguna-jasa');
        Route::post('/antrian/generate-all', [AntrianController::class, 'generateAll'])->name('antrian.generate-all');
        Route::patch('/antrian/{antrian}/status', [AntrianController::class, 'updateStatus'])->name('antrian.update-status');
    });

    // 2. Pemeriksaan Kesehatan & Pemanggilan Antrian
    Route::middleware('hak.akses:akses_pemeriksaan')->group(function () {
        Route::get('/pemeriksaan-kesehatan', [PemeriksaanController::class, 'index'])->name('pemeriksaan.index');
        Route::post('/pemeriksaan-kesehatan/{antrian}/panggil', [PemeriksaanController::class, 'panggil'])->name('pemeriksaan.panggil');
        Route::post('/pemeriksaan-kesehatan/{antrian}/layani', [PemeriksaanController::class, 'layani'])->name('pemeriksaan.layani');
        Route::post('/pemeriksaan-kesehatan/{antrian}/selesai', [PemeriksaanController::class, 'selesai'])->name('pemeriksaan.selesai');
    });

    // 3. Pembuatan Kode Billing
    Route::middleware('hak.akses:akses_billing')->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/{pendaftaran}', [BillingController::class, 'store'])->name('billing.store');
        Route::delete('/billing/{billing}', [BillingController::class, 'destroy'])->name('billing.destroy');
    });

    // 4. Kasir & Pembayaran (Cetak Struk 2x)
    Route::middleware('hak.akses:akses_pembayaran')->group(function () {
        Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::post('/pembayaran/{billing}/bayar', [PembayaranController::class, 'bayar'])->name('pembayaran.bayar');
        Route::post('/pembayaran/{billing}/batal-bayar', [PembayaranController::class, 'batalBayar'])->name('pembayaran.batal-bayar');
        Route::post('/pembayaran/{antrian}/panggil', [PembayaranController::class, 'panggil'])->name('pembayaran.panggil');
        Route::post('/pembayaran/{antrian}/layani', [PembayaranController::class, 'layani'])->name('pembayaran.layani');
    });

    // 4b. Input & Pengambilan ICV (Bagi pengguna jasa yang sudah lunas)
    Route::middleware('hak.akses:akses_icv')->group(function () {
        Route::get('/input-icv', [InputIcvController::class, 'index'])->name('icv.index');
        Route::post('/input-icv/{pendaftaran}', [InputIcvController::class, 'store'])->name('icv.store');
        Route::delete('/input-icv/{pengambilanIcv}', [InputIcvController::class, 'destroy'])->name('icv.destroy');
        Route::post('/input-icv/{antrian}/panggil', [InputIcvController::class, 'panggil'])->name('icv.panggil');
    });

    // 5. Rekonsiliasi Pengeluaran
    Route::middleware('hak.akses:akses_rekonsiliasi')->group(function () {
        Route::get('/rekonsiliasi-pengeluaran', [RekonsiliasiPengeluaranController::class, 'index'])->name('rekonsiliasi.index');
        Route::post('/rekonsiliasi-pengeluaran', [RekonsiliasiPengeluaranController::class, 'store'])->name('rekonsiliasi.store');
    });

    // 6. Master Jenis Pelayanan & Pengaturan Unit Kerja
    Route::post('jenis-pelayanan/unit-kerja/vaksinasi', [JenisPelayananController::class, 'updateUnitKerjaVaksinasi'])
        ->name('jenis-pelayanan.unit-kerja.vaksinasi');
    Route::post('jenis-pelayanan/unit-kerja/vaksinasi-bulk', [JenisPelayananController::class, 'bulkUpdateUnitKerjaVaksinasi'])
        ->name('jenis-pelayanan.unit-kerja.vaksinasi-bulk');
    Route::post('jenis-pelayanan/unit-kerja/{unit_kerja}/pelayanan', [JenisPelayananController::class, 'updatePelayananByUnitKerja'])
        ->name('jenis-pelayanan.unit-kerja.pelayanan.update');
    Route::post('jenis-pelayanan/{jenis_pelayanan}/unit-kerja', [JenisPelayananController::class, 'updateUnitKerja'])
        ->name('jenis-pelayanan.unit-kerja.update');
    Route::resource('jenis-pelayanan', JenisPelayananController::class)->except(['create', 'show', 'edit']);

    // 7. Master Pertanyaan Screening
    Route::middleware('hak.akses:akses_master_screening')->group(function () {
        Route::post('pertanyaan-screening/reorder', [PertanyaanScreeningController::class, 'reorder'])
            ->name('pertanyaan-screening.reorder');
        Route::resource('pertanyaan-screening', PertanyaanScreeningController::class)->except(['create', 'show', 'edit']);
    });

    // 8. Penerimaan Stok Vaksin dari Pusat (Hanya ke Induk)
    Route::middleware('hak.akses:akses_penerimaan_stok')->group(function () {
        Route::get('/penerimaan-stok', [PenerimaanStokController::class, 'index'])->name('penerimaan-stok.index');
        Route::post('/penerimaan-stok', [PenerimaanStokController::class, 'store'])->name('penerimaan-stok.store');
        Route::put('/penerimaan-stok/{penerimaanStok}', [PenerimaanStokController::class, 'update'])->name('penerimaan-stok.update');
        Route::delete('/penerimaan-stok/{penerimaanStok}', [PenerimaanStokController::class, 'destroy'])->name('penerimaan-stok.destroy');
    });

    // 9. Mutasi Stok Vaksin Antar Unit Kerja (Dari Induk ke Unit Kerja)
    Route::get('/mutasi-stok', [MutasiStokController::class, 'index'])->name('mutasi-stok.index');
    Route::post('/mutasi-stok', [MutasiStokController::class, 'store'])->name('mutasi-stok.store');
    Route::put('/mutasi-stok/{mutasiStok}', [MutasiStokController::class, 'update'])->name('mutasi-stok.update');
    Route::post('/mutasi-stok/{mutasiStok}/terima', [MutasiStokController::class, 'terima'])->name('mutasi-stok.terima');
    Route::delete('/mutasi-stok/{mutasiStok}', [MutasiStokController::class, 'destroy'])->name('mutasi-stok.destroy');

    // 10. Laporan Operasional & Keuangan (Vaksinasi & Billing)
    Route::middleware('hak.akses:akses_antrian,akses_pemeriksaan,akses_billing,akses_pembayaran')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export-vaksinasi', [LaporanController::class, 'exportVaksinasi'])->name('laporan.export-vaksinasi');
        Route::get('/laporan/export-billing', [LaporanController::class, 'exportBilling'])->name('laporan.export-billing');
    });

    // 11. Kontrol Data Pegawai & Hak Akses Khusus SISOVI
    Route::middleware('hak.akses:akses_kontrol_pegawai')->group(function () {
        Route::get('/kontrol-pegawai', [PegawaiKontrolController::class, 'index'])->name('kontrol-pegawai.index');
        Route::put('/kontrol-pegawai/{userId}/hak-akses', [PegawaiKontrolController::class, 'updateHakAkses'])->name('kontrol-pegawai.update');
        Route::post('/kontrol-pegawai/{userId}/toggle-status', [PegawaiKontrolController::class, 'toggleStatusAkses'])->name('kontrol-pegawai.toggle-status');
    });
});

require __DIR__.'/auth.php';

