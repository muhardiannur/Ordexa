{{--
    T-13 Langganan & Tagihan + Ubah Paket + modal QRIS.
    Data:
    - businessName
    - subscription: ['status', 'nama_paket', 'harga', 'tanggal_berakhir', 'sisa_hari', 'akhir_tenggang', 'masa_coba']
    - usage: [['label', 'used', 'max' (null = tanpa batas), 'unit']], usageNote, usageNoteTone (default, warning, danger)
    - invoices: paginator (paginate(7)->withQueryString()) berisi ['tanggal_bayar', 'periode_mulai',
      'periode_selesai', 'nama_paket', 'nominal', 'metode', 'status_label', 'status_color', 'unduh_url' (opsional)]
    - plans: pilihan Ubah Paket [['id_paket', 'nama_paket', 'harga', 'ringkasan', 'saat_ini' => bool,
      'alasan_nonaktif' (opsional)]]
    - payment: null atau ['judul' (mis. "Perpanjang Basic"), 'aksi' ('perpanjang' | 'ganti'), 'id_paket',
      'total', 'referensi', 'sisa_detik', 'status', 'status_url', 'qr_svg']
    - success: null atau ['judul', 'keterangan', 'nama_paket', 'periode_mulai', 'periode_selesai',
      'nominal', 'dibayar_pada']
    - reminderDays: hari tagihan diingatkan sebelum berakhir (KT-12, 7 hari)
    Galat: "id_paket", "payment".
--}}
@php
    use App\Support\Format;

    // Nilai bawaan bila controller tidak mengirim data.
    $payment ??= null;
    $success ??= null;
    $plans ??= [];
    $usage ??= [];
    $reminderDays ??= 7;

    // B-08: banner peringatan selama masa tenggang.
    $pageBanners = $banners ?? [];
    $coba = (bool) ($subscription['masa_coba'] ?? false);
    if ($subscription['status'] === 'masa_tenggang') {
        $pageBanners[] = [
            'jenis' => 'warning',
            'message' => 'Tagihan belum dibayar. Setelah masa tenggang berakhir, akses dasbor dibatasi hingga Anda memperpanjang.',
            'actionLabel' => 'Perpanjang Sekarang',
            'actionForm' => 'form-perpanjang',
        ];
    }

    // Paket yang sedang dipakai jadi pilihan awal di modal Ubah Paket.
    $currentPlan = collect($plans)->firstWhere('saat_ini', true);
    $selected = (string) old('id_paket', $currentPlan['id_paket'] ?? '');
    $currentId = (string) ($currentPlan['id_paket'] ?? '');

    // Masa coba: belum ada paket yang dibeli, jadi tombolnya Pilih Paket. teks sendiri: tidak ada di Figma
    $catatanPaket = match (true) {
        $subscription['status'] !== 'aktif' => null,
        $coba => 'Bisa dibayar kapan saja. Sisa masa coba ditambahkan ke masa aktif paketmu.',
        default => 'Perpanjangan tidak otomatis. Tagihan dan pengingat muncul '.$reminderDays.' hari sebelum berakhir.',
    };
@endphp
@extends('layouts.dashboard', ['banners' => $pageBanners])

@section('title', 'Langganan & Tagihan')
@section('subtitle', 'Kelola paket Ordexa untuk '.$businessName.' dan unduh bukti pembayaran.')

