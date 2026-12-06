{{--
    DS/07 Setup Banner: B-01 (stage progress) dan B-02 (done, done-import, all-done).
    steps (opsional): nomor => [label, selesai, href], tampil sebagai deretan lima langkah di atas baris teks.
    Teks mengikuti docs/modul/owner/onboarding-profil.md 3.3.
--}}
@props([
    'stage' => 'progress',
    'step' => 1,
    'stepName' => null,
    'nextStep' => null,
    'nextStepName' => null,
    'actionHref' => null,
    'guideHref',
    'steps' => [],
])

@php
    $isProgress = $stage === 'progress';
    $nextStep ??= $stage === 'done-import' ? 5 : (int) $step + 1;

    // Teks judul mengikuti tahap setup.
    [$title, $description] = match ($stage) {
        'done' => ["Langkah {$step} selesai", "Berikutnya: {$nextStepName}"],
        'done-import' => ['Langkah 3 dan 4 selesai', 'Berikutnya: Atur meja dan unduh kode QR'],
        'all-done' => ["Langkah {$step} selesai", 'Semua langkah setup selesai'],
        default => ["Langkah {$step} dari 5", $stepName],
    };

    // Tombol lanjut hanya ada setelah satu langkah selesai.
    $actionLabel = match ($stage) {
        'done', 'done-import' => "Lanjut ke langkah {$nextStep}",
        'all-done' => 'Buka Ringkasan',
        default => null,
    };

    // Teks tautan ke panduan awal.
    $guideLabel = match ($stage) {
        'progress' => '← Kembali ke panduan awal',
        'all-done' => 'Lihat panduan awal',
        default => 'Kembali ke panduan awal',
    };
@endphp

<div {{ $attributes->class([
    'w-full rounded-lg border px-4',
    'border-primary-border bg-primary-subtle' => $isProgress,
    'border-success-border bg-success-subtle' => ! $isProgress,
]) }}>
    {{-- Deretan lima langkah; di layar sempit disembunyikan, nomor langkah sudah ada di baris bawah. --}}
    @if ($steps !== [])
        {{-- teks sendiri: tidak ada di Figma (label pembaca layar) --}}
        <nav aria-label="Langkah setup" @class(['hidden border-b py-2 lg:block', 'border-primary-border' => $isProgress, 'border-success-border' => ! $isProgress])>
            <ol class="flex items-center gap-3">
                @foreach ($steps as $nomor => $langkah)
                    @php $aktif = (int) $nomor === (int) $step; @endphp
                    {{-- Garis penghubung hijau bila langkah sebelumnya selesai. --}}
                    @if (! $loop->first)
                        <li aria-hidden="true" @class(['h-0.5 min-w-4 flex-1', 'bg-success-main' => $steps[$nomor - 1]['selesai'] ?? false, 'bg-border-strong' => ! ($steps[$nomor - 1]['selesai'] ?? false)])></li>
                    @endif
                    <li>
                        <a href="{{ $langkah['href'] }}" @if ($aktif) aria-current="step" @endif class="flex items-center gap-2 rounded-sm py-1 hover:underline">
                            <span @class([
                                'flex size-7 shrink-0 items-center justify-center rounded-full text-body-sm-strong tabular-nums',
                                'bg-success-main text-text-on-primary' => $langkah['selesai'],
                                'bg-primary-default text-text-on-primary' => ! $langkah['selesai'] && $aktif,
                                'border border-border-strong bg-bg-surface text-text-muted' => ! $langkah['selesai'] && ! $aktif,
                            ])>
                                @if ($langkah['selesai'])
                                    <x-icon name="check" :size="16" />
                                    {{-- teks sendiri: tidak ada di Figma --}}
                                    <span class="sr-only">Selesai:</span>
                                @else
                                    {{ $nomor }}
                                @endif
                            </span>
                            <span @class([
                                'whitespace-nowrap',
                                'text-body-sm-strong' => $aktif,
                                'text-body-sm text-text-secondary' => ! $aktif,
                                'text-primary-strong' => $aktif && $isProgress,
                                'text-success-strong' => $aktif && ! $isProgress,
                            ])>{{ $langkah['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </nav>
    @endif

    {{-- Keterangan langkah halaman ini beserta aksinya. --}}
    <div role="status" class="flex min-h-13 flex-wrap items-center gap-3 py-2">
    @if (! $isProgress)
        <x-icon name="circle-check" class="text-icon-success" />
    @endif

    <p class="flex min-w-0 grow basis-60 flex-wrap items-center gap-x-2">
        <span class="text-body-sm-strong {{ $isProgress ? 'text-primary-strong' : 'text-success-strong' }}">{{ $title }}</span>
        <span class="text-body-sm text-text-muted" aria-hidden="true">·</span>
        <span class="text-body-sm text-text-secondary">{{ $description }}</span>
    </p>

    {{-- Tombol dan tautan panduan. --}}
    <div class="flex flex-wrap items-center gap-4">
        @if ($actionLabel && $actionHref)
            <x-action.button variant="success" :size="28" :href="$actionHref">{{ $actionLabel }}</x-action.button>
        @endif
        <a href="{{ $guideHref }}" class="-my-2.5 rounded-sm py-2.5 text-body-sm-strong underline {{ $isProgress ? 'text-primary-strong' : 'text-success-strong' }}">{{ $guideLabel }}</a>
    </div>
    </div>
</div>
