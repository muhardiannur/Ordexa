{{--
    Email aktivasi akun (AKN-1), dikirim setelah webhook pembayaran P-03 sukses.
    Data: ownerName, businessName, email, url (dasbor; belum masuk akan diarahkan ke P-04).
    Mailable (backend): ->subject('Akun Ordexa kamu sudah aktif')->markdown('emails.activation').
    teks sendiri: tidak ada di Figma (mengikuti teks P-03 Pembayaran Berhasil).
    Isi sengaja tanpa indentasi: baris menjorok dibaca Markdown sebagai blok kode.
--}}
<x-mail::message>
# Pembayaran berhasil

Halo {{ $ownerName }},

Akun {{ $businessName }} sudah aktif. Lanjutkan setup usaha supaya siap menerima pesanan.

<x-mail::button :url="$url">
Mulai Setup Usaha
</x-mail::button>

Masuk memakai email {{ $email }} dan kata sandi yang kamu buat saat mendaftar.
</x-mail::message>
