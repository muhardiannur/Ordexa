{{--
    DS/11 Order Tracker (C-07): empat langkah. steps: daftar [label, waktu (teks atau null)].
    active 0-4; 0 berarti belum ada langkah aktif.
--}}
@props([
    'steps',
    'active',
])

<ol {{ $attributes->class('flex w-full flex-col') }}>
    @foreach ($steps as $i => $step)
        <x-customer.order-tracker.step
            :label="$step['label']"
            :time="$step['waktu']"
            :state="$i + 1 < $active ? 'selesai' : ($i + 1 === $active ? 'sekarang' : 'belum')"
            :last="$loop->last"
        />
    @endforeach
</ol>
