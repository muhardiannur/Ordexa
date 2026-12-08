{{--
    P-01 Landing Page.
    Data: plans = paket berstatus aktif dari paket_langganan, urut tampil:
    [['nama_paket', 'harga', 'deskripsi', 'populer' => bool, 'fitur' => [['label', 'tersedia']]]].
    Teks diputuskan 27 Nov 2026 dan sengaja berbeda dari Figma: lugas, tanpa nama penyedia
    pembayaran, tanpa klaim angka yang belum terbukti, tanpa tanda pisah panjang.
    TBD: KT-82 ilustrasi belum ada; KT-01 harga dan batas paket.
    Biaya transaksi QRIS ditanggung pemilik usaha (diputuskan 27 Nov 2026).
--}}
@extends('layouts.public')

{{-- Tanpa section "title": judul tab halaman ini hanya "Ordexa" (diputuskan 28 Nov 2026). --}}

@php
    // Isi teks halaman dikumpulkan di sini supaya markup di bawah tetap ringkas.
    $plans ??= [];

    // Empat kartu cara kerja.
    $steps = [
        ['01', 'Scan QR di meja', 'Pelanggan membuka menu di ponsel tanpa mengunduh aplikasi. Nomor meja terisi otomatis.'],
        ['02', 'Pesan dan bayar', 'Pilih menu, tulis catatan, lalu bayar dengan QRIS atau di kasir.'],
        ['03', 'Dapur terima struk', 'Pesanan otomatis masuk ke kasir dan diteruskan ke dapur, tanpa diketik ulang.'],
        ['04', 'Pantau dari dasbor', 'Lihat pesanan masuk dan penjualan harian dari satu halaman.'],
    ];

    // Tiga blok fitur: judul, penjelasan, dan poin.
    $features = [
        [
            'Menu dan meja siap di satu tempat',
            'Impor produk dari POS kasir atau tambah menu sendiri, lengkap dengan foto, harga, dan varian. Tiap meja punya kode QR siap cetak.',
            ['Tandai menu habis dengan satu klik', 'Menu rapi per kategori', 'Unduh QR meja dalam PDF'],
        ],
        [
            'Pesanan masuk kasir tanpa diketik ulang',
            'Setiap pesanan langsung diteruskan ke kasir, dan struk dapur tercetak seperti biasa.',
            ['Terlihat pesanan mana yang sudah masuk kasir', 'Dikirim ulang otomatis kalau gagal', 'Ada notifikasi saat pesanan baru masuk'],
        ],
        [
            'Pantau penjualan dari meja kapan saja',
            'Lihat pendapatan harian sampai bulanan dan menu terlaris dari pesanan yang masuk lewat Ordexa.',
            ['Ringkasan harian, mingguan, dan bulanan', 'Menu terlaris tiap periode', 'Ekspor CSV atau Excel sesuai paket'],
        ],
    ];

    // Daftar pertanyaan dan jawaban.
    $faqs = [
        'Apakah pelanggan perlu mengunduh aplikasi?' => 'Tidak. Cukup scan QR di meja, lalu pesan lewat browser ponsel tanpa membuat akun.',
        'Usaha saya belum memakai Pawoon, apakah bisa?' => 'Belum bisa. Saat ini Ordexa hanya bekerja dengan POS Pawoon. POS lain direncanakan menyusul.',
        'Pelanggan bisa membayar pakai apa?' => 'QRIS langsung dari ponsel, atau tunai di kasir.',
        'Bagaimana kalau koneksi ke kasir terputus?' => 'Ordexa mencoba mengirim ulang secara otomatis. Kalau tetap gagal, kamu diberi tahu dan bisa mengirim ulang dari dasbor.',
        'Apa saja yang perlu disiapkan sebelum menerima pesanan?' => 'Daftar, pilih paket, hubungkan Pawoon, impor menu, lalu cetak QR meja. Tidak perlu perangkat tambahan.',
        'Apakah langganan diperpanjang otomatis?' => 'Tidak. Kamu memperpanjang sendiri lewat QRIS, dan Ordexa mengingatkan sebelum masa aktif berakhir.',
    ];

    // Pengunjung yang sudah masuk diarahkan ke dasbornya, bukan diajak daftar lagi.
    $pengguna = auth()->user();
    $dasbor = $pengguna ? \App\Support\LoginAccess::home($pengguna) : null;
    $tujuanPaket = match (true) {
        $pengguna === null => url('/daftar'),
        $pengguna->isSuperAdmin() => url('/admin/paket'),
        default => url('/dashboard/langganan'),
    };

    // Lebar maksimal isi, dipakai semua bagian.
    $container = 'mx-auto w-full max-w-max-content-width';
