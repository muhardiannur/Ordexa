{{-- S-04 Paket Langganan: kartu paket, ajakan Buat paket baru, dan drawer Buat dan Ubah Paket. --}}
@extends('layouts.dashboard')

@section('title', 'Paket Langganan')
@section('subtitle', 'Atur paket, harga, dan batas fitur untuk tenant.')

@section('actions')
    <x-action.button icon="plus" x-data x-on:click="$dispatch('open-modal', 'buat-paket')">Buat Paket</x-action.button>
@endsection

@section('content')
    @if ($paket->total() === 0)
        {{-- Belum ada paket: ajakan Buat Paket. --}}
        <x-data.card class="min-h-96 items-center justify-center">
            <x-feedback.empty-state icon="layers" title="Belum ada paket langganan" description="Buat paket agar calon tenant bisa memilih saat mendaftar.">
                <x-slot:action>
                    <x-action.button x-data x-on:click="$dispatch('open-modal', 'buat-paket')">Buat Paket</x-action.button>
                </x-slot:action>
            </x-feedback.empty-state>
        </x-data.card>
    @else
        {{-- Kartu paket dan kartu putus-putus untuk membuat paket baru. --}}
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($paket as $p)
                <x-super-admin.plan-row :plan="$p" />
            @endforeach
            <button type="button" x-data x-on:click="$dispatch('open-modal', 'buat-paket')" class="flex min-h-64 flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-border-strong p-6 text-center hover:bg-bg-hover">
                <x-icon name="plus" :size="24" class="text-icon-secondary" />
                <span class="mt-3 text-body-sm-strong text-text-primary">Buat paket baru</span>
                <span class="text-caption text-text-muted">Tambah pilihan paket untuk calon tenant.</span>
            </button>
        </div>

        <x-navigation.pagination :paginator="$paket" label="paket" />

        <p class="flex items-center gap-2 text-caption text-text-muted">
            <x-icon name="info" :size="16" />
            Perubahan harga berlaku saat tenant memperpanjang langganan berikutnya.
        </p>
    @endif

    {{-- Drawer Buat Paket; terbuka lagi bila simpan galat. --}}
    <x-overlay.side-panel name="buat-paket" title="Buat Paket" :show="old('_drawer') === 'buat-paket' && $errors->any()">
        @include('super-admin.plans._form', ['nama' => 'buat-paket', 'paket' => null, 'action' => route('admin.plans.store'), 'method' => 'POST'])
        <x-slot:footer>
            <x-action.button variant="secondary" x-data x-on:click="$el.closest('dialog').close()">Batal</x-action.button>
            <x-action.button type="submit" form="form-buat-paket" submit-loading>Simpan Paket</x-action.button>
        </x-slot:footer>
    </x-overlay.side-panel>

    {{-- Drawer Ubah Paket, satu per paket di halaman. --}}
    @foreach ($paket as $p)
        <x-overlay.side-panel :name="'ubah-paket-'.$p['id_paket']" title="Ubah Paket" :show="old('_drawer') === 'ubah-paket-'.$p['id_paket'] && $errors->any()">
            @include('super-admin.plans._form', ['nama' => 'ubah-paket-'.$p['id_paket'], 'paket' => $p, 'action' => route('admin.plans.update', $p['id_paket']), 'method' => 'PUT'])
            <x-slot:footer>
                <x-action.button variant="secondary" x-data x-on:click="$el.closest('dialog').close()">Batal</x-action.button>
                <x-action.button type="submit" :form="'form-ubah-paket-'.$p['id_paket']" submit-loading>Simpan Paket</x-action.button>
            </x-slot:footer>
        </x-overlay.side-panel>
    @endforeach
@endsection
