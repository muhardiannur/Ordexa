{{--
    T-15 Panel Notifikasi (DS/10), popover dari lonceng di top bar.
    Isi: komponen data.notification-item di slot. mark-all-action: URL form
    "Tandai semua dibaca" (POST). poll-url: alamat JSON untuk pembaruan berkala
    (isi panel, titik lonceng, bunyi pesanan baru). Panel berisi 5 notifikasi terbaru (KT-53).
--}}
@props([
    'id' => 'notification-panel',
    'markAllAction' => null,
    'pollUrl' => null,
    'count' => 0,
])

<div
    id="{{ $id }}"
    popover="auto"
    aria-label="Notifikasi"
    @if ($pollUrl)
        x-data="{
            ada: {{ $count > 0 ? 'true' : 'false' }},
            dikenal: new Set(),
            siap: false,
            // Bunyi singkat saat ada notifikasi pesanan baru; diam bila browser belum mengizinkan audio.
            bunyi() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.frequency.value = 880;
                    gain.gain.setValueAtTime(0.15, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
                    osc.connect(gain).connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.4);
                } catch (e) {}
            },
            // Ambil notifikasi terbaru; TBD: KT-52 interval polling.
            async cek() {
                if (document.hidden) return;
                try {
                    const res = await fetch(@js($pollUrl), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) return;
                    const data = await res.json();
                    const baru = data.notifikasi.filter((n) => !n.dibaca && n.jenis === 'pesanan_baru' && !this.dikenal.has(n.id));
                    data.notifikasi.forEach((n) => this.dikenal.add(n.id));
                    if (this.siap && baru.length) this.bunyi();
                    this.siap = true;
                    this.ada = data.notifikasi.length > 0;
                    this.$refs.daftar.innerHTML = data.html;
                    document.querySelectorAll('[data-titik-notifikasi]').forEach((el) => el.classList.toggle('hidden', data.belum_dibaca === 0));
                } catch (e) {}
            },
        }"
        x-init="cek(); setInterval(() => cek(), 10000)"
    @endif
    {{ $attributes->class('fixed inset-auto top-15 right-4 left-4 m-0 overflow-hidden rounded-lg border border-border-default bg-bg-surface text-left shadow-md sm:left-auto sm:w-notification-panel-width lg:right-page-padding') }}
>
    {{-- Judul dan tandai semua dibaca. --}}
    <div class="flex items-center justify-between gap-3 border-b border-border-default px-5 py-3.5">
        <h2 class="text-body-strong text-text-primary">Notifikasi</h2>
        @if ($markAllAction)
            <form method="POST" action="{{ $markAllAction }}" @if ($pollUrl) :hidden="!ada" @endif @if ($count === 0 || ! $slot->hasActualContent()) hidden @endif>
                @csrf
                <button type="submit" class="rounded-sm text-caption text-text-secondary hover:text-text-primary hover:underline">Tandai semua dibaca</button>
            </form>
        @endif
    </div>

    {{-- Daftar notifikasi. Kosong: empty state (teks dari Figma "Notifikasi (belum ada)"). --}}
    <div x-ref="daftar" class="max-h-96 overflow-y-auto">{{ $slot }}</div>
    <div @if ($pollUrl) :hidden="ada" @endif @if ($slot->hasActualContent()) hidden @endif>
        <x-feedback.empty-state
            placement="card"
            icon="bell"
            title="Belum ada notifikasi"
            description="Pesanan baru dan status POS akan muncul di sini."
        />
    </div>
</div>
