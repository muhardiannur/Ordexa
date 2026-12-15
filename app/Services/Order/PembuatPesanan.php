<?php

namespace App\Services\Order;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\ReceiptStatus;
use App\Jobs\SendOrderToPos;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Table;
use App\Models\Tenant;
use App\Support\SesiPelanggan;
use App\Support\StatusToko;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * C-04 "Bayar": semuanya diperiksa ulang, lalu pesanan, item, dan (tunai) pembayarannya dibuat
 * sekaligus. Bila ada yang berubah, tidak ada yang dibuat dan pelanggan kembali ke C-03.
 * Teks galat di sini teks sendiri: tidak ada di Figma. Butuh tenant aktif.
 */
class PembuatPesanan
{
    public function __construct(
        private readonly Keranjang $keranjang,
        private readonly BatasTunai $batasTunai,
    ) {}

    public function buat(Tenant $tenant, SesiPelanggan $sesi, string $email, PaymentMethod $metode, ?string $catatan): Order
    {
        // Toko masih buka dan aktif.
        $kendala = StatusToko::kendala($tenant);

        if ($kendala !== null) {
            $this->tolak($tenant, ['keranjang' => $kendala['jenis'] === StatusToko::TUTUP
                ? 'Sedang tutup, pesanan belum bisa dikirim.'
                : 'Pemesanan belum tersedia. Silakan pesan langsung ke kasir.']);
        }

        // Meja dari QR masih ada.
        $meja = $sesi->meja() === null ? null : Table::query()->find($sesi->meja());

        if ($meja === null) {
            $this->tolak($tenant, ['keranjang' => 'Meja tidak dikenali. Pindai ulang QR di mejamu.']);
        }

        $isi = $this->keranjang->isi($sesi);

        if ($isi === []) {
            $this->tolak($tenant, ['keranjang' => 'Keranjang masih kosong.']);
        }

        // Tiap item masih dijual dengan pilihan dan harga yang sama seperti yang dilihat.
        $galat = [];

        foreach ($isi as $baris) {
            if ($baris['galat'] !== null) {
                $galat["baris.{$baris['kunci']}"] = $baris['galat'];
            } elseif ($baris['harga_satuan'] !== $baris['harga_dilihat']) {
                $galat["baris.{$baris['kunci']}"] = 'Harga menu ini berubah. Cek lagi sebelum membayar.';
            }
        }

        if ($galat !== []) {
            $this->tolak($tenant, ['keranjang' => 'Ada menu yang berubah. Cek keranjangmu.'] + $galat);
        }

        $simpan = fn (): Order => DB::transaction(function () use ($tenant, $meja, $isi, $email, $metode, $catatan): Order {
            $tunai = $metode === PaymentMethod::Tunai;
            $total = array_sum(array_column($isi, 'subtotal'));

            $pesanan = Order::query()->create([
                'id_meja' => $meja->getKey(),
                'nomor_meja' => $meja->nomor_meja,
                'kode_pesanan' => $tenant->kodePesananBerikutnya(),
                'status_pesanan' => $tunai ? OrderStatus::MenungguPembayaranTunai : OrderStatus::MenungguPembayaran,
                'status_struk' => ReceiptStatus::Menunggu,
                'email_customer' => $email,
                'total_harga' => $total,
                'catatan' => $catatan,
                'waktu_dibuat' => now(),
            ]);

            // Nama, harga, dan pilihan disalin supaya struk lama tetap benar.
            foreach ($isi as $baris) {
                $pesanan->item()->create([
                    'id_menu' => $baris['id_menu'],
                    'nama_menu' => $baris['nama_menu'],
                    'jumlah' => $baris['jumlah'],
                    'harga_satuan' => $baris['harga_satuan'],
                    'opsi_terpilih' => $baris['opsi'],
                    'catatan_item' => $baris['catatan'],
                ]);
            }

            // Tunai menunggu kasir; QRIS dibuatkan barisnya saat QR diminta.
            if ($tunai) {
                Payment::query()->create([
                    'id_pesanan_atau_langganan' => $pesanan->getKey(),
                    'jenis_pembayaran' => PaymentType::Pesanan,
                    'metode' => PaymentMethod::Tunai,
                    'status_pembayaran' => PaymentStatus::Menunggu,
                    'jumlah' => $total,
                ]);
            }

            return $pesanan;
        });

        // Bayar di kasir dibatasi (KT-124); dikunci per meja supaya kiriman serentak tidak lolos bersamaan.
        $pesanan = $metode !== PaymentMethod::Tunai ? $simpan() : $this->batasTunai->kunci($meja->getKey(), function () use ($tenant, $sesi, $meja, $simpan): Order {
            $kendala = $this->batasTunai->kendala($sesi, $meja->getKey());

            // Kembali ke C-04, bukan C-03, supaya pelanggan bisa langsung memilih QRIS.
            if ($kendala !== null) {
                throw ValidationException::withMessages(['metode' => $kendala])->redirectTo(route('customer.checkout', $tenant->slug));
            }

            return $simpan();
        });

        // Tunai langsung diteruskan ke POS sebagai belum dibayar, supaya kasir bisa menerima uangnya.
        // Gagal mengantrekan tidak membatalkan pesanan; PollPosTransactions menandainya Gagal.
        if ($metode === PaymentMethod::Tunai) {
            rescue(fn () => SendOrderToPos::antrekan($pesanan));
        }

        return $pesanan;
    }

    // Galat selalu dibawa kembali ke C-03.
    /** @param  array<string, string>  $pesan */
    private function tolak(Tenant $tenant, array $pesan): never
    {
        throw ValidationException::withMessages($pesan)->redirectTo(route('customer.cart', $tenant->slug));
    }
}
