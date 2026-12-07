{{--
    DS/11 Panel QRIS (C-05 dan modal QRIS langganan).
    time: hitung mundur awal "14:52"; time-binding: ekspresi Alpine dari komponen induk.
    svg dari app/Services/QrCode (lihat x-data.qr-code). rows: [['label', 'value', 'mono' => bool]].
    copy-url: alat uji sandbox. Bila diisi, klik gambar QR menyalin alamat itu (untuk Midtrans QRIS
    Simulator) tanpa tombol tambahan. Kosong di Midtrans asli, jadi QR hanya gambar biasa.
--}}
@props([
    'countdownLabel' => 'Selesaikan pembayaran dalam',
    'time',
    'timeBinding' => null,
    'svg' => null,
    'recipient',
    'rows' => [],
    'steps' => [],
    'copyUrl' => null,
])

<div {{ $attributes->class('flex w-full flex-col items-center gap-5') }}>
    {{-- Hitung mundur. --}}
    <div class="flex flex-col items-center gap-1">
        <p class="text-body-sm text-text-secondary">{{ $countdownLabel }}</p>
        <p class="text-h1 text-text-primary tabular-nums" role="timer" @if ($timeBinding) x-text="{{ $timeBinding }}" @endif>{{ $time }}</p>
    </div>

    <div
        class="flex w-full max-w-87.5 flex-col items-center gap-3 rounded-xl border border-border-default bg-bg-surface p-4"
        @if ($copyUrl)
            x-data="{
                // Salin alamat QR tanpa pemberitahuan; cara lama dipakai bila browser menolak clipboard (misalnya tanpa HTTPS).
                async salin() {
                    try {
                        await navigator.clipboard.writeText(@js($copyUrl));
                    } catch (e) {
                        this.$refs.salinan.select();
                        document.execCommand('copy');
                    }
                },
            }"
        @endif
    >
        {{-- Logo QRIS supaya pembayar langsung tahu ini kode QRIS. --}}
        <img src="{{ asset('images/logo-qris.png') }}" alt="QRIS, QR Code Standar Pembayaran Nasional" width="640" height="103" class="h-8 w-auto max-w-full object-contain">

        {{-- Jarak putih di sekeliling QR supaya mudah dipindai. --}}
        <div class="flex w-full max-w-qr-fit items-center justify-center bg-bg-surface p-5" @if ($copyUrl) x-on:click="salin()" data-salin-qr @endif>
            <x-data.qr-code :svg="$svg" label="Kode QR pembayaran" fluid />
        </div>

        <p class="text-caption text-text-secondary">{{ $recipient }}</p>

        {{-- Isian tersembunyi untuk cara salin cadangan di sandbox. --}}
        @if ($copyUrl)
            <input x-ref="salinan" type="text" value="{{ $copyUrl }}" readonly tabindex="-1" aria-hidden="true" class="sr-only">
        @endif
    </div>

    {{-- Rincian total dan referensi. --}}
    <dl class="flex w-full max-w-87.5 flex-col gap-2 rounded-lg bg-bg-surface-hover px-4 py-3">
        @foreach ($rows as $row)
            <div class="flex items-center justify-between gap-3">
                <dt class="shrink-0 text-body-sm text-text-secondary">{{ $row['label'] }}</dt>
                <dd class="min-w-0 text-right break-all text-text-primary tabular-nums {{ ($row['mono'] ?? false) ? 'text-mono' : 'text-body-sm-strong' }}">{{ $row['value'] }}</dd>
            </div>
        @endforeach
    </dl>

    {{-- Petunjuk bayar bila dikirim. --}}
    @if ($steps)
        <ol class="flex w-full max-w-87.5 list-inside list-decimal flex-col gap-1.5 text-body-sm text-text-secondary">
            @foreach ($steps as $step)
                <li>{{ $step }}</li>
            @endforeach
        </ol>
    @endif
</div>
