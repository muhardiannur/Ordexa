{{-- T-02 banner B-03 (gagal terkirim) dan peringatan koneksi POS. Ikut diperbarui otomatis bersama tabel. --}}
@if ($bannerGagal)
    {{-- B-03: hilang sendiri saat tidak ada lagi pesanan Gagal. --}}
    <x-feedback.banner color="error" :action-label="$bannerGagal['actionLabel']" :action-href="$bannerGagal['actionHref']">{{ $bannerGagal['message'] }}</x-feedback.banner>
@endif
@if ($koneksiGagal && $bannerGagal)
    {{-- teks sendiri: tidak ada di Figma. Kirim ulang akan ditolak sampai kredensial diperbaiki di T-04. --}}
    <x-feedback.banner color="warning" action-label="Buka Pengaturan POS" :action-href="route('pos.index')">Koneksi ke POS bermasalah. Perbaiki dulu di Pengaturan POS Kasir sebelum mengirim ulang.</x-feedback.banner>
@endif
