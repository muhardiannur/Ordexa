<?php

namespace App\Support;

use Illuminate\Http\Request;

// Menentukan kapan isi halaman dianimasikan saat dimuat.
class GerakHalaman
{
    // Hanya saat datang dari menu lain. Sesudah simpan, saring, ganti halaman, atau buka tutup drawer, isi diam supaya tidak berkedip.
    public static function perlu(Request $request): bool
    {
        $asal = (string) $request->headers->get('referer');

        if ($asal === '' || parse_url($asal, PHP_URL_HOST) !== $request->getHost()) {
            return true;
        }

        // Alamat asal dibuang folder dasarnya, supaya sama saat aplikasi dipasang di subfolder.
        $jalur = (string) parse_url($asal, PHP_URL_PATH);
        $dasar = $request->getBaseUrl();

        if ($dasar !== '' && str_starts_with($jalur, $dasar)) {
            $jalur = substr($jalur, strlen($dasar));
        }

        return self::bagian($jalur) !== self::bagian($request->getPathInfo());
    }

    // Dua segmen pertama alamat mewakili satu menu, misalnya "dashboard/menu".
    private static function bagian(string $jalur): string
    {
        return implode('/', array_slice(explode('/', trim($jalur, '/')), 0, 2));
    }
}
