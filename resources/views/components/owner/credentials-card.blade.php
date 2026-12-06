{{--
    DS/12 Kartu Kredensial (T-04). Hanya menerima 4 karakter terakhir; nilai utuh tidak pernah dikirim ke sini.
    secretLast4 null berarti tidak ada kredensial tersimpan. replaceHref null menyembunyikan tombol ganti.
--}}
@props([
    'applicationIdLast4' => null,
    'secretLast4' => null,
    'replaceHref' => null,
])

<section {{ $attributes->class('flex w-full flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-card-padding') }}>
    {{-- Judul dengan penanda kredensial aman. --}}
    <div class="flex flex-col gap-1">
        <h2 class="flex items-center gap-2 text-h4 text-text-primary">
            <x-icon name="lock" class="text-icon-secondary" />
            Kredensial aplikasi Pawoon
        </h2>
        @if ($secretLast4 !== null)
            <p class="text-caption text-text-muted">Tersimpan terenkripsi dan tidak ditampilkan utuh.</p>
        @endif
    </div>

    @if ($secretLast4 !== null)
        {{-- Nilai tersamar, hanya dibaca. --}}
        @foreach ([
            'pos-application-id' => ['Application ID', str_repeat('•', 8).mb_substr((string) $applicationIdLast4, -4)],
            'pos-secret-key' => ['Secret Key', str_repeat('•', 20).mb_substr($secretLast4, -4)],
        ] as $id => [$label, $nilai])
            <x-form.field :id="$id" :label="$label">
                <output id="{{ $id }}" class="flex h-11 items-center truncate rounded-md border border-border-default bg-bg-surface-hover px-3 text-mono text-text-secondary">{{ $nilai }}</output>
            </x-form.field>
        @endforeach
    @else
        {{-- Sesudah integrasi diputus tidak ada nilai yang bisa ditampilkan. --}}
        <p class="text-body-sm text-text-secondary">Application ID dan Secret Key tidak tersimpan.</p>
    @endif

    @if ($replaceHref)
        <x-action.button variant="secondary" :href="$replaceHref" class="self-start">Ganti Kredensial</x-action.button>
    @endif
</section>
