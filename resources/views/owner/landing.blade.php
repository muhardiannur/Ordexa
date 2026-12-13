{{--
    P-01 Landing Page.
    Data: plans = paket berstatus aktif dari paket_langganan, urut tampil:
    [['nama_paket', 'harga', 'deskripsi', 'populer' => bool, 'fitur' => [['label', 'tersedia']]]].
    Teks diputuskan 27 Nov 2026 dan sengaja berbeda dari Figma: lugas, tanpa nama penyedia
    pembayaran, tanpa klaim angka yang belum terbukti, tanpa tanda pisah panjang.
    TBD: KT-01 harga dan batas paket.
    Biaya transaksi QRIS ditanggung pemilik usaha (diputuskan 27 Nov 2026).
--}}
@extends('layouts.public')

{{-- Tanpa section "title": judul tab halaman ini hanya "Ordexa" (diputuskan 28 Nov 2026). --}}

@php
    // Isi teks halaman dikumpulkan di sini supaya markup di bawah tetap ringkas.
    $plans ??= [];
    $hariCoba = config('ordexa.langganan.coba_hari');

    // Paket yang fiturnya dipakai selama masa coba: yang direkomendasikan, atau yang termurah.
    $paketCoba = (collect($plans)->firstWhere('populer', true) ?? collect($plans)->first())['nama_paket'] ?? '';

    // Empat kartu cara kerja.
    $steps = [
        ['01', 'Scan QR di meja', 'Pelanggan membuka menu di ponsel tanpa mengunduh aplikasi. Nomor meja terisi otomatis.', 'cara-scan'],
        ['02', 'Pesan dan bayar', 'Pilih menu, tulis catatan, lalu bayar dengan QRIS atau di kasir.', 'cara-bayar'],
        ['03', 'Dapur terima struk', 'Pesanan otomatis masuk ke kasir dan diteruskan ke dapur.', 'cara-struk'],
        ['04', 'Pantau dari dasbor', 'Lihat pesanan masuk dan penjualan harian dari satu halaman.', 'cara-pantau'],
    ];

    // Tiga blok fitur: judul, penjelasan, poin, gambar, teks alternatif gambar, dan gaya poin (teks sendiri: tidak ada di Figma).
    // Gaya poin: check = daftar kemampuan, nomor = urutan alur, ikon = hal berbeda yang masing-masing punya ikon.
    $features = [
        [
            'Siapkan menu dan QR meja sendiri',
            'Impor produk dari POS kasir atau tambah menu baru, lengkap dengan foto, harga, dan varian. Tiap meja punya kode QR siap cetak.',
            ['Tandai menu habis dengan satu klik', 'Menu rapi per kategori', 'Unduh QR meja dalam PDF'],
            'images/fitur-menu-qr.webp',
            'Daftar menu dan kode QR tiap meja di dasbor Ordexa',
            'check',
        ],
        [
            'Pastikan tiap pesanan sampai ke kasir',
            'Setiap pesanan langsung diteruskan ke kasir, dan struk dapur tercetak seperti biasa.',
            ['Ada notifikasi saat pesanan baru masuk', 'Status kirim ke kasir terlihat di tiap pesanan', 'Dikirim ulang otomatis kalau gagal'],
            'images/fitur-pesanan.webp',
            'Daftar pesanan dengan status terkirim ke POS kasir',
            'nomor',
        ],
        [
            'Pantau penjualan kapan saja',
            'Lihat pendapatan harian sampai bulanan dan menu terlaris dari pesanan yang masuk lewat Ordexa.',
            [['calendar', 'Ringkasan harian, mingguan, dan bulanan'], ['trending-up', 'Menu terlaris tiap periode'], ['file-spreadsheet', 'Ekspor CSV atau Excel sesuai paket']],
            'images/fitur-laporan.webp',
            'Laporan pendapatan bulanan dan menu terlaris',
            'ikon',
        ],
    ];

    // Daftar pertanyaan dan jawaban.
    $faqs = [
        'Apakah pelanggan perlu mengunduh aplikasi?' => 'Tidak. Cukup scan QR di meja, lalu pesan lewat browser ponsel tanpa membuat akun.',
        'Usaha saya belum memakai Pawoon, apakah bisa?' => 'Belum bisa. Saat ini Ordexa hanya bekerja dengan POS Pawoon. POS lain direncanakan menyusul.',
        'Pelanggan bisa membayar pakai apa?' => 'QRIS langsung dari ponsel, atau tunai di kasir.',
        'Bagaimana kalau koneksi ke kasir terputus?' => 'Ordexa mencoba mengirim ulang secara otomatis. Kalau tetap gagal, kamu diberi tahu dan bisa mengirim ulang dari dasbor.',
        'Apa saja yang perlu disiapkan sebelum menerima pesanan?' => 'Daftar, hubungkan Pawoon, impor menu, lalu cetak QR meja. Tidak perlu perangkat tambahan.',
        'Bagaimana cara kerja masa coba gratis?' => 'Kamu bisa memakai Ordexa '.$hariCoba.' hari tanpa bayar, dihitung sejak akunmu aktif. Masa coba berlaku satu kali untuk tiap outlet Pawoon.',
        'Apakah langganan diperpanjang otomatis?' => 'Tidak. Setelah masa coba, kamu memperpanjang sendiri lewat QRIS, dan Ordexa mengingatkan sebelum masa aktif berakhir.',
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
    {{-- Hero. Di layar lebar setinggi layar (navbar ikut dihitung); ruang bawah dibuat lebih besar supaya isinya sedikit di atas tengah. --}}
    <section class="bg-bg-surface lg:-mt-navbar-height lg:flex lg:min-h-hero lg:pt-navbar-height">
        <div class="w-full px-4 py-16 sm:px-8 lg:relative lg:flex lg:items-center lg:pb-24">
        <div class="{{ $container }} grid items-center gap-12 lg:grid-cols-2">
            <div class="flex flex-col items-start gap-6">
                <x-public.hero-label>Untuk kafe, resto, dan kedai</x-public.hero-label>
                <h1 class="text-h1 text-text-primary xl:text-display">Pesan dari meja, pantau dari dasbor.</h1>
                <p class="max-w-110 text-body text-pretty text-text-secondary">Pelanggan scan QR dan pesan sendiri. Pesanannya langsung masuk ke kasir.</p>
                <div class="flex flex-wrap items-center gap-3">
                    {{-- teks sendiri: tidak ada di Figma ("Buka Dasbor") --}}
                    <x-action.button :size="44" :href="$dasbor ?? url('/daftar')">{{ $dasbor ? 'Buka Dasbor' : 'Coba Gratis '.$hariCoba.' Hari' }}</x-action.button>
                    <x-action.button variant="secondary" :size="44" href="#cara-kerja">Lihat Cara Kerja</x-action.button>
                </div>
                <ul class="flex max-w-110 flex-wrap items-center gap-x-5 gap-y-3 pt-4">
                    <x-public.check-point>Terhubung ke POS kasir</x-public.check-point>
                    <x-public.check-point>Bayar QRIS atau tunai</x-public.check-point>
                    <x-public.check-point>Tanpa unduh aplikasi</x-public.check-point>
                </ul>
            </div>

            {{-- Gambar dasbor Owner dan menu pelanggan, latar transparan. Dimuat lebih dulu karena langsung terlihat (KT-82). Tepi kanannya rata dengan tepi kanan konten section lain; di layar lebar sedikit melebar ke kiri agar tampak lebih besar. --}}
            {{-- teks sendiri: tidak ada di Figma (teks alternatif gambar) --}}
            <div class="flex justify-end">
                <img src="{{ asset('images/hero-ordexa.webp') }}" alt="Dasbor Ordexa di laptop dan menu pemesanan di ponsel" width="2400" height="1600" fetchpriority="high" class="h-auto w-full lg:w-full xl:w-180 xl:max-w-none">
            </div>
        </div>
        </div>
    </section>

    {{-- Cara kerja dalam empat langkah. --}}
    <section id="cara-kerja" class="bg-bg-background px-4 py-24 sm:px-8">
        <div class="{{ $container }} flex flex-col gap-12">
            <x-public.section-header
                eyebrow="Cara kerja"
                title="Empat langkah dari meja sampai dasbor"
                description="Tanpa catat manual, tanpa ketik ulang di kasir."
            />
            <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($steps as [$number, $title, $text, $image])
                    <x-public.how-it-works-card :number="$number" :title="$title" :image="asset('images/'.$image.'.webp')">{{ $text }}</x-public.how-it-works-card>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Fitur untuk pemilik usaha, gambar dan teks berselang-seling. --}}
    <section id="fitur" class="bg-bg-surface px-4 py-24 sm:px-8">
        <div class="{{ $container }} flex flex-col gap-16">
            <x-public.section-header eyebrow="Fitur untuk pemilik usaha" title="Atur semuanya dari satu dasbor" />

            {{-- Jarak antar baris dibuat lebih lega daripada jarak ke judul. --}}
            <div class="flex flex-col gap-20 lg:gap-32">
                @foreach ($features as [$title, $text, $points, $gambar, $alt, $gaya])
                    <div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-20">
                        {{-- Gambar tampilan dasbor, baru dimuat saat mendekati layar. --}}
                        <img src="{{ asset($gambar) }}" alt="{{ $alt }}" width="1680" height="1200" loading="lazy" @class(['h-auto w-full rounded-xl', 'lg:order-last' => $loop->even])>
                        <div class="flex flex-col gap-4">
                            <h3 class="max-w-110 text-h2 text-text-primary">{{ $title }}</h3>
                            <p class="max-w-110 text-body text-text-secondary">{{ $text }}</p>
                            {{-- Tiga gaya poin supaya tidak monoton: centang, nomor, atau ikon. --}}
                            @if ($gaya === 'nomor')
                                <ol class="flex flex-col gap-3 pt-2">
                                    @foreach ($points as $point)
                                        <x-public.numbered-item :number="$loop->iteration">{{ $point }}</x-public.numbered-item>
                                    @endforeach
                                </ol>
                            @elseif ($gaya === 'ikon')
                                <ul class="flex flex-col gap-3 pt-2">
                                    @foreach ($points as [$ikon, $point])
                                        <x-public.icon-point :icon="$ikon">{{ $point }}</x-public.icon-point>
                                    @endforeach
                                </ul>
                            @else
                                <ul class="flex flex-col gap-2 pt-2">
                                    @foreach ($points as $point)
                                        <x-public.check-point :size="20">{{ $point }}</x-public.check-point>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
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
                    ['Ordexa', 'Memproses pembayaran dan meneruskan pesanan'],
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
                {{-- Ajakan masa coba, supaya terlihat sebelum harga. Tidak tampil untuk yang sudah punya akun. --}}
                @unless ($dasbor)
                    <x-data.card class="-mb-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-col gap-1">
                                <h3 class="text-h3 text-text-primary">Coba gratis {{ $hariCoba }} hari</h3>
                                <p class="text-body text-text-secondary">Nikmati fitur paket {{ $paketCoba }} tanpa bayar. Pilih paket setelah masa coba selesai.</p>
                            </div>
                            <x-action.button :size="44" :href="url('/daftar')" class="shrink-0">Coba Gratis {{ $hariCoba }} Hari</x-action.button>
                        </div>
                    </x-data.card>
                @endunless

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
                <x-public.section-header align="left" eyebrow="FAQ" title="Yang sering ditanyakan sebelum daftar" />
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
        title="Siap terima pesanan langsung dari meja?"
        :description="$dasbor ? 'Lanjutkan dari dasbor untuk mengatur usahamu.' : 'Coba '.$hariCoba.' hari tanpa bayar. Ikuti panduan singkat untuk menerima pesanan pertama.'"
        :primary-label="$dasbor ? 'Buka Dasbor' : 'Coba Gratis '.$hariCoba.' Hari'"
        :primary-href="$dasbor ?? url('/daftar')"
        :secondary-label="$dasbor ? null : 'Masuk'"
        :secondary-href="$dasbor ? null : url('/masuk')"
    />
@endsection
