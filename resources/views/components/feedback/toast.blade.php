{{--
    DS/07 Toast. Dirender sekali oleh layout dari session('toast'); halaman tidak memanggilnya.
    Aksi di browser (misalnya salin tautan) cukup: $dispatch('toast', { variant, message }).
    Hilang sendiri setelah 3000 ms (token duration/toast); pesan lebih dari 60 huruf 6000 ms
    (token duration/toast-long) supaya sempat dibaca.
    bottom: dasbor di kanan bawah, dipakai selama banner setup tampil di atas halaman.
    Di Customer ada latar gelap di belakangnya; mengetuk latar menutup pemberitahuan.
--}}
@props([
    'variant' => 'success',
    'message' => null,
    'platform' => 'dashboard',
    'bottom' => false,
    'duration' => 3000,
    'longDuration' => 6000,
])

<div
    x-data="{
        tampil: false,
        jenis: @js($variant),
        pesan: @js((string) $message),
        pengatur: null,

        // Tampilkan toast dan atur hitungan mundur untuk menutupnya.
        buka(jenis, pesan) {
            this.jenis = jenis || 'success';
            this.pesan = pesan;
            this.tampil = true;
            clearTimeout(this.pengatur);
            const lama = String(pesan ?? '').length > 60 ? @js((int) $longDuration) : @js((int) $duration);
            this.pengatur = setTimeout(() => (this.tampil = false), lama);
        },
    }"
    x-init="if (pesan) $nextTick(() => buka(jenis, pesan))"
    x-on:toast.window="buka($event.detail.variant, $event.detail.message)"
    class="contents"
>
    {{-- Latar gelap, hanya di Customer. --}}
    @if ($platform === 'customer')
        <x-overlay.scrim x-show="tampil" x-cloak x-transition.opacity x-on:click="tampil = false" class="fixed! z-50" />
    @endif

    {{-- Letak toast di layar. --}}
    <div
        aria-live="polite"
        {{ $attributes->class([
            'pointer-events-none fixed z-50',
            'right-4 left-4 sm:right-8 sm:left-auto sm:w-toast-width' => $platform !== 'customer',
            'top-20' => $platform !== 'customer' && ! $bottom,
            'bottom-4 sm:bottom-8' => $platform !== 'customer' && $bottom,
            'top-4 left-1/2 w-full max-w-customer-max-width -translate-x-1/2 px-5' => $platform === 'customer',
        ]) }}
    >
        {{-- Kotak toast, warnanya mengikuti jenis. --}}
        <div
            x-show="tampil"
            x-cloak
            x-transition.opacity
            class="pointer-events-auto flex min-h-14 items-center gap-3 rounded-lg border px-4 py-2 shadow-lg"
            x-bind:class="{
                'border-success-border bg-success-subtle': jenis === 'success',
                'border-error-border bg-error-subtle': jenis === 'error',
                'border-warning-border bg-warning-subtle': jenis === 'warning',
                'border-info-border bg-info-subtle': jenis === 'info',
            }"
        >
            <span
                class="flex size-5 shrink-0 items-center justify-center rounded-full text-caption-strong text-text-on-primary"
                x-bind:class="{
                    'bg-success-strong': jenis === 'success',
                    'bg-error-strong': jenis === 'error',
                    'bg-warning-strong': jenis === 'warning',
                    'bg-info-strong': jenis === 'info',
                }"
                aria-hidden="true"
            >
                <span x-show="jenis === 'success'" class="contents"><x-icon name="check" :size="12" /></span>
                <span x-show="jenis === 'error'" class="contents"><x-icon name="x" :size="12" /></span>
                <span x-show="jenis === 'warning'">!</span>
                <span x-show="jenis === 'info'">i</span>
            </span>
            {{-- Isi pesan. --}}
            <p class="min-w-0 flex-1 text-label text-text-primary" x-text="pesan"></p>
        </div>
    </div>
</div>
