<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Models\JenisPelayananUnitKerja;
use App\Models\Panggilan;
use App\Models\PemeriksaanKesehatan;
use App\Models\PenggunaJasaPelayanan;
use App\Models\ScreeningKesehatanDetail;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PemeriksaanController extends Controller
{
    /**
     * Tampilkan halaman pemeriksaan kesehatan pengguna jasa dari antrian.
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $pegawai = $user->dataPegawai;
        $officerUnitKerjaId = $pegawai?->unit_kerja_id;
        $namaPetugas = $pegawai?->nama_lengkap ?? $user->nama ?? $user->name ?? 'Petugas';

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
            // Jika user tidak memiliki id_unit_kerja (admin pusat), bisa pilih unit kerja
            $allUnitKerja = UnitKerja::where('is_aktif', 1)->orderBy('nama_unit_kerja', 'asc')->get();
            $selectedUnitKerjaId = $request->input('unit_kerja_id', $allUnitKerja->first()?->id);
            $selectedUnitKerja = $selectedUnitKerjaId ? UnitKerja::find($selectedUnitKerjaId) : null;
        }

        // Ambil data antrian pengguna jasa untuk pemeriksaan kesehatan
        $antrianList = Antrian::with([
            'pendaftaran.penggunaJasa',
            'pendaftaran.unitKerja',
            'pendaftaran.pelayanan.jenisPelayananUnitKerja.jenisPelayanan',
            'pendaftaran.screeningKesehatan.details.pertanyaanScreening',
            'pendaftaran.pemeriksaanKesehatan',
            'petugas',
        ])
            ->whereDate('tanggal_pelayanan', $tanggal)
            ->when($selectedUnitKerjaId, function ($query, $ukId) {
                $query->whereHas('pendaftaran', function ($q) use ($ukId) {
                    $q->where('id_unit_kerja', $ukId);
                });
            })
            ->orderByRaw("
                CASE 
                    WHEN (dilayani_oleh IS NULL OR TRIM(dilayani_oleh) = '') 
                         AND status != 'selesai' 
                         AND NOT EXISTS (SELECT 1 FROM pemeriksaan_kesehatan pk WHERE pk.id_pendaftaran = antrian.id_pendaftaran) 
                        THEN 1
                    WHEN status != 'selesai' 
                         AND NOT EXISTS (SELECT 1 FROM pemeriksaan_kesehatan pk WHERE pk.id_pendaftaran = antrian.id_pendaftaran) 
                        THEN 2
                    ELSE 3
                END ASC
            ")
            ->orderByRaw("LENGTH(no_antrian) ASC")
            ->orderBy('no_antrian', 'asc')
            ->get();

        $antrianList->transform(function ($antrian) {
            if (!empty($antrian->dilayani_oleh) && $antrian->status !== 'selesai') {
                $antrian->status = 'sedang_dilayani';
            }
            return $antrian;
        });

        // Hitung statistik antrian pemeriksaan
        $stats = [
            'total' => $antrianList->count(),
            'menunggu' => $antrianList->where('status', 'menunggu')->count(),
            'dipanggil' => $antrianList->where('status', 'dipanggil')->count(),
            'sedang_dilayani' => $antrianList->filter(fn($a) => str_contains(strtolower($a->status), 'dilayani') || $a->status === 'sedang_dilayani')->count(),
            'selesai' => $antrianList->where('status', 'selesai')->count(),
        ];

        // Master seluruh jenis pelayanan unit kerja (Umum, Vaksinasi, Sertifikat) untuk dipilih di modal pemeriksaan kesehatan
        $pelayananUnitKerja = JenisPelayananUnitKerja::with(['jenisPelayanan'])->get();

        return Inertia::render('Pemeriksaan/Index', [
            'tanggal' => $tanggal,
            'selectedUnitKerja' => $selectedUnitKerja,
            'isUnitKerjaLocked' => (bool) $officerUnitKerjaId,
            'allUnitKerja' => $allUnitKerja,
            'antrianList' => $antrianList,
            'pelayananUnitKerja' => $pelayananUnitKerja,
            'stats' => $stats,
            'namaPetugasLogin' => $namaPetugas,
        ]);
    }

    /**
     * Tombol Pemanggilan: Saat diklik tombol panggil maka insert ke tabel panggilan.
     */
    public function panggil(Request $request, Antrian $antrian)
    {
        $namaPenggunaJasa = $antrian->pendaftaran?->penggunaJasa?->nama ?? 'Pengguna Jasa';
        $tanggal = Carbon::parse($antrian->tanggal_pelayanan)->toDateString();

        // 1. Insert ke tabel panggilan dengan loket 'pemkes' jika belum pernah dipanggil, jika sudah ada update status ke 1
        Panggilan::updateOrCreate(
            [
                'id_pendaftaran' => $antrian->id_pendaftaran,
                'tanggal' => $tanggal,
                'loket' => 'pemkes',
            ],
            [
                'nomor_antrian' => $antrian->no_antrian,
                'nama_pengguna_jasa' => $namaPenggunaJasa,
                'status' => 1,
            ]
        );

        // 2. Update status antrian menjadi dipanggil jika belum selesai
        if ($antrian->status !== 'selesai') {
            $antrian->update([
                'status' => 'dipanggil',
            ]);
        }

        return redirect()->back()->with('success', "Nomor antrian {$antrian->no_antrian} berhasil dipanggil.");
    }

    /**
     * Tombol Menandai Sedang Dilayani: update tabel antrian.dilayani_oleh (nama petugas yang klik itu).
     */
    public function layani(Request $request, Antrian $antrian)
    {
        $user = auth()->user();
        $namaPetugas = $user->dataPegawai?->nama_lengkap ?? $user->nama ?? $user->name ?? 'Petugas';
        $namaPenggunaJasa = $antrian->pendaftaran?->penggunaJasa?->nama ?? 'Pengguna Jasa';

        // Update antrian: dilayani_oleh diisi nama petugas yang klik
        $antrian->update([
            'status' => 'sedang_dilayani',
            'dilayani_oleh' => $namaPetugas,
            'id_petugas' => $user->dataPegawai?->id ?? $antrian->id_petugas,
        ]);

        return redirect()->back()->with('success', "Pengguna jasa {$namaPenggunaJasa} ({$antrian->no_antrian}) kini dilayani oleh {$namaPetugas}.");
    }

    /**
     * Simpan hasil pemeriksaan kesehatan dan tandai pelayanan selesai.
     */
    public function selesai(Request $request, Antrian $antrian)
    {
        $validated = $request->validate([
            'hasil_pemeriksaan' => ['required', 'in:disetujui,ditunda,ditolak'],
            'catatan_petugas' => ['nullable', 'string', 'max:1000'],
            'sistol' => ['required', 'integer', 'min:30', 'max:300'],
            'diastol' => ['required', 'integer', 'min:20', 'max:200'],
            'suhu' => ['required', 'numeric', 'min:30', 'max:45'],
            'heartrate' => ['required', 'integer', 'min:30', 'max:250'],
            'pelayanan_ids' => ['nullable', 'array'],
            'pelayanan_ids.*' => ['integer'],
            'screening_details' => ['nullable', 'array'],
            'screening_details.*.id_screening_kesehatan_detail' => ['required', 'integer'],
            'screening_details.*.jawaban' => ['required', 'in:0,1'],
            'screening_details.*.keterangan_tambahan' => ['nullable', 'string', 'max:255'],
        ], [
            'hasil_pemeriksaan.required' => 'Keputusan pemeriksaan kesehatan (Disetujui/Ditunda/Ditolak) wajib dipilih.',
            'hasil_pemeriksaan.in' => 'Keputusan pemeriksaan tidak valid.',
            'sistol.required' => 'Tekanan darah sistol wajib diisi.',
            'sistol.integer' => 'Tekanan darah sistol harus berupa angka.',
            'sistol.min' => 'Tekanan darah sistol minimal 30 mmHg.',
            'sistol.max' => 'Tekanan darah sistol maksimal 300 mmHg.',
            'diastol.required' => 'Tekanan darah diastol wajib diisi.',
            'diastol.integer' => 'Tekanan darah diastol harus berupa angka.',
            'diastol.min' => 'Tekanan darah diastol minimal 20 mmHg.',
            'diastol.max' => 'Tekanan darah diastol maksimal 200 mmHg.',
            'suhu.required' => 'Suhu tubuh wajib diisi.',
            'suhu.numeric' => 'Suhu tubuh harus berupa angka.',
            'suhu.min' => 'Suhu tubuh minimal 30°C.',
            'suhu.max' => 'Suhu tubuh maksimal 45°C.',
            'heartrate.required' => 'Heart rate / nadi wajib diisi.',
            'heartrate.integer' => 'Heart rate / nadi harus berupa angka.',
            'heartrate.min' => 'Heart rate / nadi minimal 30 bpm.',
            'heartrate.max' => 'Heart rate / nadi maksimal 250 bpm.',
        ]);

        if ($request->input('hasil_pemeriksaan') === 'disetujui') {
            if (!$request->has('pelayanan_ids') || !is_array($request->input('pelayanan_ids')) || count($request->input('pelayanan_ids')) === 0) {
                return redirect()->back()->withErrors([
                    'pelayanan_ids' => 'Pilih minimal satu jenis pelayanan vaksinasi yang disetujui.',
                ]);
            }
        }

        $user = auth()->user();
        $namaPetugas = $user->dataPegawai?->nama_lengkap ?? $user->nama ?? $user->name ?? 'Petugas';
        $pendaftaran = $antrian->pendaftaran;

        DB::transaction(function () use ($validated, $antrian, $pendaftaran, $user, $namaPetugas, $request) {
            // 1. Simpan / update ke tabel pemeriksaan_kesehatan
            PemeriksaanKesehatan::updateOrCreate(
                ['id_pendaftaran' => $antrian->id_pendaftaran],
                [
                    'hasil_pemeriksaan' => $validated['hasil_pemeriksaan'],
                    'catatan_petugas' => $validated['catatan_petugas'] ?? null,
                    'tanggal_pemeriksaan' => Carbon::now(),
                    'nama_dokter' => $namaPetugas,
                    'id_petugas' => $user->dataPegawai?->id ?? $antrian->id_petugas,
                    'sistol' => $validated['sistol'] ?? null,
                    'diastol' => $validated['diastol'] ?? null,
                    'suhu' => $validated['suhu'] ?? null,
                    'heartrate' => $validated['heartrate'] ?? null,
                ]
            );

            // 2. Update pilihan jenis pelayanan vaksinasi jika dikirimkan oleh petugas
            if ($request->has('pelayanan_ids') && is_array($request->input('pelayanan_ids'))) {
                PenggunaJasaPelayanan::where('id_pendaftaran', $antrian->id_pendaftaran)->delete();

                foreach ($request->input('pelayanan_ids') as $pelayananId) {
                    PenggunaJasaPelayanan::create([
                        'id_pendaftaran' => $antrian->id_pendaftaran,
                        'id_jenis_pelayanan_unit_kerja' => $pelayananId,
                    ]);
                }

                // Sinkronisasi dengan billing jika billing sudah pernah dibuat tapi belum dibayar
                if ($pendaftaran && $pendaftaran->billing && $pendaftaran->billing->status_pembayaran === 'belum_dibayar') {
                    $newPelayananList = PenggunaJasaPelayanan::with('jenisPelayananUnitKerja.jenisPelayanan')
                        ->where('id_pendaftaran', $antrian->id_pendaftaran)
                        ->get();
                    $items = [];
                    $totalBiaya = 0;
                    foreach ($newPelayananList as $pel) {
                        $jp = $pel->jenisPelayananUnitKerja?->jenisPelayanan;
                        if ($jp) {
                            $biaya = (float) $jp->biaya_pelayanan;
                            $items[] = [
                                'id_jenis_pelayanan' => $jp->id_jenis_pelayanan,
                                'nama_pelayanan' => $jp->nama_pelayanan,
                                'biaya' => $biaya,
                                'qty' => 1,
                                'subtotal' => $biaya,
                            ];
                            $totalBiaya += $biaya;
                        }
                    }
                    if (!empty($items)) {
                        $pendaftaran->billing->update([
                            'items' => $items,
                            'total_biaya' => $totalBiaya,
                        ]);
                    }
                }
            }

            // 3. Update hasil konfirmasi ulang screening jika ada
            if (!empty($validated['screening_details'])) {
                foreach ($validated['screening_details'] as $sd) {
                    ScreeningKesehatanDetail::where('id_screening_kesehatan_detail', $sd['id_screening_kesehatan_detail'])
                        ->update([
                            'jawaban' => $sd['jawaban'],
                            'keterangan_tambahan' => $sd['keterangan_tambahan'] ?? null,
                        ]);
                }
            }

            // 4. Update status antrian menjadi selesai
            $antrian->update([
                'status' => 'selesai',
                'dilayani_oleh' => $antrian->dilayani_oleh ?: $namaPetugas,
                'id_petugas' => $user->dataPegawai?->id ?? $antrian->id_petugas,
            ]);
        });

        $namaPenggunaJasa = $pendaftaran?->penggunaJasa?->nama ?? 'Pengguna Jasa';
        $label = match ($validated['hasil_pemeriksaan']) {
            'disetujui' => 'Disetujui',
            'ditunda' => 'Ditunda',
            'ditolak' => 'Ditolak',
            default => ucfirst($validated['hasil_pemeriksaan']),
        };

        return redirect()->back()->with('success', "Pemeriksaan kesehatan untuk antrian {$antrian->no_antrian} ({$namaPenggunaJasa}) selesai. Keputusan: {$label}.");
    }
}
