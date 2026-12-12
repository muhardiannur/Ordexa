<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * T-15 Panel Notifikasi. Hanya notifikasi milik akun yang masuk; milik akun lain tidak ditemukan.
 * Panel menampilkan 5 terbaru tanpa halaman daftar (KT-53).
 */
class NotificationController extends Controller
{
    /** Jumlah notifikasi di panel. TBD: KT-53. */
    public const DI_PANEL = 5;

    // Isi panel dan penanda belum dibaca, untuk pembaruan berkala (bunyi pesanan baru, PSN-4).
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $daftar = $user->notifications()->latest()->limit(self::DI_PANEL)->get()
            ->map(fn (DatabaseNotification $n): array => self::ringkas($n))->all();

        return response()->json([
            'belum_dibaca' => $user->unreadNotifications()->count(),
            'notifikasi' => $daftar,
            // Isi daftar siap pasang ke panel, supaya markup item hanya ada di satu tempat.
            'html' => view('owner.partials.notifikasi-daftar', ['notifikasi' => $daftar])->render(),
        ])->header('Cache-Control', 'no-store');
    }

    // Buka satu notifikasi: ditandai sudah dibaca, lalu menuju halaman terkait.
    public function open(Request $request, string $notifikasi): RedirectResponse
    {
        $n = $request->user()->notifications()->whereKey($notifikasi)->firstOrFail();
        $n->markAsRead();

        $url = (string) ($n->data['url'] ?? '');

        // Hanya alamat di dalam aplikasi; selain itu kembali ke dasbor.
        return redirect()->to(str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : route('dashboard', absolute: false));
    }

    // Tandai semua dibaca.
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->back();
    }

    // Satu notifikasi untuk panel.
    /** @return array{id: string, jenis: string, judul: string, keterangan: string, waktu: string, dibaca: bool, url: string} */
    public static function ringkas(DatabaseNotification $n): array
    {
        return [
            'id' => $n->id,
            'jenis' => (string) ($n->data['jenis'] ?? ''),
            'judul' => (string) ($n->data['judul'] ?? ''),
            'keterangan' => (string) ($n->data['keterangan'] ?? ''),
            'waktu' => $n->created_at->diffForHumans(),
            'dibaca' => $n->read_at !== null,
            'url' => route('notifications.open', ['notifikasi' => $n->id], absolute: false),
        ];
    }
}
