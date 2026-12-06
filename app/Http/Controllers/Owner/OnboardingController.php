<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Support\SetupAwal;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** P-06 Setup Awal di /dashboard. Sesudah setup tuntas rute ini milik T-01 (Sprint 4). */
class OnboardingController extends Controller
{
    // Panduan lima langkah, atau halaman ringkasan bila setup sudah lama tuntas.
    public function __invoke(Request $request): View
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $sudahTuntas = $tenant->setup_selesai_pada !== null;

        // "Lihat panduan awal" di banner terakhir masih boleh membuka panduan.
        if ($sudahTuntas && ! $request->boolean('panduan')) {
            // Sementara sampai T-01 dibuat di Sprint 4.
            return view('placeholder', ['title' => 'Ringkasan']);
        }

        $status = $sudahTuntas ? array_fill(1, 5, true) : SetupAwal::status($tenant);

        if (! $sudahTuntas) {
            SetupAwal::catatBilaTuntas($tenant, $status);
        }

        $selesai = count(array_filter($status));

        return view('owner.onboarding', [
            'sapaan' => Str::before(trim((string) $request->user()->nama).' ', ' '),
            'namaUsaha' => $tenant->nama_usaha,
            'jumlahSelesai' => $selesai,
            'persen' => $selesai * 20,
            'langkah' => collect(SetupAwal::LANGKAH)->map(fn (array $l, int $n): array => [
                'nomor' => $n,
                'judul' => $l[0],
                'keterangan' => $l[1],
                'selesai' => $status[$n],
                'tombol' => $status[$n] ? 'Lihat' : $l[2],
                // Langkah yang sudah selesai dibuka tanpa banner setup.
                'url' => $status[$n] ? route($l[3]) : SetupAwal::alamat($n),
            ])->values()->all(),
        ]);
    }
}
