{{--
    DS/12 Kartu Paket Aktif (T-13). status: nilai langganan.status.
    renew-form: id form perpanjangan. "Ubah Paket" membuka modal change-modal.
--}}
@props([
    'status',
    'planName',
    'price',
    'endsAt',
    'daysLeft' => null,
    'graceEndsAt' => null,
    'note' => null,
    'renewForm',
    'changeModal',
])

@php
    use App\Enums\SubscriptionStatus;
    use App\Support\Format;

    // Kalimat masa aktif mengikuti status langganan.
    $status = $status instanceof SubscriptionStatus ? $status : SubscriptionStatus::from($status);

    $period = match ($status) {
        // Pembelian yang belum dibayar bukan "paket saat ini".
        SubscriptionStatus::Menunggu => throw new InvalidArgumentException('Kartu paket aktif tidak menerima langganan yang belum dibayar.'),
        SubscriptionStatus::Aktif => 'Aktif sampai '.Format::tanggal($endsAt).($daysLeft === null ? '' : ' · '.Format::angka($daysLeft).' hari lagi'),
        // Masa tenggang 3 hari (KT-11); tanggal batasnya dikirim backend.
        SubscriptionStatus::MasaTenggang => 'Berakhir '.Format::tanggal($endsAt).($graceEndsAt ? ' · masa tenggang sampai '.Format::tanggal($graceEndsAt) : ''),
        SubscriptionStatus::Berakhir => 'Berakhir '.Format::tanggal($endsAt).'. Dasbor dibatasi sampai langganan diperpanjang.',
    };
@endphp

<section {{ $attributes->class('flex flex-col gap-3 rounded-lg border border-border-default bg-bg-surface p-card-padding') }}>
    {{-- Label dan badge status. --}}
    <div class="flex items-center justify-between gap-3">
        <p class="text-caption text-text-secondary">Paket saat ini</p>
        <x-feedback.badge :color="$status->color()">{{ $status->label() }}</x-feedback.badge>
    </div>

    {{-- Nama paket dan harga. --}}
    <div class="flex flex-wrap items-center gap-x-3">
        <h2 class="text-h3 text-text-primary">{{ $planName }}</h2>
        <p class="text-body-sm text-text-secondary tabular-nums">{{ Format::rupiah($price) }} / bulan</p>
    </div>

    <p @class([
        'text-body-sm tabular-nums',
        'text-text-secondary' => $status === SubscriptionStatus::Aktif,
        'text-text-primary' => $status === SubscriptionStatus::MasaTenggang,
        'text-error-strong' => $status === SubscriptionStatus::Berakhir,
    ])>{{ $period }}</p>

    @if ($note)
        <p class="border-t border-border-default pt-3 text-caption text-text-muted">{{ $note }}</p>
    @endif

    {{-- Tombol perpanjang dan ubah paket. --}}
    <div class="flex flex-wrap items-center gap-3">
        <x-action.button type="submit" form="{{ $renewForm }}">{{ $status === SubscriptionStatus::Aktif ? 'Perpanjang' : 'Perpanjang Sekarang' }}</x-action.button>
        {{-- TBD: KT-80 DS hanya menampilkan Perpanjang Sekarang saat tenggang; wireframe tetap menampilkan Ubah Paket. --}}
        @if ($status !== SubscriptionStatus::Berakhir)
            <x-action.button variant="secondary" x-data x-on:click="$dispatch('open-modal', '{{ $changeModal }}')">Ubah Paket</x-action.button>
        @endif
    </div>
</section>