@section('content')
    {{-- Pesan bila tagihan gagal dibuat. --}}
    @if ($errors->has('payment'))
        {{-- teks sendiri: tidak ada di Figma --}}
        <x-feedback.alert color="error" title="Pembayaran belum bisa dibuat">{{ $errors->first('payment') }}</x-feedback.alert>
    @endif

    {{-- Tombolnya ada di kartu dan banner (atribut form); form disembunyikan supaya tidak menambah jarak. --}}
    <form id="form-perpanjang" method="POST" action="{{ url('/dashboard/langganan/bayar/qris') }}" class="hidden">
        @csrf
        <input type="hidden" name="aksi" value="perpanjang">
    </form>

    {{-- Dua kartu atas: paket aktif dan pemakaian kuota. --}}
    <div class="grid gap-grid-gap lg:grid-cols-2">
        <x-owner.active-plan-card
            :status="$subscription['status']"
            :plan-name="$subscription['nama_paket']"
            :price="$subscription['harga']"
            :ends-at="$subscription['tanggal_berakhir']"
            :days-left="$subscription['sisa_hari'] ?? null"
            :grace-ends-at="$subscription['akhir_tenggang'] ?? null"
            :note="$catatanPaket"
            renew-form="form-perpanjang"
            change-modal="ubah-paket"
            :trial="$coba"
        />

        <x-owner.plan-usage-card :items="$usage" :note="$usageNote ?? null" :tone="$usageNoteTone ?? 'default'" />
    </div>

    {{-- Riwayat tagihan beserta unduh bukti. --}}
    <section class="flex flex-col gap-3">
        <h2 class="text-h4 text-text-primary">Riwayat tagihan</h2>

        @if ($invoices->total() === 0)
            <x-data.card>
                {{-- teks sendiri: tidak ada di Figma --}}
                <x-feedback.empty-state placement="card" icon="receipt" title="Belum ada tagihan" description="Tagihan muncul di sini setelah pembayaran pertama." />
            </x-data.card>
        @else
            <x-data.table
                caption="Riwayat tagihan"
                x-data="{
                    // Unduh bukti tanpa pindah halaman, lalu tampilkan toast hasilnya.
                    async unduh(url, nama) {
                        try {
                            const balasan = await fetch(url);
                            const jenis = balasan.headers.get('content-type') ?? '';
                            // Sesi habis membalas halaman login (HTML): jangan disimpan sebagai bukti.
                            if (! balasan.ok || jenis.includes('text/html')) throw new Error(balasan.status);
                            const asli = /filename=\x22?([^\x22;]+)/.exec(balasan.headers.get('content-disposition') ?? '');
                            const tautan = document.createElement('a');
                            tautan.href = URL.createObjectURL(await balasan.blob());
                            tautan.download = asli ? asli[1] : nama;
                            tautan.click();
                            setTimeout(() => URL.revokeObjectURL(tautan.href), 1000);
                            this.$dispatch('toast', { variant: 'success', message: 'Bukti pembayaran berhasil diunduh' });
                        } catch {
                            {{-- teks sendiri: tidak ada di Figma --}}
                            this.$dispatch('toast', { variant: 'error', message: 'Bukti belum bisa diunduh. Coba lagi.' });
                        }
                    },
                }"
            >
                {{-- Judul kolom. --}}
                <x-slot:head>
                    <x-data.table.header-cell>Tanggal bayar</x-data.table.header-cell>
                    <x-data.table.header-cell>Periode</x-data.table.header-cell>
                    <x-data.table.header-cell>Paket</x-data.table.header-cell>
                    <x-data.table.header-cell variant="number">Nominal</x-data.table.header-cell>
                    <x-data.table.header-cell>Metode</x-data.table.header-cell>
                    <x-data.table.header-cell>Status</x-data.table.header-cell>
                    <x-data.table.header-cell>Bukti bayar</x-data.table.header-cell>
                </x-slot:head>

                {{-- Satu baris per tagihan lunas. --}}
                @foreach ($invoices as $invoice)
                    <x-data.table.row>
                        <x-data.table.cell class="tabular-nums">{{ $invoice['tanggal_bayar'] ? Format::tanggal($invoice['tanggal_bayar']) : '-' }}</x-data.table.cell>
                        <x-data.table.cell class="tabular-nums">{{ Format::periode($invoice['periode_mulai'], $invoice['periode_selesai']) }}</x-data.table.cell>
                        <x-data.table.cell>{{ $invoice['nama_paket'] }}</x-data.table.cell>
                        <x-data.table.cell variant="number">{{ Format::rupiah($invoice['nominal']) }}</x-data.table.cell>
                        <x-data.table.cell>{{ $invoice['metode'] }}</x-data.table.cell>
                        <x-data.table.cell variant="badge">
                            <x-feedback.badge :color="$invoice['status_color']">{{ $invoice['status_label'] }}</x-feedback.badge>
                        </x-data.table.cell>
                        <x-data.table.cell>
                            @if ($invoice['unduh_url'] ?? null)
                                <x-action.button
                                    variant="ghost"
                                    icon="download"
                                    :href="$invoice['unduh_url']"
                                    data-nama="bukti-{{ \Illuminate\Support\Str::slug(Format::tanggal($invoice['periode_mulai'])) }}.pdf"
                                    x-on:click.prevent="unduh($el.href, $el.dataset.nama)"
                                >Unduh</x-action.button>
                            @else
                                -
                            @endif
                        </x-data.table.cell>
                    </x-data.table.row>
                @endforeach

                {{-- Pindah halaman. --}}
                <x-slot:footer>
                    <x-navigation.pagination :paginator="$invoices" label="tagihan" />
                </x-slot:footer>
            </x-data.table>
        @endif
    </section>

    {{-- Modal Ubah Paket. --}}
    @if ($plans)
        <x-overlay.modal
            name="ubah-paket"
            :title="$coba ? 'Pilih Paket' : 'Ubah Paket'"
            :description="'Pilih paket baru untuk '.$businessName.'.'"
            :size="600"
            :show="$errors->has('id_paket') || (request()->boolean('pilih') && ! $payment && ! $success)"
        >
            <form
                method="POST"
                action="{{ url('/dashboard/langganan/bayar/qris') }}"
                x-data="{ pilihan: @js($selected), sekarang: @js($currentId), sedangKirim: false }"
                x-on:submit="setTimeout(() => sedangKirim = true)"
                x-on:pageshow.window="sedangKirim = false"
                class="flex flex-col gap-4"
            >
                @csrf
                <input type="hidden" name="aksi" value="ganti">

                {{-- Pilihan paket; yang kuotanya kurang dibuat nonaktif. --}}
                <fieldset class="flex flex-col gap-3" @if ($errors->has('id_paket')) aria-describedby="ubah-paket-galat" @endif>
                    {{-- teks sendiri: tidak ada di Figma (label pembaca layar) --}}
                    <legend class="sr-only">Paket baru</legend>
                    @foreach ($plans as $plan)
                        @php $reason = $plan['alasan_nonaktif'] ?? null; @endphp
                        <x-shared.plan-option
                            name="id_paket"
                            :value="$plan['id_paket']"
                            :title="$plan['nama_paket']"
                            :description="$reason ?? ($plan['ringkasan'] ?? null)"
                            :price="$plan['harga']"
                            :tag="($plan['saat_ini'] ?? false) ? 'Paket saat ini' : null"
                            :checked="$selected === (string) $plan['id_paket']"
                            :disabled="$reason !== null"
                            x-model="pilihan"
                        />
                    @endforeach
                    @error('id_paket')
                        <p id="ubah-paket-galat" class="text-caption text-error-strong">{{ $message }}</p>
                    @enderror
                </fieldset>

                {{-- TBD: KT-09 masa aktif setelah ganti paket (prorata atau periode baru). --}}
                <p class="text-caption text-text-muted">Paket baru langsung aktif setelah pembayaran berhasil. Masa aktif dihitung 1 bulan sejak tanggal bayar{{ $coba ? ', ditambah sisa masa coba' : '' }}.</p>

                {{-- Tombol batal dan lanjut bayar. --}}
                <div class="flex flex-wrap justify-end gap-3 pt-2">
                    <x-action.button variant="secondary" x-on:click="$el.closest('dialog').close()">Batal</x-action.button>
                    <x-action.button
                        type="submit"
                        :disabled="$selected === $currentId"
                        disabled-when="! pilihan || pilihan === sekarang"
                        loading-when="sedangKirim"
                    >Lanjut ke Pembayaran</x-action.button>
                </div>
            </form>
        </x-overlay.modal>
    @endif

    {{-- Modal QR untuk perpanjang atau ganti paket. --}}
    @if ($payment && ! $success)
        <x-shared.qris-modal
            name="bayar-langganan"
            :subtitle="$payment['judul'].' · 1 bulan · '.$businessName"
            :seconds-left="$payment['sisa_detik']"
            :svg="$payment['qr_svg'] ?? null"
            :copy-url="$payment['qr_url'] ?? null"
            :total="$payment['total']"
            :reference="$payment['referensi']"
            :status="$payment['status'] ?? 'menunggu'"
            :status-url="$payment['status_url'] ?? null"
            :success-url="$payment['success_url'] ?? null"
            :retry-action="url('/dashboard/langganan/bayar/qris')"
            show
        >
            <x-slot:retryFields>
                <input type="hidden" name="aksi" value="{{ $payment['aksi'] }}">
                <input type="hidden" name="id_paket" value="{{ $payment['id_paket'] }}">
            </x-slot:retryFields>
        </x-shared.qris-modal>
    @endif

    {{-- Dialog rincian setelah pembayaran berhasil. --}}
    @if ($success)
        <x-overlay.modal name="langganan-berhasil" bare show>
            <x-shared.payment-result :title="$success['judul']" title-id="langganan-berhasil-title" :description="$success['keterangan']">
                <div class="flex w-full flex-col rounded-lg bg-bg-surface-hover px-4 py-3 text-left tabular-nums">
                    <x-data.info-row label="Paket" :value="$success['nama_paket'].' · 1 bulan'" />
                    <x-data.info-row label="Masa aktif" :value="Format::periode($success['periode_mulai'], $success['periode_selesai'])" />
                    <x-data.info-row label="Dibayar" :value="Format::rupiah($success['nominal']).' · QRIS'" />
                    <x-data.info-row label="Tanggal" :value="Format::tanggal($success['dibayar_pada']).', '.Format::jam($success['dibayar_pada'])" />
                </div>
                <x-slot:actions>
                    <x-action.button :size="44" class="w-full" x-data x-on:click="$el.closest('dialog').close()">Kembali ke Langganan</x-action.button>
                </x-slot:actions>
            </x-shared.payment-result>
        </x-overlay.modal>
    @endif
@endsection
