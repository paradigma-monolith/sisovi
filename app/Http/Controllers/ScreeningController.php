<?php

namespace App\Http\Controllers;

use App\Models\JenisPelayananUnitKerja;
use App\Models\Pendaftaran;
use App\Models\PenggunaJasa;
use App\Models\PenggunaJasaPelayanan;
use App\Models\PertanyaanScreening;
use App\Models\ScreeningKesehatan;
use App\Models\ScreeningKesehatanDetail;
use App\Models\UnitKerja;
use App\Models\UnitKerjaVaksinasi;
use App\Mail\ScreeningTicketMail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ScreeningController extends Controller
{
    /**
     * Tampilkan formulir screening kesehatan untuk pengguna jasa.
     */
    public function create(): Response
    {
        // Ambil ID unit kerja yang dinonaktifkan vaksinasinya dari SISOVI
        $disabledUnitKerjaIds = UnitKerjaVaksinasi::where('is_vaksinasi', false)->pluck('id_unit_kerja')->toArray();

        // Ambil daftar unit kerja dari database SIMPLY2 yang aktif (is_aktif = 1) dan menyediakan pelayanan vaksinasi
        $unitKerjaList = UnitKerja::where('is_aktif', 1)
            ->whereNotIn('id', $disabledUnitKerjaIds)
            ->select('id', 'kode', 'nama_unit_kerja', 'lokasi', 'is_aktif')
            ->orderBy('nama_unit_kerja', 'asc')
            ->get();

        // Ambil jenis pelayanan unit kerja yang kategori 'Vaksinasi', tersedia, dan pendaftarannya dibuka
        $pelayananUnitKerja = JenisPelayananUnitKerja::with(['jenisPelayanan' => function ($q) {
            $q->select('id_jenis_pelayanan', 'nama_pelayanan', 'kategori', 'biaya_pelayanan');
        }])
            ->where('is_tersedia', true)
            ->where('is_pendaftaran_buka', true)
            ->whereNotIn('id_unit_kerja', $disabledUnitKerjaIds)
            ->whereHas('jenisPelayanan', function ($query) {
                $query->where('kategori', 'Vaksinasi');
            })
            ->get();

        // Ambil pertanyaan screening yang aktif dan terurut: umum -> tbc -> wus -> no_urut
        $pertanyaanList = PertanyaanScreening::where('is_active', true)
            ->orderByRaw("CASE 
                WHEN LOWER(kategori) = 'umum' THEN 1 
                WHEN LOWER(kategori) = 'tbc' THEN 2 
                WHEN LOWER(kategori) = 'wus' THEN 3 
                ELSE 4 
            END ASC, no_urut ASC")
            ->get();

        return Inertia::render('Screening/Create', [
            'unitKerjaList' => $unitKerjaList,
            'pelayananUnitKerja' => $pelayananUnitKerja,
            'pertanyaanList' => $pertanyaanList,
        ]);
    }

    /**
     * Simpan data screening kesehatan pengguna jasa.
     */
    public function store(Request $request)
    {
        if ($request->has('tinggi_badan') && is_string($request->tinggi_badan)) {
            $request->merge(['tinggi_badan' => str_replace(',', '.', trim($request->tinggi_badan))]);
        }
        if ($request->has('berat_badan') && is_string($request->berat_badan)) {
            $request->merge(['berat_badan' => str_replace(',', '.', trim($request->berat_badan))]);
        }

        $validated = $request->validate([
            'id_unit_kerja' => ['required', 'integer'],
            'pelayanan_ids' => ['required', 'array', 'min:1'],
            'pelayanan_ids.*' => ['required', 'integer'],
            'nama' => ['required', 'string', 'max:255'],
            'nama_passport' => ['nullable', 'string', 'max:255'],
            'no_passport' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date'],
            'usia' => ['nullable', 'integer', 'min:0', 'max:150'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'no_hp' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'tinggi_badan' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'berat_badan' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'negara_tujuan' => ['required', 'string', 'max:255'],
            'tanggal_berangkat' => ['nullable', 'date'],
            'jawaban' => ['required', 'array'],
            'pernyataan' => ['accepted'],
        ], [
            'id_unit_kerja.required' => 'Unit Kerja wajib dipilih.',
            'pelayanan_ids.required' => 'Pilih minimal satu jenis pelayanan vaksinasi.',
            'pelayanan_ids.min' => 'Pilih minimal satu jenis pelayanan vaksinasi.',
            'nama.required' => 'Nama lengkap wajib diisi sesuai KTP.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'no_hp.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'tinggi_badan.numeric' => 'Tinggi badan harus berupa angka (contoh: 165.7).',
            'berat_badan.numeric' => 'Berat badan harus berupa angka (contoh: 50.6).',
            'negara_tujuan.required' => 'Negara tujuan wajib diisi.',
            'jawaban.required' => 'Pertanyaan screening wajib dijawab.',
            'pernyataan.accepted' => 'Anda harus menyetujui pernyataan kebenaran data & komitmen anti-gratifikasi.',
        ]);

        // Validasi apakah unit kerja menyediakan pelayanan vaksinasi
        $isVaksinasiDisabled = UnitKerjaVaksinasi::where('id_unit_kerja', $validated['id_unit_kerja'])
            ->where('is_vaksinasi', false)
            ->exists();
        if ($isVaksinasiDisabled) {
            return redirect()->back()
                ->withErrors(['id_unit_kerja' => 'Unit kerja yang dipilih saat ini tidak menyediakan pelayanan vaksinasi.'])
                ->withInput();
        }

        // Hitung usia otomatis jika kosong
        $usia = $validated['usia'] ?? null;
        if ($usia === null && !empty($validated['tanggal_lahir'])) {
            $usia = Carbon::parse($validated['tanggal_lahir'])->age;
        }

        $nama = mb_strtoupper(trim($validated['nama']), 'UTF-8');
        $namaPassport = !empty($validated['nama_passport']) ? mb_strtoupper(trim($validated['nama_passport']), 'UTF-8') : null;
        $noPassport = !empty($validated['no_passport']) ? strtoupper(trim($validated['no_passport'])) : null;

        $pendaftaran = DB::transaction(function () use ($validated, $usia, $nama, $namaPassport, $noPassport, $request) {
            // 1. Simpan data Pengguna Jasa
            $penggunaJasa = PenggunaJasa::create([
                'nama' => $nama,
                'nama_passport' => $namaPassport,
                'no_passport' => $noPassport,
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'usia' => $usia,
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'no_hp' => $validated['no_hp'],
                'email' => $validated['email'] ?? null,
                'tinggi_badan' => $validated['tinggi_badan'] ?? null,
                'berat_badan' => $validated['berat_badan'] ?? null,
                'negara_tujuan' => $validated['negara_tujuan'],
                'tanggal_berangkat' => $validated['tanggal_berangkat'] ?? null,
            ]);

            // 2. Simpan data Pendaftaran
            $pendaftaran = Pendaftaran::create([
                'id_pengguna_jasa' => $penggunaJasa->id_pengguna_jasa,
                'id_unit_kerja' => $validated['id_unit_kerja'],
                'tanggal_pendaftaran' => Carbon::now(),
            ]);

            // 3. Simpan relasi jenis pelayanan yang dipilih
            foreach ($validated['pelayanan_ids'] as $pelayananId) {
                PenggunaJasaPelayanan::create([
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                    'id_jenis_pelayanan_unit_kerja' => $pelayananId,
                ]);
            }

            // 4. Simpan Screening Kesehatan
            $screening = ScreeningKesehatan::create([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'id_petugas' => null,  // Belum direview petugas
            ]);

            // 5. Simpan detail jawaban screening (berurutan umum -> tbc -> wus)
            $pertanyaanActive = PertanyaanScreening::where('is_active', true)
                ->orderByRaw("CASE 
                    WHEN LOWER(kategori) = 'umum' THEN 1 
                    WHEN LOWER(kategori) = 'tbc' THEN 2 
                    WHEN LOWER(kategori) = 'wus' THEN 3 
                    ELSE 4 
                END ASC, no_urut ASC")
                ->get();
            $jawabanMap = $request->input('jawaban', []);
            $keteranganMap = $request->input('keterangan', []);

            foreach ($pertanyaanActive as $pertanyaan) {
                $isWus = strtolower($pertanyaan->kategori ?? '') === 'wus';

                // Jika pengguna jasa laki-laki, jangan sertakan screening WUS
                if ($isWus && $validated['jenis_kelamin'] === 'L') {
                    continue;
                }

                $jawabValue = isset($jawabanMap[$pertanyaan->id_pertanyaan_screening])
                    ? (int) $jawabanMap[$pertanyaan->id_pertanyaan_screening]
                    : 0;

                $keteranganValue = $keteranganMap[$pertanyaan->id_pertanyaan_screening] ?? null;

                // Jika WUS dan perempuan, pastikan keterangan terisi otomatis jika belum ada
                if ($isWus && $validated['jenis_kelamin'] === 'P' && empty($keteranganValue)) {
                    $keteranganValue = ($jawabValue === 1)
                        ? 'Harap membawa hasil pemeriksaan.'
                        : 'Akan dilakukan pemeriksaan kehamilan di tempat pelayanan (tidak dipungut biaya pemeriksaan).';
                }

                ScreeningKesehatanDetail::create([
                    'id_screening_kesehatan' => $screening->id_screening_kesehatan,
                    'id_pertanyaan_screening' => $pertanyaan->id_pertanyaan_screening,
                    'jawaban' => $jawabValue,
                    'keterangan_tambahan' => $keteranganValue,
                ]);
            }

            return $pendaftaran;
        });

        // Kirim email tiket jika pengguna mengisi email
        if (!empty($validated['email'])) {
            try {
                $pendaftaran->load([
                    'penggunaJasa',
                    'unitKerja',
                    'pelayanan.jenisPelayananUnitKerja.jenisPelayanan'
                ]);
                Mail::to($validated['email'])->send(new ScreeningTicketMail($pendaftaran));
            } catch (\Exception $e) {
                // Abaikan error pengiriman email agar pendaftaran tetap sukses
                \Illuminate\Support\Facades\Log::error('Gagal mengirim email tiket screening: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('screening.success', $pendaftaran->id_pendaftaran)
            ->with('success', 'Screening kesehatan tahap I berhasil dikirim.');
    }

    /**
     * Halaman bukti pendaftaran & informasi tahap selanjutnya.
     */
    public function success($id): Response
    {
        $pendaftaran = Pendaftaran::with([
            'penggunaJasa',
            'unitKerja',
            'pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'screeningKesehatan.details.pertanyaanScreening',
        ])->findOrFail($id);

        return Inertia::render('Screening/Success', [
            'pendaftaran' => $pendaftaran,
        ]);
    }
}
