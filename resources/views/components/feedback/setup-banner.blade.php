{{--
    DS/07 Setup Banner: B-01 (stage progress) dan B-02 (done, done-import, all-done).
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

<div role="status" {{ $attributes->class([
    'flex min-h-13 w-full flex-wrap items-center gap-3 rounded-lg border px-4 py-2',
    'border-primary-border bg-primary-subtle' => $isProgress,
    'border-success-border bg-success-subtle' => ! $isProgress,
]) }}>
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
