{{-- T-15 Isi daftar panel notifikasi; dipakai layout dan pembaruan berkala (JSON). Kosong = empty state panel. --}}
@foreach ($notifikasi as $n)
    <x-data.notification-item :title="$n['judul']" :description="$n['keterangan']" :time="$n['waktu']" :read="$n['dibaca']" :href="$n['url']" />
@endforeach
