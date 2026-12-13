import './bootstrap';
import Alpine from 'alpinejs';

// Lebar scrollbar dicatat saat tidak ada dialog, dipakai base.css supaya halaman tidak bergeser.
const catatLebarGulir = () => {
    if (document.querySelector('dialog:modal')) return;
    document.documentElement.style.setProperty('--lebar-gulir', `${window.innerWidth - document.documentElement.clientWidth}px`);
};
catatLebarGulir();
new ResizeObserver(catatLebarGulir).observe(document.body);

// Pencarian langsung: daftar ikut tersaring saat mengetik, tanpa Enter dan tanpa memuat ulang halaman.
let tunda;
let permintaan;

// Ambil halaman dengan kata kunci baru, lalu ganti hanya bagian hasilnya supaya kursor tetap di kotak pencarian.
const cariLangsung = async (form) => {
    const alamat = new URL(form.action);
    alamat.search = new URLSearchParams([...new FormData(form)].filter(([, nilai]) => nilai !== '')).toString();
    // Jawaban kata kunci lama dibatalkan supaya tidak menimpa yang baru.
    permintaan?.abort();
    permintaan = new AbortController();

    try {
        const respons = await fetch(alamat, { signal: permintaan.signal, credentials: 'same-origin' });
        const halaman = new DOMParser().parseFromString(await respons.text(), 'text/html');
        let terganti = 0;

        document.querySelectorAll('[data-hasil-cari]').forEach((bagian) => {
            const baru = halaman.querySelector(`[data-hasil-cari="${bagian.dataset.hasilCari}"]`);
            if (baru) {
                bagian.innerHTML = baru.innerHTML;
                terganti++;
            }
        });

        // Tidak ada bagian hasil (misalnya sesi habis): muat ulang seperti biasa.
        if (terganti === 0) form.submit();
        else history.replaceState(history.state, '', alamat);
    } catch (galat) {
        if (galat.name !== 'AbortError') form.submit();
    }
};

document.addEventListener('input', (e) => {
    if (! e.target.matches('[data-cari-langsung]')) return;
    clearTimeout(tunda);
    // Tunggu berhenti mengetik sebentar supaya tidak meminta data di tiap huruf.
    tunda = setTimeout(() => cariLangsung(e.target.form), 300);
});

window.Alpine = Alpine;

Alpine.start();
