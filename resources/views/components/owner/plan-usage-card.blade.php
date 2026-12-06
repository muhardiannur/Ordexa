{{--
    DS/12 Kartu Pemakaian Paket (T-01 dan T-13). max null = tanpa batas.
    items: [['label' => 'Menu aktif', 'used' => 12, 'max' => 50, 'unit' => 'menu']].
    note: peringatan kuota dari backend. tone: default (abu-abu), warning (kuota hampir penuh), danger (kuota penuh).
--}}
@props([
    'items',
    'note' => null,
    'tone' => 'default',
])

<section {{ $attributes->class('flex flex-col gap-3 rounded-lg border border-border-default bg-bg-surface p-card-padding') }}>
    <h2 class="text-h4 text-text-primary">Pemakaian paket</h2>

    {{-- Terpakai berbanding batas tiap fitur. --}}
    <dl class="flex flex-col gap-3">
        @foreach ($items as $item)
            <div class="flex items-center justify-between gap-3">
                <dt class="text-body-sm text-text-secondary">{{ $item['label'] }}</dt>
                <dd class="text-right text-body-sm-strong text-text-primary tabular-nums">
                    @if ($item['max'] === null)
                        {{ \App\Support\Format::angka($item['used']) }} {{ $item['unit'] }} · tanpa batas
                    @else
                        {{ \App\Support\Format::angka($item['used']) }} dari {{ \App\Support\Format::angka($item['max']) }} {{ $item['unit'] }}
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>

    {{-- Peringatan kuota. --}}
    @if ($note)
        @php
            // Warna teks dan ikon catatan mengikuti nada.
            $warnaTeks = ['warning' => 'text-warning-strong', 'danger' => 'text-error-strong'][$tone] ?? 'text-text-secondary';
            $warnaIkon = ['warning' => 'text-icon-warning', 'danger' => 'text-icon-error'][$tone] ?? 'text-icon-secondary';
        @endphp
        <p class="flex items-start gap-2 border-t border-border-default pt-3 text-caption {{ $warnaTeks }}">
            <x-icon name="info" :size="16" :class="$warnaIkon" />
            <span>{{ $note }}</span>
        </p>
    @endif
</section>
