{{--
    Layout dasbor Owner dan Super Admin (shell T- dan S-, termasuk P-06).

    Data view (semua opsional):
    - role: 'owner' | 'super-admin' (bawaan: peran pengguna yang masuk, lalu 'owner')
    - userName, infoName, infoDescription (kartu info sidebar Owner: nama usaha, paket)
    - hasNewNotification, markAllNotificationsAction (Owner)
    - banners: daftar banner, lihat App\Support\Banners (diisi dari data oleh controller)

    Section: title, subtitle, actions, breadcrumb (jalur kembali di atas judul), content, notifications (isi panel T-15).
    Urutan isi: banner setup, page header, banner lain, lalu content (tab, toolbar, tabel).
--}}
@extends('layouts.base')

@php
    // Peran, nama pengguna, banner, dan data sidebar.
    $role ??= auth()->user()?->peran?->value ?? 'owner';
    $userName ??= auth()->user()?->nama ?? '';
    $daftarBanner = \App\Support\Banners::pilih($banners ?? []);
    // Banner setup tampil di atas judul halaman, sisanya di bawahnya.
    [$bannerSetup, $bannerLain] = collect($daftarBanner)->partition(fn (array $banner): bool => $banner['jenis'] === 'setup');
    // Selama banner setup tampil, toast pindah ke bawah supaya tidak menutupi tombolnya.
    $toastBawah = $bannerSetup->isNotEmpty();
    $sidebar = [
        'role' => $role,
        'info-name' => $infoName ?? null,
        'info-description' => $infoDescription ?? null,
        // Hanya teks ini yang berwarna primary di kartu nama usaha, selama masa coba berjalan.
        'highlight-info' => isset($penandaLangganan) && $penandaLangganan['coba'] && $penandaLangganan['warna'] !== 'error' ? 'Masa coba gratis' : null,
        'show-reports' => $fiturLaporan ?? true,
    ];
@endphp

@section('body')
    <div class="flex min-h-dvh">
        {{-- Sidebar tetap di layar lebar. --}}
        <div class="sticky top-0 hidden h-dvh shrink-0 lg:block">
            <x-navigation.sidebar
                :role="$sidebar['role']"
                :info-name="$sidebar['info-name']"
                :info-description="$sidebar['info-description']"
                :highlight-info="$sidebar['highlight-info']"
                    :show-reports="$sidebar['show-reports']"
            />
        </div>

        {{-- Drawer di bawah lg, dibuka tombol burger di top bar. --}}
        <dialog
            x-data
            x-on:toggle-sidebar.window="$el.open ? $el.close() : $el.showModal()"
            x-init="window.matchMedia('(min-width: 64rem)').addEventListener('change', (e) => { if (e.matches) $el.close() })"
            x-on:pagehide.window="$el.close()"
            aria-label="Menu navigasi"
            data-lapisan
            class="m-0 h-dvh max-h-none w-screen max-w-none bg-transparent p-0 text-left backdrop:bg-transparent open:flex"
        >
            <x-overlay.scrim x-on:click="$el.closest('dialog').close()" />

            <div data-panel="kiri" tabindex="-1" autofocus class="relative h-full shadow-xl outline-hidden">
                <x-navigation.sidebar
                    :role="$sidebar['role']"
                    :info-name="$sidebar['info-name']"
                    :info-description="$sidebar['info-description']"
                    :highlight-info="$sidebar['highlight-info']"
                    :show-reports="$sidebar['show-reports']"
                />
                {{-- teks sendiri: tidak ada di Figma. Dibungkus karena komponen tombol memakai "relative". --}}
                <div class="absolute top-5 right-3">
                    <x-action.icon-button icon="x" label="Tutup menu" variant="ghost" :size="40" x-on:click="$el.closest('dialog').close()" />
                </div>
            </div>
        </dialog>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Bar atas berisi nama pengguna dan lonceng notifikasi. --}}
            <x-navigation.top-bar :role="$role" :user-name="$userName" :has-new-notification="$hasNewNotification ?? false" :penanda="$penandaLangganan ?? null">
                @if ($role !== 'super-admin')
                    <x-slot:notifications>
                        <x-overlay.notification-panel :mark-all-action="$markAllNotificationsAction ?? null" :poll-url="isset($notifikasi) ? route('notifications.index') : null" :count="count($notifikasi ?? [])">
                            {{-- Isi panel dari DashboardComposer; halaman boleh menggantinya lewat section. --}}
                            @if (! empty($notifikasi))
                                @include('owner.partials.notifikasi-daftar', ['notifikasi' => $notifikasi])
                            @else
                                @yield('notifications')
                            @endif
                        </x-overlay.notification-panel>
                    </x-slot:notifications>
                @endif
            </x-navigation.top-bar>

            {{-- Area isi halaman. --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-page-padding">
                {{-- Konten selebar area, tidak dipusatkan; jarak kiri-kanan dari padding main (design.md 5). --}}
                <div @class(['flex w-full flex-col gap-section-gap', 'animate-page-enter motion-reduce:animate-none' => \App\Support\GerakHalaman::perlu(request())])>
                    {{-- Progres setup selama onboarding, paling atas supaya langkahnya langsung terlihat. --}}
                    @foreach ($bannerSetup as $banner)
                        <x-feedback.setup-banner
                            :stage="$banner['stage'] ?? 'progress'"
                            :step="$banner['step'] ?? 1"
                            :step-name="$banner['stepName'] ?? null"
                            :next-step="$banner['nextStep'] ?? null"
                            :next-step-name="$banner['nextStepName'] ?? null"
                            :action-href="$banner['actionHref'] ?? null"
                            :guide-href="$banner['guideHref'] ?? url('/dashboard')"
                            :steps="$banner['steps'] ?? []"
                        />
                    @endforeach

                    {{-- Jalur kembali ke halaman induk (misalnya T-10 ke T-02), tepat di atas judul. --}}
                    @hasSection('breadcrumb')
                        <nav aria-label="Jalur halaman" class="-mb-4 flex items-center gap-1 text-body-sm text-text-muted">@yield('breadcrumb')</nav>
                    @endif

                    {{-- Judul, subjudul, dan tombol aksi halaman. --}}
                    @hasSection('title')
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            {{-- Jarak judul ke subjudul dibuat lega (8px). --}}
                            <div class="flex min-w-0 flex-col gap-2">
                                <h1 class="text-h2 text-text-primary">@yield('title')</h1>
                                @hasSection('subtitle')
                                    <p class="text-body-sm text-text-secondary">@yield('subtitle')</p>
                                @endif
                            </div>
                            @hasSection('actions')
                                <div class="flex flex-wrap items-center gap-3">@yield('actions')</div>
                            @endif
                        </div>
                    @endif

                    {{-- Banner pemberitahuan di bawah judul. Banner milik halaman (@section banner) ikut satu tumpukan supaya jaraknya rapat. --}}
                    @if ($bannerLain->isNotEmpty() || trim($__env->yieldContent('banner')) !== '')
                        <div class="flex flex-col gap-3">
                            @foreach ($bannerLain as $banner)
                                <x-feedback.banner
                                    :color="$banner['jenis'] === 'info' ? 'neutral' : $banner['jenis']"
                                    :action-label="$banner['actionLabel'] ?? null"
                                    :action-href="$banner['actionHref'] ?? null"
                                    :action-form="$banner['actionForm'] ?? null"
                                >{{ $banner['message'] }}</x-feedback.banner>
                            @endforeach
                            @yield('banner')
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>
@endsection
