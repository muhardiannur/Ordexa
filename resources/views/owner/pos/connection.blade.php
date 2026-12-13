{{--
    T-04 Pengaturan POS Kasir: Koneksi.

    Data semua mode: mode (form | outlet | ringkasan), status, namaUsaha, namaOutlet,
    namaTipePenjualan, namaMetodeBayar, tokenSampai, nonaktifSejak, banners.
    Mode form dan ringkasan: applicationIdAkhir, secretKeyAkhir (hanya ujungnya).
    Mode outlet: pilihan (outlet, tipe, metode), terpilih, galatMuat, metodeKosong.
--}}
@extends('layouts.dashboard')

@section('title', 'Pengaturan POS Kasir')
@section('subtitle', 'Hubungkan Ordexa dengan POS Pawoon agar pesanan langsung masuk ke kasir.')

@php
    // Penanda setup ikut dibawa saat berpindah langkah atau mengirim form.
    $tujuan = fn (string $rute, array $isi = []) => \App\Support\SetupAwal::tujuan(request(), $rute, $isi);
    $langkahKoneksi = [1 => 'Kredensial aplikasi', 2 => 'Outlet & pesanan'];
@endphp

@section('content')
    <div class="flex flex-col gap-section-gap">
        {{-- Dua tab Pengaturan POS Kasir. --}}
        <x-navigation.tabs label="Pengaturan POS Kasir">
            <x-navigation.tabs.item :href="route('pos.index')" active>Koneksi</x-navigation.tabs.item>
            <x-navigation.tabs.item :href="route('pos.mapping')">Pemetaan Menu</x-navigation.tabs.item>
        </x-navigation.tabs>

        @if ($mode === 'form')
            {{-- Langkah 1: kredensial aplikasi Pawoon. --}}
            <x-public.registration-stepper :current="1" :steps="$langkahKoneksi" label="Langkah menghubungkan Pawoon" />

            <form
                method="POST"
                action="{{ $tujuan('pos.credentials') }}"
                x-data="{ applicationId: '', secretKey: '', mengirim: false }"
                x-on:submit="mengirim = true"
                x-on:pageshow.window="mengirim = false"
                class="flex flex-col gap-section-gap"
            >
                @csrf

                <x-data.card title="Kredensial aplikasi Pawoon">
                    {{-- Jalur menu Pawoon disamakan dengan modal panduan (I-32). --}}
                    <p class="-mt-3 text-body-sm text-text-secondary">Buat aplikasi di dasbor Pawoon (Aplikasi → Marketplace → Open API), lalu salin Application ID dan Secret Key ke sini.</p>

                    {{-- Alasan Pawoon menolak, atau verifikasi yang sudah berakhir. --}}
                    @if ($errors->has('koneksi'))
                        <x-feedback.alert color="error" :title="$errors->first('koneksi')" />
                    @endif

                    <div class="grid items-start gap-x-section-gap gap-y-4 md:grid-cols-2">
                        <x-form.input name="application_id" label="Application ID" placeholder="Contoh: 2471" autocomplete="off" spellcheck="false" x-model="applicationId" required />
                        <x-form.secret-input name="secret_key" label="Secret Key" helper="" placeholder="Tempel Secret Key dari dasbor Pawoon" x-model="secretKey" required />
                    </div>

                    <button type="button" class="self-start rounded-sm text-body-sm-strong text-text-link hover:underline pointer-coarse:py-2" x-on:click="$dispatch('open-modal', 'panduan-pawoon')">
                        Cara mendapatkan Application ID &amp; Secret Key
                    </button>

                    <p class="flex items-start gap-2 border-t border-border-default pt-4 text-caption text-text-secondary">
                        <x-icon name="lock" :size="16" class="text-icon-secondary" />
                        <span>Kredensial disimpan terenkripsi dan tidak ditampilkan utuh.</span>
                    </p>
                </x-data.card>

                {{-- Keterangan proses di kiri, tombol di kanan. --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div aria-live="polite">
                        <p x-show="mengirim" x-cloak class="flex items-center gap-3 text-body-sm text-text-secondary">
                            <x-feedback.spinner color="neutral" label="Menghubungkan" />
                            Memeriksa kredensial dan mengambil daftar outlet dari Pawoon…
                        </p>
                    </div>
                    <x-action.button-group class="ml-auto">
                        @if ($status !== 'belum_terhubung')
                            {{-- teks sendiri: tidak ada di Figma --}}
                            <x-action.button variant="secondary" :href="$tujuan('pos.index')">Batal</x-action.button>
                        @endif
                        <x-action.button submit-loading loading-label="Menghubungkan…" disabled-when="! applicationId.trim() || ! secretKey.trim()" :disabled="true" class="min-w-40">Hubungkan</x-action.button>
                    </x-action.button-group>
                </div>
            </form>

            {{-- T-04 Panduan Kredensial Pawoon. --}}
            <x-overlay.modal name="panduan-pawoon" title="Cara mendapatkan Application ID & Secret Key" :size="600">
                <div class="flex flex-col gap-5">
                    <ol class="flex flex-col gap-4">
                        @foreach ([
                            'Login ke Pawoon Dashboard.',
                            'Buka menu Aplikasi → Marketplace → Open API.',
                            'Aktifkan layanan Open API.',
                            'Klik Create New App.',
                            'Masukkan nama aplikasi, misalnya "Ordexa", lalu simpan.',
                            'Salin Application ID dan Secret Key yang muncul.',
                        ] as $i => $langkah)
                            <li class="flex items-start gap-3">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-bg-surface-hover text-caption-strong text-text-primary" aria-hidden="true">{{ $i + 1 }}</span>
                                <span class="text-body-sm text-text-primary">{{ $langkah }}</span>
                            </li>
                        @endforeach
                    </ol>
                    <x-feedback.banner>Agar pembayaran QRIS tercatat rapi di Pawoon, buat juga satu metode bayar kustom bernama "QRIS Ordexa" di pengaturan Pawoon Anda.</x-feedback.banner>
                </div>

                <x-slot:footer>
                    <x-action.button x-data x-on:click="$dispatch('close-modal', 'panduan-pawoon')">Mengerti</x-action.button>
                </x-slot:footer>
            </x-overlay.modal>
        @elseif ($mode === 'outlet')
            {{-- Langkah 2: tujuan pencatatan pesanan di Pawoon. --}}
            <x-public.registration-stepper :current="2" :steps="$langkahKoneksi" label="Langkah menghubungkan Pawoon" />

            <form
                method="POST"
                action="{{ $tujuan('pos.settings') }}"
                x-data="{
                    outlet: @js((string) old('id_outlet', $terpilih['id_outlet'])),
                    tipe: @js((string) old('id_tipe_penjualan', $terpilih['id_tipe_penjualan'])),
                    metode: @js((string) old('id_metode_bayar', $terpilih['id_metode_bayar'])),
                }"
                class="flex flex-col gap-section-gap"
            >
                @csrf

                <x-data.card title="Outlet & pengaturan pesanan">
                    <p class="-mt-3 text-body-sm text-text-secondary">Diambil dari akun Pawoon {{ $namaUsaha }}. Pilih satu outlet jika ada lebih dari satu.</p>

                    {{-- Daftar tidak bisa dibaca atau belum lengkap di Pawoon. --}}
                    @if ($galatMuat || $errors->has('koneksi'))
                        <x-feedback.alert color="error" :title="$galatMuat ?? $errors->first('koneksi')" />
                    @endif
                    @if ($metodeKosong)
                        {{-- teks sendiri: tidak ada di Figma. TBD: KT-98 --}}
                        <x-feedback.alert color="warning" title="Belum ada metode bayar buatan sendiri">Buat metode "QRIS Ordexa" di dasbor Pawoon, lalu muat ulang daftar.</x-feedback.alert>
                    @endif
                    @if ($galatMuat || $metodeKosong)
                        {{-- teks sendiri: tidak ada di Figma --}}
                        <x-action.button variant="secondary" icon="refresh-cw" :href="$tujuan('pos.index', ['langkah' => 'outlet'])" class="self-start">Muat ulang daftar</x-action.button>
                    @endif

                    <div class="grid items-start gap-x-section-gap gap-y-5 md:grid-cols-2">
                        <x-form.select name="id_outlet" label="Outlet tujuan" placeholder="Pilih outlet" :options="array_column($pilihan['outlet'], 'nama', 'id')" :selected="$terpilih['id_outlet']" x-model="outlet" />
                        <x-form.select name="id_tipe_penjualan" label="Tipe penjualan" placeholder="Pilih tipe penjualan" :options="array_column($pilihan['tipe'], 'nama', 'id')" :selected="$terpilih['id_tipe_penjualan']" x-model="tipe" />
                        <x-form.select name="id_metode_bayar" label="Metode bayar untuk QRIS" placeholder="Pilih metode bayar" :options="array_column($pilihan['metode'], 'nama', 'id')" :selected="$terpilih['id_metode_bayar']" :disabled="$metodeKosong" helper="Jika belum ada, buat dulu di dasbor Pawoon." x-model="metode" />
                    </div>
                </x-data.card>

                <x-action.button-group>
                    <x-action.button variant="secondary" :href="$tujuan('pos.index', ['ubah' => 1])" class="min-w-32">Kembali</x-action.button>
                    <x-action.button submit-loading disabled-when="! outlet || ! tipe || ! metode" :disabled="true">Simpan &amp; Mulai Sinkron</x-action.button>
                </x-action.button-group>
            </form>
        @else
            {{-- Ringkasan koneksi tersimpan. --}}
            @php
                $bisaDiubah = in_array($status, ['terhubung', 'gagal'], true);
                [$catatan, $keterangan] = match (true) {
                    $status === 'gagal' => ['Kredensial ditolak Pawoon', 'Periksa Application ID dan Secret Key'],
                    $status === 'nonaktif' => [null, 'Pesanan baru tidak dikirim ke POS'],
                    $tokenSampai !== null => ['Token akses aktif s.d. '.\App\Support\Format::tanggal($tokenSampai), null],
                    default => [null, null],
                };
            @endphp

            <div class="flex flex-col gap-4">
                <x-owner.pos-connection-header
                    :status="$status"
                    :outlet="$namaOutlet"
                    :since="$nonaktifSejak ? \App\Support\Format::tanggal($nonaktifSejak).', '.\App\Support\Format::jam($nonaktifSejak) : null"
                    :note="$catatan"
                    :caption="$keterangan"
                />

                <div class="grid items-stretch gap-4 xl:grid-cols-2">
                    <x-owner.credentials-card
                        :application-id-last4="$applicationIdAkhir"
                        :secret-last4="$secretKeyAkhir"
                        :replace-href="$bisaDiubah ? $tujuan('pos.index', ['ubah' => 1]) : null"
                        :connect-action="$tujuan('pos.credentials')"
                    />
                    <x-owner.order-recording-card :outlet="$namaOutlet" :sales-type="$namaTipePenjualan" :payment-method="$namaMetodeBayar">
                        @if ($bisaDiubah)
                            <x-slot:action>
                                <x-action.button variant="danger-outline" x-data x-on:click="$dispatch('open-modal', 'putuskan-pos')">Putuskan Integrasi</x-action.button>
                            </x-slot:action>
                        @endif
                    </x-owner.order-recording-card>
                </div>
            </div>

            {{-- Konfirmasi sebelum kredensial dihapus. --}}
            @if ($bisaDiubah)
                <x-overlay.confirm-dialog
                    name="putuskan-pos"
                    title="Putuskan integrasi Pawoon?"
                    description="Pesanan baru tidak akan diteruskan ke kasir sampai integrasi dihubungkan lagi. Application ID dan Secret Key dihapus dari Ordexa."
                    confirm-label="Putuskan"
                    variant="danger"
                    :action="route('pos.disconnect')"
                    method="DELETE"
                />
            @endif
        @endif
    </div>
@endsection
