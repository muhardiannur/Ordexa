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

// Halaman Customer: sidik isi diperiksa tiap 5 detik, dimuat ulang hanya bila berubah (KT-126).
Alpine.data('pantau', ({ url, versi }) => ({
    pengatur: null,
    berhenti: false,
    diperbarui: false,

    init() {
        // Penanda sekali pakai sesudah muat ulang otomatis, untuk pemberitahuan di keranjang dan checkout.
        this.diperbarui = sessionStorage.getItem('ordexa.diperbarui') === window.location.pathname;
        sessionStorage.removeItem('ordexa.diperbarui');
        this.tunggu();
    },

    // Selama form dikirim, halaman tidak boleh dimuat ulang.
    hentikan() {
        this.berhenti = true;
        clearTimeout(this.pengatur);
    },

    // Dilanjutkan bila halaman dibuka lagi lewat tombol kembali.
    lanjutkan() {
        if (! this.berhenti) return;
        this.berhenti = false;
        this.tunggu();
    },

    // Ditunda selama lembar terbuka atau pelanggan sedang mengetik.
    sibuk() {
        return document.querySelector('dialog[open]') !== null
            || document.activeElement?.matches('input:not([type=radio]):not([type=checkbox]), textarea, select');
    },

    tunggu() {
        this.pengatur = setTimeout(async () => {
            try {
                if (! document.hidden) {
                    // Ditandai sebagai permintaan latar supaya tidak dianggap halaman sebelumnya.
                    const balasan = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    const berubah = balasan.ok && (await balasan.json()).versi !== versi;

                    if (this.berhenti) return;

                    if (berubah && ! this.sibuk()) {
                        sessionStorage.setItem('ordexa.diperbarui', window.location.pathname);
                        window.dispatchEvent(new CustomEvent('sebelum-muat-ulang'));

                        return window.location.reload();
                    }
                }
            } catch {}
            if (! this.berhenti) this.tunggu();
        }, 5000);
    },

    destroy() {
        clearTimeout(this.pengatur);
    },
}));

window.Alpine = Alpine;

Alpine.start();
