<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateBusinessProfileRequest;
use App\Models\Tenant;
use App\Support\Format;
use App\Support\JamOperasional;
use App\Support\SetupAwal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/** T-12 Profil Usaha. Tenant selalu diambil dari akun yang masuk, tidak pernah dari isian. */
class BusinessProfileController extends Controller
{
    // Form profil beserta tautan halaman menu.
    public function edit(Request $request): View
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $tautan = $tenant->alamatMenu();

        return view('owner.profile', [
            'namaUsaha' => $tenant->nama_usaha,
            'alamat' => $tenant->alamat,
            'logoUrl' => $tenant->logo === null ? null : asset('storage/'.$tenant->logo),
            // Alamat lengkap untuk disalin, dan versi pendek untuk ditampilkan.
            'tautan' => $tautan,
            'tautanTampil' => preg_replace('#^https?://#', '', $tautan),
            'jam' => JamOperasional::lengkapi($tenant->jam_operasional),
            'belumLengkap' => ! $tenant->profilLengkap(),
            'tersimpanPada' => $request->session()->get('profil_tersimpan'),
            'banners' => [SetupAwal::banner($request, [1])],
        ]);
    }

    // Simpan perubahan; logo lama baru dihapus setelah data baru benar-benar tersimpan.
    public function update(UpdateBusinessProfileRequest $request): RedirectResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $data = $request->validated();
        $logoLama = $tenant->logo;
        $logoBaru = null;

        if ($request->hasFile('logo')) {
            // Nama berkas dibuat acak oleh Laravel, bukan dari nama berkas asli.
            $logoBaru = $request->file('logo')->store('logos', 'public');

            if ($logoBaru === false) {
                // teks sendiri: tidak ada di Figma
                throw ValidationException::withMessages(['logo' => 'Logo gagal disimpan. Coba unggah lagi.']);
            }
        }

        try {
            // Slug sengaja tidak ikut diubah supaya QR yang sudah dicetak tetap berlaku.
            $tenant->fill([
                'nama_usaha' => $data['nama_usaha'],
                'alamat' => $data['alamat'],
                'jam_operasional' => JamOperasional::lengkapi($data['jam']),
                'logo' => $logoBaru ?? $logoLama,
            ])->save();
        } catch (Throwable $e) {
            if ($logoBaru !== null) {
                Storage::disk('public')->delete($logoBaru);
            }

            throw $e;
        }

        if ($logoBaru !== null && $logoLama !== null) {
            Storage::disk('public')->delete($logoLama);
        }

        return redirect()->to(SetupAwal::tujuan($request, 'profile.edit'))
            ->with('profil_tersimpan', Format::jam(now()))
            ->with('toast', ['variant' => 'success', 'message' => 'Profil usaha berhasil disimpan']);
    }
}
