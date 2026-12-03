<?php

namespace App\Http\Controllers;

use App\Models\Petugas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PetugasController extends Controller
{
    /**
     * Upload / Update foto profil petugas.
     */
    public function updateFoto(Request $request): RedirectResponse
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'foto.required' => 'Pilih file foto profil terlebih dahulu.',
            'foto.image' => 'File yang diunggah harus berupa gambar.',
            'foto.mimes' => 'Format foto harus berupa JPEG, PNG, JPG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal adalah 2MB.',
        ]);

        $user = auth()->user();
        $pegawai = $user->dataPegawai;

        // Cari data petugas di tabel petugas
        $petugas = Petugas::firstOrNew(['user_id' => $user->id]);

        // Hapus foto lama jika ada di storage public
        if ($petugas->foto_profil && Storage::disk('public')->exists($petugas->foto_profil)) {
            Storage::disk('public')->delete($petugas->foto_profil);
        }

        // Simpan foto baru ke folder 'petugas'
        $path = $request->file('foto')->store('petugas', 'public');

        $petugas->pegawai_id = $pegawai?->id;
        $petugas->nip = $pegawai?->nip ?? $user->username;
        $petugas->nama = $user->name;
        $petugas->foto_profil = $path;
        $petugas->save();

        return redirect()->back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil petugas dan kembali ke avatar inisial default.
     */
    public function hapusFoto(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $petugas = Petugas::where('user_id', $user->id)->first();

        if ($petugas) {
            if ($petugas->foto_profil && Storage::disk('public')->exists($petugas->foto_profil)) {
                Storage::disk('public')->delete($petugas->foto_profil);
            }
            $petugas->foto_profil = null;
            $petugas->save();
        }

        return redirect()->back()->with('success', 'Foto profil berhasil dihapus.');
    }
}

