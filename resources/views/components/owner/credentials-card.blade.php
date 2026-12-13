{{--
    DS/12 Kartu Kredensial (T-04). Hanya menerima 4 karakter terakhir; nilai utuh tidak pernah dikirim ke sini.
    secretLast4 null berarti tidak ada kredensial tersimpan: tampil isian kosong yang dikirim ke connectAction.
    replaceHref null menyembunyikan tombol ganti.
--}}
@props([
    'applicationIdLast4' => null,
    'secretLast4' => null,
    'replaceHref' => null,
    'connectAction' => null,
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
    @elseif ($connectAction)
        {{-- Sesudah integrasi diputus, kredensial bisa langsung diisi lagi di sini. --}}
        <form
            method="POST"
            action="{{ $connectAction }}"
            x-data="{ applicationId: '', secretKey: '' }"
            class="flex flex-col gap-4"
        >
            @csrf
            <x-form.input name="application_id" label="Application ID" placeholder="Contoh: 2471" autocomplete="off" spellcheck="false" x-model="applicationId" required />
            <x-form.secret-input name="secret_key" label="Secret Key" helper="" placeholder="Tempel Secret Key dari dasbor Pawoon" x-model="secretKey" required />
            <x-action.button submit-loading loading-label="Menghubungkan…" disabled-when="! applicationId.trim() || ! secretKey.trim()" :disabled="true" class="min-w-40 self-start">Hubungkan</x-action.button>
        </form>
    @endif

    @if ($replaceHref && $secretLast4 !== null)
        <x-action.button variant="secondary" :href="$replaceHref" class="self-start">Ganti Kredensial</x-action.button>
    @endif
</section>
