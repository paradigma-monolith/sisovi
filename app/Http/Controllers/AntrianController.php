<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Models\Panggilan;
use App\Models\Pendaftaran;
use App\Models\PenggunaJasaPelayanan;
use App\Models\ScreeningKesehatan;
use App\Models\ScreeningKesehatanDetail;
use App\Models\UnitKerja;
use App\Models\JenisPelayananUnitKerja;
use Carbon\Carbon;
use App\Models\PenggunaJasa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AntrianController extends Controller
{
    /**
     * Tampilkan halaman antrian pelayanan pengguna jasa per tanggal & unit kerja petugas.
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;

        // Tanggal filter: default hari ini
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
            // Jika user tidak memiliki unit_kerja_id (admin pusat), bisa pilih unit kerja aktif
            $allUnitKerja = UnitKerja::where('is_aktif', 1)->orderBy('nama_unit_kerja', 'asc')->get();
            $selectedUnitKerjaId = $request->input('unit_kerja_id', $allUnitKerja->first()?->id);
            $selectedUnitKerja = $selectedUnitKerjaId ? UnitKerja::find($selectedUnitKerjaId) : null;
        }

        // Ambil data Pendaftaran sesuai unit_kerja dan tanggal
        $pendaftaranList = Pendaftaran::with([
            'penggunaJasa',
            'unitKerja',
            'pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'antrian',
            'screeningKesehatan',
            'pemeriksaanKesehatan',
        ])
        ->whereDate('tanggal_pendaftaran', $tanggal)
        ->when($selectedUnitKerjaId, function ($query, $ukId) {
            $query->where('id_unit_kerja', $ukId);
        })
        ->orderByRaw("CASE WHEN EXISTS (SELECT 1 FROM antrian WHERE antrian.id_pendaftaran = pendaftaran.id_pendaftaran) THEN 1 ELSE 0 END ASC")
        ->orderByRaw("(SELECT LENGTH(no_antrian) FROM antrian WHERE antrian.id_pendaftaran = pendaftaran.id_pendaftaran LIMIT 1) ASC")
        ->orderByRaw("(SELECT no_antrian FROM antrian WHERE antrian.id_pendaftaran = pendaftaran.id_pendaftaran LIMIT 1) ASC")
        ->orderBy('tanggal_pendaftaran', 'asc')
        ->orderBy('id_pendaftaran', 'asc')
        ->get();

        // Ambil daftar pengguna jasa yang berstatus ditunda pada unit kerja ini
        $pasienDitundaList = Pendaftaran::with([
            'penggunaJasa',
            'unitKerja',
            'pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'antrian',
            'pemeriksaanKesehatan',
        ])
        ->whereHas('pemeriksaanKesehatan', function ($q) {
            $q->where('hasil_pemeriksaan', 'ditunda');
        })
        ->when($selectedUnitKerjaId, function ($query, $ukId) {
            $query->where('id_unit_kerja', $ukId);
        })
        ->orderBy('tanggal_pendaftaran', 'desc')
        ->take(50)
        ->get();

        // Hitung statistik antrian
        $totalPendaftar = $pendaftaranList->count();
        $totalTercetak = $pendaftaranList->filter(fn($p) => $p->antrian !== null)->count();
        $statusCounts = [
            'menunggu' => $pendaftaranList->filter(fn($p) => $p->antrian?->status === 'menunggu')->count(),
            'dipanggil' => $pendaftaranList->filter(fn($p) => $p->antrian?->status === 'dipanggil')->count(),
            'sedang_dilayani' => $pendaftaranList->filter(fn($p) => $p->antrian?->status === 'sedang_dilayani')->count(),
            'selesai' => $pendaftaranList->filter(fn($p) => $p->antrian?->status === 'selesai')->count(),
            'ditunda' => $pasienDitundaList->count(),
        ];

        // Ambil jenis pelayanan unit kerja untuk form edit pelayanan
        $layananList = JenisPelayananUnitKerja::with(['jenisPelayanan' => function ($q) {
            $q->select('id_jenis_pelayanan', 'nama_pelayanan', 'kategori', 'biaya_pelayanan');
        }])
        ->where('is_tersedia', 1)
        ->whereHas('jenisPelayanan', function ($query) {
            $query->where('kategori', 'Vaksinasi');
        })
        ->get();

        return Inertia::render('Antrian/Index', [
            'tanggal' => $tanggal,
            'selectedUnitKerja' => $selectedUnitKerja,
            'isUnitKerjaLocked' => (bool) $officerUnitKerjaId,
            'allUnitKerja' => $allUnitKerja,
            'layananList' => $layananList,
            'pendaftaranList' => $pendaftaranList,
            'pasienDitundaList' => $pasienDitundaList,
            'stats' => [
                'total_pendaftar' => $totalPendaftar,
                'total_tercetak' => $totalTercetak,
                'menunggu' => $statusCounts['menunggu'],
                'dipanggil' => $statusCounts['dipanggil'],
                'sedang_dilayani' => $statusCounts['sedang_dilayani'],
                'selesai' => $statusCounts['selesai'],
                'ditunda' => $statusCounts['ditunda'],
            ],
        ]);
    }

    /**
     * Buat atau ambil nomor antrian untuk pendaftaran tertentu.
     */
    public function generate(Pendaftaran $pendaftaran)
    {
        // Cek jika antrian sudah ada
        if ($pendaftaran->antrian) {
            if (!$pendaftaran->antrian->loket) {
                $pendaftaran->antrian->update(['loket' => 'Pemeriksaan Kesehatan']);
            }
            return redirect()->back()->with('success', 'Nomor antrian ' . $pendaftaran->antrian->no_antrian . ' sudah tersedia.');
        }

        $pegawai = auth()->user()->dataPegawai;
        $tanggalPelayanan = Carbon::parse($pendaftaran->tanggal_pendaftaran)->toDateString();

        // Hitung urutan antrian pada unit kerja & tanggal tersebut
        $count = Antrian::whereHas('pendaftaran', function ($q) use ($pendaftaran) {
            $q->where('id_unit_kerja', $pendaftaran->id_unit_kerja);
        })
        ->whereDate('tanggal_pelayanan', $tanggalPelayanan)
        ->count();

        $noAntrian = 'A-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

        Antrian::create([
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_petugas' => $pegawai?->id,
            'tanggal_pelayanan' => $tanggalPelayanan,
            'no_antrian' => $noAntrian,
            'status' => 'menunggu',
            'loket' => 'Pemeriksaan Kesehatan',
        ]);

        return redirect()->back()->with('success', 'Nomor antrian ' . $noAntrian . ' berhasil dibuat.');
    }

    /**
     * Buat ID pendaftaran baru dan nomor antrian baru untuk pengguna jasa yang pemeriksaannya ditunda.
     */
    public function generateTundaBaru(Pendaftaran $pendaftaran)
    {
        $pegawai = auth()->user()->dataPegawai;
        $today = Carbon::today()->toDateString();
        $unitKerjaId = $pegawai?->unit_kerja_id ?? $pendaftaran->id_unit_kerja;

        $newPendaftaran = DB::transaction(function () use ($pendaftaran, $unitKerjaId, $today, $pegawai) {
            // 1. Buat ID Pendaftaran Baru untuk Pengguna Jasa yang sama
            $newPendaftaran = Pendaftaran::create([
                'id_pengguna_jasa' => $pendaftaran->id_pengguna_jasa,
                'id_unit_kerja' => $unitKerjaId,
                'tanggal_pendaftaran' => Carbon::now(),
            ]);

            // 2. Salin jenis pelayanan vaksinasi yang dipilih
            $pendaftaran->loadMissing(['pelayanan', 'screeningKesehatan.details']);

            foreach ($pendaftaran->pelayanan as $pel) {
                PenggunaJasaPelayanan::create([
                    'id_pendaftaran' => $newPendaftaran->id_pendaftaran,
                    'id_jenis_pelayanan_unit_kerja' => $pel->id_jenis_pelayanan_unit_kerja,
                ]);
            }

            // 3. Salin data screening kesehatan dan detail jawaban awal
            if ($pendaftaran->screeningKesehatan) {
                $newScreening = ScreeningKesehatan::create([
                    'id_pendaftaran' => $newPendaftaran->id_pendaftaran,
                    'id_petugas' => null,
                ]);

                foreach ($pendaftaran->screeningKesehatan->details as $detail) {
                    ScreeningKesehatanDetail::create([
                        'id_screening_kesehatan' => $newScreening->id_screening_kesehatan,
                        'id_pertanyaan_screening' => $detail->id_pertanyaan_screening,
                        'jawaban' => $detail->jawaban,
                        'keterangan_tambahan' => $detail->keterangan_tambahan,
                    ]);
                }
            }

            // 4. Hitung nomor antrian baru hari ini di unit kerja tersebut
            $count = Antrian::whereHas('pendaftaran', function ($q) use ($unitKerjaId) {
                $q->where('id_unit_kerja', $unitKerjaId);
            })
            ->whereDate('tanggal_pelayanan', $today)
            ->count();

            $noAntrian = 'A-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

            // 5. Buat Antrian Baru
            Antrian::create([
                'id_pendaftaran' => $newPendaftaran->id_pendaftaran,
                'id_petugas' => $pegawai?->id,
                'tanggal_pelayanan' => $today,
                'no_antrian' => $noAntrian,
                'status' => 'menunggu',
                'loket' => 'Pemeriksaan Kesehatan',
            ]);

            return $newPendaftaran->load(['penggunaJasa', 'unitKerja', 'pelayanan.jenisPelayananUnitKerja.jenisPelayanan', 'antrian']);
        });

        $nama = $newPendaftaran->penggunaJasa?->nama ?? 'Pengguna Jasa';
        $noAntrianBaru = $newPendaftaran->antrian?->no_antrian ?? 'Baru';

        return redirect()->back()
            ->with('success', "Nomor antrian baru {$noAntrianBaru} dan ID Pendaftaran #REG-" . str_pad($newPendaftaran->id_pendaftaran, 6, '0', STR_PAD_LEFT) . " berhasil dibuat untuk {$nama}.")
            ->with('new_pendaftaran', $newPendaftaran);
    }

    /**
     * Generate antrian sekaligus untuk semua pendaftar pada tanggal & unit kerja yang belum memiliki nomor antrian.
     */
    public function generateAll(Request $request)
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;

        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $unitKerjaId = $officerUnitKerjaId ?: $request->input('unit_kerja_id');

        if (!$unitKerjaId) {
            return redirect()->back()->with('error', 'Unit Kerja belum ditentukan.');
        }

        $pendaftarans = Pendaftaran::where('id_unit_kerja', $unitKerjaId)
            ->whereDate('tanggal_pendaftaran', $tanggal)
            ->whereDoesntHave('antrian')
            ->orderBy('tanggal_pendaftaran', 'asc')
            ->orderBy('id_pendaftaran', 'asc')
            ->get();

        if ($pendaftarans->isEmpty()) {
            return redirect()->back()->with('success', 'Semua pendaftar sudah memiliki nomor antrian.');
        }

        DB::transaction(function () use ($pendaftarans, $unitKerjaId, $tanggal, $pegawai) {
            // Hitung nomor awal
            $existingCount = Antrian::whereHas('pendaftaran', function ($q) use ($unitKerjaId) {
                $q->where('id_unit_kerja', $unitKerjaId);
            })
            ->whereDate('tanggal_pelayanan', $tanggal)
            ->count();

            $urutan = $existingCount + 1;

            foreach ($pendaftarans as $p) {
                $noAntrian = 'A-' . str_pad($urutan, 3, '0', STR_PAD_LEFT);
                Antrian::create([
                    'id_pendaftaran' => $p->id_pendaftaran,
                    'id_petugas' => $pegawai?->id,
                    'tanggal_pelayanan' => $tanggal,
                    'no_antrian' => $noAntrian,
                    'status' => 'menunggu',
                    'loket' => 'Pemeriksaan Kesehatan',
                ]);
                $urutan++;
            }
        });

        return redirect()->back()->with('success', $pendaftarans->count() . ' nomor antrian berhasil dibuat.');
    }

    /**
     * Perbarui data pengguna jasa dan pelayanan dari halaman Antrian.
     */
    public function updatePenggunaJasa(Request $request, PenggunaJasa $penggunaJasa)
    {
        $validated = $request->validate([
            'id_pendaftaran' => ['required', 'exists:pendaftaran,id_pendaftaran'],
            'no_paspor' => ['nullable', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tanggal_lahir' => ['required', 'date'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'email' => ['nullable', 'email', 'max:100'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'kewarganegaraan' => ['nullable', 'string', 'max:100'],
            'negara_tujuan' => ['nullable', 'string', 'max:100'],
            'tanggal_keberangkatan' => ['nullable', 'date'],
            'tinggi_badan' => ['nullable', 'numeric'],
            'berat_badan' => ['nullable', 'numeric'],
            'pelayanan' => ['array'],
            'pelayanan.*' => ['exists:jenis_pelayanan_unit_kerja,id_jenis_pelayanan_unit_kerja'],
        ]);

        DB::transaction(function () use ($penggunaJasa, $validated) {
            $penggunaJasa->update([
                'no_passport' => $validated['no_paspor'] ?? null,
                'nama' => $validated['nama'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'no_hp' => $validated['no_hp'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
                'email' => $validated['email'] ?? null,
                'pekerjaan' => $validated['pekerjaan'] ?? null,
                'kewarganegaraan' => $validated['kewarganegaraan'] ?? null,
                'negara_tujuan' => $validated['negara_tujuan'] ?? null,
                'tanggal_keberangkatan' => $validated['tanggal_keberangkatan'] ?? null,
                'tinggi_badan' => $validated['tinggi_badan'] ?? null,
                'berat_badan' => $validated['berat_badan'] ?? null,
            ]);

            // Sync Pelayanan
            $idPendaftaran = $validated['id_pendaftaran'];
            PenggunaJasaPelayanan::where('id_pendaftaran', $idPendaftaran)->delete();
            
            if (!empty($validated['pelayanan'])) {
                foreach ($validated['pelayanan'] as $idPelayananUk) {
                    PenggunaJasaPelayanan::create([
                        'id_pendaftaran' => $idPendaftaran,
                        'id_jenis_pelayanan_unit_kerja' => $idPelayananUk,
                    ]);
                }
            }
        });

        return redirect()->back()->with('success', 'Data Pengguna Jasa dan Pelayanan berhasil diperbarui.');
    }

    /**
     * Perbarui status pelayanan antrian (menunggu, dipanggil, sedang_dilayani, selesai).
     */
    public function updateStatus(Request $request, Antrian $antrian)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu,dipanggil,sedang_dilayani,selesai'],
            'loket' => ['nullable', 'in:pemeriksaan kesehatan,pembayaran,pengambilan icv'],
        ]);

        $antrian->update([
            'status' => $validated['status'],
            'loket' => $validated['loket'] ?? $antrian->loket,
            'id_petugas' => auth()->user()->dataPegawai?->id ?? $antrian->id_petugas,
        ]);

        // Jika status diubah menjadi dipanggil, catat juga ke tabel panggilan dengan loket yang sesuai
        if ($validated['status'] === 'dipanggil') {
            $loketName = strtolower($validated['loket'] ?? $antrian->loket ?? '');
            $loketCode = 'pemkes';
            if (str_contains($loketName, 'bayar')) {
                $loketCode = 'pembayaran';
            } elseif (str_contains($loketName, 'icv')) {
                $loketCode = 'icv';
            }

            Panggilan::updateOrCreate(
                [
                    'id_pendaftaran' => $antrian->id_pendaftaran,
                    'tanggal' => Carbon::parse($antrian->tanggal_pelayanan)->toDateString(),
                    'loket' => $loketCode,
                ],
                [
                    'nomor_antrian' => $antrian->no_antrian,
                    'nama_pengguna_jasa' => $antrian->pendaftaran?->penggunaJasa?->nama ?? 'Pengguna Jasa',
                    'status' => 1,
                ]
            );
        }

        return redirect()->back()->with('success', 'Status antrian ' . $antrian->no_antrian . ' diperbarui menjadi: ' . ucfirst(str_replace('_', ' ', $validated['status'])));
    }
}