@endphp

@section('content')
    {{-- Hero --}}
    <section class="bg-bg-surface px-4 py-16 sm:px-8 lg:py-30">
        <div class="{{ $container }} grid items-center gap-12 lg:grid-cols-2">
            <div class="flex flex-col items-start gap-6">
                <x-public.hero-label>Untuk kafe, resto, dan kedai</x-public.hero-label>
                <h1 class="text-h1 text-text-primary xl:text-display">Pesan dari meja, langsung masuk kasir.</h1>
                <p class="max-w-125 text-body text-text-secondary">Pelanggan scan QR, pilih menu, dan pesan dari ponselnya. Kasirmu tidak perlu mengetik ulang.</p>
                <div class="flex flex-wrap items-center gap-3">
                    {{-- teks sendiri: tidak ada di Figma ("Buka Dasbor") --}}
                    <x-action.button :size="52" :href="$dasbor ?? url('/daftar')">{{ $dasbor ? 'Buka Dasbor' : 'Daftar Sekarang' }}</x-action.button>
                    <x-action.button variant="secondary" :size="52" href="#cara-kerja">Lihat Cara Kerja</x-action.button>
                </div>
                <ul class="flex flex-wrap items-center gap-x-8 gap-y-3 pt-6">
                    <x-public.check-point>Terhubung ke POS kasir</x-public.check-point>
                    <x-public.check-point>Bayar QRIS atau tunai</x-public.check-point>
                    <x-public.check-point>Tanpa unduh aplikasi</x-public.check-point>
                </ul>
            </div>

            {{-- Tempat mockup dasbor Owner dan halaman menu pelanggan (KT-82). --}}
            <div aria-hidden="true" class="flex aspect-3/2 w-full items-center justify-center rounded-xl bg-bg-surface-hover text-icon-muted">
                <x-icon name="image" :size="32" />
            </div>
        </div>
    </section>

    {{-- Cara kerja dalam empat langkah. --}}
    <section id="cara-kerja" class="bg-bg-background px-4 py-24 sm:px-8">
        <div class="{{ $container }} flex flex-col gap-12">
            <x-public.section-header
                eyebrow="Cara kerja"
                title="Empat langkah dari meja ke dapur"
                description="Pelanggan memesan sendiri, kamu tinggal memantau."
            />
            <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($steps as [$number, $title, $text])
                    <x-public.how-it-works-card :number="$number" :title="$title">{{ $text }}</x-public.how-it-works-card>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Fitur untuk pemilik usaha, gambar dan teks berselang-seling. --}}
    <section id="fitur" class="bg-bg-surface px-4 py-24 sm:px-8">
        <div class="{{ $container }} flex flex-col gap-16">
            <x-public.section-header eyebrow="Fitur untuk pemilik usaha" title="Atur semuanya dari satu dasbor" />

            @foreach ($features as [$title, $text, $points])
                <div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-20">
                    <div aria-hidden="true" @class(['flex aspect-7/5 w-full items-center justify-center rounded-lg bg-bg-surface-hover text-icon-muted', 'lg:order-last' => $loop->even])>
                        <x-icon name="image" :size="32" />
                    </div>
                    <div class="flex flex-col gap-4">
                        <h3 class="max-w-110 text-h2 text-text-primary">{{ $title }}</h3>
                        <p class="max-w-110 text-body text-text-secondary">{{ $text }}</p>
                        <ul class="flex flex-col gap-2 pt-2">
                            @foreach ($points as $point)
                                <x-public.check-point :size="20">{{ $point }}</x-public.check-point>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Penjelasan hubungan Ordexa dengan POS Pawoon. --}}
    <section id="integrasi-pos" class="bg-bg-background px-4 py-24 sm:px-8">
        <div class="{{ $container }} grid items-center gap-12 lg:grid-cols-2">
            <div class="flex max-w-130 flex-col gap-10">
                <x-public.section-header
                    align="left"
                    eyebrow="Integrasi POS"
                    title="POS Pawoon-mu tetap dipakai"
                    description="Ordexa tidak menggantikan kasirmu. Pesanan dari meja dikirim ke Pawoon, jadi catatan penjualan tetap di satu tempat."
                />
                <ol class="flex flex-col gap-6">
                    <x-public.numbered-item number="1">Hubungkan akun Pawoon, tanpa ganti perangkat</x-public.numbered-item>
                    <x-public.numbered-item number="2">Impor produk Pawoon jadi menu, tanpa input ulang</x-public.numbered-item>
                    <x-public.numbered-item number="3">Pesanan yang gagal terkirim dicoba ulang otomatis</x-public.numbered-item>
                </ol>
            </div>

            {{-- Diagram alur dari pelanggan sampai dapur. --}}
            <ol class="mx-auto flex w-full max-w-100 flex-col items-center">
                @foreach ([
                    ['Pelanggan memesan', 'Lewat menu QR di meja'],
                    ['Ordexa', 'Meneruskan pesanan dan pembayaran'],
                    ['POS Pawoon', 'Mencatat penjualan dan mencetak struk'],
                    ['Dapur', 'Memasak dari struk yang tercetak'],
                ] as [$title, $text])
                    <li class="flex w-full flex-col items-center">
                        @unless ($loop->first)
                            <span aria-hidden="true" class="flex flex-col items-center text-icon-muted">
                                <span class="h-5 w-0.5 bg-border-default"></span>
                                <x-icon name="chevron-down" class="-mt-3" />
                            </span>
                        @endunless
                        <x-public.flow-node :title="$title" :description="$text" :highlighted="$title === 'Ordexa'" :logo="$title === 'POS Pawoon' ? 'images/logo-pawoon.png' : null" />
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Kartu harga diambil dari paket yang masih dijual. --}}
    <section id="harga" class="bg-bg-surface px-4 py-24 sm:px-8">
        <div class="{{ $container }} flex flex-col gap-12">
            <x-public.section-header eyebrow="Harga" title="Pilih paket sesuai ukuran usahamu" description="Semua paket sudah termasuk integrasi POS Pawoon." />

            @if (count($plans))
                <div class="flex flex-col items-stretch justify-center gap-6 lg:flex-row">
                    @foreach ($plans as $plan)
                        <x-public.pricing-card
                            class="lg:max-w-96"
                            :name="$plan['nama_paket']"
                            :price="$plan['harga']"
                            :description="$plan['deskripsi'] ?? null"
                            :features="$plan['fitur'] ?? []"
                            :popular="$plan['populer'] ?? false"
                            :cta-href="$tujuanPaket"
                        />
                    @endforeach
                </div>
                <p class="text-center text-caption text-text-muted">Dibayar per bulan lewat QRIS, tanpa perpanjangan otomatis.</p>
            @else
                {{-- teks sendiri: tidak ada di Figma --}}
                <x-feedback.empty-state placement="card" icon="package" title="Paket belum tersedia" description="Daftar paket akan tampil di sini. Silakan cek lagi nanti." />
            @endif
        </div>
    </section>

    {{-- Tanya jawab dan alamat email bantuan. --}}
    <section id="faq" class="bg-bg-background px-4 py-24 sm:px-8">
        <div class="{{ $container }} grid items-start gap-10 lg:grid-cols-3 lg:gap-10">
            <div class="flex flex-col items-start gap-3">
                <x-public.section-header align="left" eyebrow="FAQ" title="Pertanyaan yang sering ditanyakan" />
                <p class="text-body text-text-secondary">Belum terjawab? <a href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=ordexaid@gmail.com" target="_blank" rel="noopener" title="ordexaid@gmail.com" class="rounded-sm text-text-link underline">Hubungi kami lewat email</a>.</p>
            </div>
            <div class="flex flex-col gap-3 lg:col-span-2">
                @foreach ($faqs as $question => $answer)
                    {{-- Semua tertutup saat halaman dibuka (diputuskan 27 Nov 2026; Figma membuka kartu pertama). --}}
                    <x-public.faq-item :question="$question">{{ $answer }}</x-public.faq-item>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Ajakan terakhir: daftar atau masuk, atau ke dasbor bila sudah masuk. teks sendiri: tidak ada di Figma (versi sudah masuk) --}}
    <x-public.dark-cta
        title="Siap menerima pesanan lewat QR?"
        :description="$dasbor ? 'Lanjutkan dari dasbor untuk mengatur usahamu.' : 'Daftar, pilih paket, bayar, dan ikuti panduan singkat untuk menerima pesanan pertama!'"
        :primary-label="$dasbor ? 'Buka Dasbor' : 'Daftar Sekarang'"
        :primary-href="$dasbor ?? url('/daftar')"
        :secondary-label="$dasbor ? null : 'Masuk'"
        :secondary-href="$dasbor ? null : url('/masuk')"
    />
@endsection
