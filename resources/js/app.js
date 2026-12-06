import './bootstrap';
import Alpine from 'alpinejs';

// Lebar scrollbar dicatat saat tidak ada dialog, dipakai base.css supaya halaman tidak bergeser.
const catatLebarGulir = () => {
    if (document.querySelector('dialog:modal')) return;
    document.documentElement.style.setProperty('--lebar-gulir', `${window.innerWidth - document.documentElement.clientWidth}px`);
};
catatLebarGulir();
new ResizeObserver(catatLebarGulir).observe(document.body);

window.Alpine = Alpine;

Alpine.start();
