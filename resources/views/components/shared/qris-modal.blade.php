{{--
    Modal QRIS langganan (design.md 8.11), P-03 dan T-13. Isi: shared.qris-panel.
    Status pembayaran hanya dari server. status-url dipanggil berkala (TBD: KT-52) dan harus
    membalas JSON {"status": "menunggu" | "dibayar" | "gagal" | "kedaluwarsa"}.
    Dibayar: pindah ke success-url (server yang merender state berhasil).
    Coba Lagi: POST ke retry-action (server membuat order ID baru); slot "retryFields".
    seconds-left: sisa detik menurut server, supaya jam perangkat tidak berpengaruh.
    copy-url: hanya sandbox, diteruskan ke panel (klik QR menyalin alamatnya).
--}}
@props([
    'name',
    'subtitle',
    'secondsLeft',
    'svg' => null,
    'total',
    'reference',
    'status' => 'menunggu',
    'statusUrl' => null,
    'successUrl' => null,
    'retryAction' => null,
    'show' => false,
    'interval' => 5000,
    'copyUrl' => null,
])

@php
    $successUrl ??= url()->current();
    $secondsLeft = max(0, (int) $secondsLeft);
    $time = \App\Support\Format::hitungMundur($secondsLeft);
    // Sisa waktu sudah habis saat halaman dibuka: langsung tampilkan kedaluwarsa.
    $status = $status === 'menunggu' && $secondsLeft === 0 ? 'kedaluwarsa' : $status;
    $isFailed = in_array($status, ['gagal', 'kedaluwarsa'], true);
@endphp

<x-overlay.modal :name="$name" title="Bayar Langganan" :description="$subtitle" :size="600" :show="$show">
    <div
        x-data="{
            status: @js($status),
            waktu: @js($time),
            tenggat: null,
            pewaktu: null,
            pemeriksa: null,
            aktif: false,
            galat: 0,

            // Mulai hitung mundur dan pengecekan status.
            mulai() {
                this.berhenti();
                this.aktif = true;
                this.tenggat ??= Date.now() + @js($secondsLeft) * 1000;
                this.detak();
                this.pewaktu = setInterval(() => this.detak(), 1000);
                this.jadwalkan();
            },

            // Hentikan keduanya saat modal ditutup atau sudah ada hasil.
            berhenti() {
                this.aktif = false;
                clearInterval(this.pewaktu);
                clearTimeout(this.pemeriksa);
            },

            // Perbarui sisa waktu tiap detik.
            detak() {
                const sisa = Math.max(0, Math.ceil((this.tenggat - Date.now()) / 1000));
                this.waktu = String(Math.floor(sisa / 60)).padStart(2, '0') + ':' + String(sisa % 60).padStart(2, '0');
                {{-- Waktu habis: QR disembunyikan, pengecekan tetap jalan bila pembayaran terlambat masuk. --}}
                if (sisa === 0 && this.status === 'menunggu') this.status = 'kedaluwarsa';
            },

            // Atur kapan status dicek lagi.
            jadwalkan() {
                const url = @js($statusUrl);
                clearTimeout(this.pemeriksa);
                if (url && this.aktif) this.pemeriksa = setTimeout(() => this.periksa(url), @js((int) $interval));
            },

            // Tanya status ke server; kalau lunas langsung pindah halaman.
            async periksa(url) {
                try {
                    const balasan = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (! balasan.ok) throw new Error(balasan.status);
                    const data = await balasan.json();
                    if (! this.aktif) return;
                    this.galat = 0;
                    if (data.status === 'dibayar') {
                        this.status = 'dibayar';
                        this.berhenti();
                        window.location.assign(@js($successUrl));
                        return;
                    }
                    if (data.status === 'gagal' || data.status === 'kedaluwarsa') {
                        this.status = data.status;
                        this.berhenti();
                        return;
                    }
                } catch {
                    this.galat++;
                }
                this.jadwalkan();
            },
        }"
        x-init="
            $el.closest('dialog').addEventListener('close', () => berhenti());
            if (@js((bool) $show)) mulai();
        "
        x-on:open-modal.window="if ($event.detail === @js($name) && ! aktif) mulai()"
        class="flex flex-col items-center gap-5"
    >
        {{-- QR dan hitung mundur selama menunggu. --}}
        <div x-show="status === 'menunggu' || status === 'dibayar'" @if ($isFailed) x-cloak @endif class="flex w-full flex-col items-center gap-5">
            <x-shared.qris-panel
                countdown-label="Selesaikan dalam"
                :time="$time"
                time-binding="waktu"
                :svg="$svg"
                recipient="a.n. Ordexa"
                :copy-url="$copyUrl"
                :rows="[
                    ['label' => 'Total', 'value' => \App\Support\Format::rupiah($total)],
                    ['label' => 'Kode referensi', 'value' => $reference, 'mono' => true],
                ]"
            />
            <p class="text-caption text-text-muted" aria-live="polite">
                <span x-show="galat < 3">Memverifikasi pembayaran…</span>
                {{-- teks sendiri: tidak ada di Figma --}}
                <span x-show="galat >= 3" x-cloak>Status belum bisa diperiksa. Kami coba lagi otomatis.</span>
            </p>
        </div>

        {{-- teks sendiri: tidak ada di Figma (gagal dan kedaluwarsa pembayaran langganan) --}}
        <div x-show="status === 'gagal'" @if ($status !== 'gagal') x-cloak @endif class="w-full">
            <x-shared.payment-result status="failed" description="Pembayaran tidak berhasil diproses. Silakan coba lagi." />
        </div>
        <div x-show="status === 'kedaluwarsa'" @if ($status !== 'kedaluwarsa') x-cloak @endif class="w-full">
            <x-shared.payment-result status="expired" description="Kode QR sudah tidak berlaku. Silakan coba lagi." />
        </div>

        {{-- Tombol tutup dan coba lagi. --}}
        <div x-show="status === 'gagal' || status === 'kedaluwarsa'" @unless ($isFailed) x-cloak @endunless class="flex w-full flex-wrap justify-end gap-3">
            <x-action.button variant="secondary" x-on:click="$el.closest('dialog').close()">Tutup</x-action.button>
            @if ($retryAction)
                <form method="POST" action="{{ $retryAction }}">
                    @csrf
                    {{ $retryFields ?? '' }}
                    <x-action.button submit-loading>Coba Lagi</x-action.button>
                </form>
            @endif
        </div>
    </div>
</x-overlay.modal>
