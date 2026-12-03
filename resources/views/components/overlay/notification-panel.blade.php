{{--
    T-15 Panel Notifikasi (DS/10), popover dari lonceng di top bar.
    Isi: komponen data.notification-item di slot. mark-all-action: URL form
    "Tandai semua dibaca" (POST).
    Panel berisi 5 notifikasi terbaru (KT-53).
--}}
@props([
    'id' => 'notification-panel',
    'markAllAction' => null,
])

<div
    id="{{ $id }}"
    popover="auto"
    aria-label="Notifikasi"
    {{ $attributes->class('fixed inset-auto top-15 right-4 left-4 m-0 overflow-hidden rounded-lg border border-border-default bg-bg-surface text-left shadow-md sm:left-auto sm:w-notification-panel-width lg:right-page-padding') }}
>
    {{-- Judul dan tandai semua dibaca. --}}
    <div class="flex items-center justify-between gap-3 border-b border-border-default px-4 py-3">
        <h2 class="text-body-sm-strong text-text-primary">Notifikasi</h2>
        @if ($markAllAction && $slot->isNotEmpty())
            <form method="POST" action="{{ $markAllAction }}">
                @csrf
                <button type="submit" class="rounded-sm text-caption text-text-link hover:underline">Tandai semua dibaca</button>
            </form>
        @endif
    </div>

    {{-- Daftar notifikasi atau pesan kosong. --}}
    @if ($slot->isNotEmpty())
        <div class="max-h-96 overflow-y-auto">{{ $slot }}</div>
    @else
        <x-feedback.empty-state
            placement="card"
            icon="bell"
            title="Belum ada notifikasi"
            description="Pesanan baru dan pengingat langganan muncul di sini."
        />
    @endif
</div>
