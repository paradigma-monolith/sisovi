<?php

namespace App\Http\Controllers;

use App\Models\PertanyaanScreening;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PertanyaanScreeningController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $kategori = $request->input('kategori', 'umum');
        if (! in_array($kategori, ['umum', 'tbc', 'wus', 'semua'])) {
            $kategori = 'umum';
        }

        $query = PertanyaanScreening::query();

        if ($kategori !== 'semua') {
            $query->where('kategori', $kategori);
        }

        $items = $query->orderBy('kategori', 'asc')
            ->orderBy('no_urut', 'asc')
            ->get();

        // Hitung total pertanyaan per kategori
        $counts = [
            'semua' => PertanyaanScreening::count(),
            'umum' => PertanyaanScreening::where('kategori', 'umum')->count(),
            'tbc' => PertanyaanScreening::where('kategori', 'tbc')->count(),
            'wus' => PertanyaanScreening::where('kategori', 'wus')->count(),
        ];

        return Inertia::render('PertanyaanScreening/Index', [
            'items' => $items,
            'kategori' => $kategori,
            'counts' => $counts,
        ]);
    }

    /**
     * Store a newly created resource in storage (supports single and multiple insert).
     */
    public function store(Request $request): RedirectResponse
    {
        $authId = Auth::id();

        // 1. Multiple Insert
        if ($request->has('items') && is_array($request->input('items'))) {
            $validated = $request->validate([
                'items' => ['required', 'array', 'min:1'],
                'items.*.pertanyaan' => ['required', 'string'],
                'items.*.kategori' => ['required', 'in:umum,tbc,wus'],
                'items.*.is_required' => ['nullable', 'boolean'],
                'items.*.is_active' => ['nullable', 'boolean'],
            ], [
                'items.min' => 'Minimal harus mengisi 1 pertanyaan.',
                'items.*.pertanyaan.required' => 'Teks pertanyaan wajib diisi.',
                'items.*.kategori.required' => 'Kategori pertanyaan wajib dipilih.',
            ]);

            DB::transaction(function () use ($validated, $authId) {
                // Kelompokkan per kategori agar no_urut selalu berurutan sesuai kategori masing-masing
                $grouped = collect($validated['items'])->groupBy('kategori');

                foreach ($grouped as $kategori => $groupItems) {
                    $maxNoUrut = PertanyaanScreening::where('kategori', $kategori)->max('no_urut') ?? 0;

                    foreach ($groupItems as $item) {
                        $maxNoUrut++;
                        PertanyaanScreening::create([
                            'kategori' => $kategori,
                            'no_urut' => $maxNoUrut,
                            'pertanyaan' => $item['pertanyaan'],
                            'is_required' => $item['is_required'] ?? true,
                            'is_active' => $item['is_active'] ?? true,
                            'created_by' => $authId,
                        ]);
                    }
                }
            });

            $count = count($validated['items']);
            return redirect()->back()->with('success', "{$count} pertanyaan screening berhasil ditambahkan.");
        }

        // 2. Single Insert
        $validated = $request->validate([
            'pertanyaan' => ['required', 'string'],
            'kategori' => ['required', 'in:umum,tbc,wus'],
            'is_required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'pertanyaan.required' => 'Teks pertanyaan wajib diisi.',
            'kategori.required' => 'Kategori pertanyaan wajib dipilih.',
        ]);

        $maxNoUrut = PertanyaanScreening::where('kategori', $validated['kategori'])->max('no_urut') ?? 0;

        PertanyaanScreening::create([
            'kategori' => $validated['kategori'],
            'no_urut' => $maxNoUrut + 1,
            'pertanyaan' => $validated['pertanyaan'],
            'is_required' => $validated['is_required'] ?? true,
            'is_active' => $validated['is_active'] ?? true,
            'created_by' => $authId,
        ]);

        return redirect()->back()->with('success', 'Pertanyaan screening berhasil ditambahkan.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PertanyaanScreening $pertanyaanScreening): RedirectResponse
    {
        $validated = $request->validate([
            'pertanyaan' => ['required', 'string'],
            'kategori' => ['required', 'in:umum,tbc,wus'],
            'is_required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'pertanyaan.required' => 'Teks pertanyaan wajib diisi.',
            'kategori.required' => 'Kategori pertanyaan wajib dipilih.',
        ]);

        $validated['updated_by'] = Auth::id();

        // Jika kategori berubah, pindahkan ke nomor urut terakhir pada kategori baru
        if ($validated['kategori'] !== $pertanyaanScreening->kategori) {
            $oldKategori = $pertanyaanScreening->kategori;
            $maxNoUrut = PertanyaanScreening::where('kategori', $validated['kategori'])->max('no_urut') ?? 0;
            $validated['no_urut'] = $maxNoUrut + 1;

            $pertanyaanScreening->update($validated);

            // Re-order kategori lama
            $this->resequenceCategory($oldKategori);
        } else {
            $pertanyaanScreening->update($validated);
        }

        return redirect()->back()->with('success', 'Pertanyaan screening berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PertanyaanScreening $pertanyaanScreening): RedirectResponse
    {
        $kategori = $pertanyaanScreening->kategori;
        $pertanyaanScreening->delete();

        // Urutkan ulang sisa pertanyaan dalam kategori ini agar tidak bolong
        $this->resequenceCategory($kategori);

        return redirect()->back()->with('success', 'Pertanyaan screening berhasil dihapus.');
    }

    /**
     * Reorder questions based on drag and drop.
     */
    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_pertanyaan_screening' => ['required', 'exists:pertanyaan_screening,id_pertanyaan_screening'],
            'items.*.no_urut' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['items'] as $item) {
                PertanyaanScreening::where('id_pertanyaan_screening', $item['id_pertanyaan_screening'])
                    ->update([
                        'no_urut' => $item['no_urut'],
                        'updated_by' => Auth::id(),
                    ]);
            }
        });

        return redirect()->back()->with('success', 'Urutan nomor pertanyaan screening berhasil diperbarui.');
    }

    /**
     * Bantu menata ulang no_urut 1, 2, 3... berurutan dalam satu kategori.
     */
    protected function resequenceCategory(string $kategori): void
    {
        $rows = PertanyaanScreening::where('kategori', $kategori)->orderBy('no_urut', 'asc')->get();
        foreach ($rows as $index => $row) {
            $row->update(['no_urut' => $index + 1]);
        }
    }
}

