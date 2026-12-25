<?php

namespace Database\Seeders;

use App\Models\BiayaOperasional;
use App\Models\DetailPesanan;
use App\Models\LogStatusPesanan;
use App\Models\Menu;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\ZonaPengiriman;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ZonaPengirimanSeeder::class);

        DB::transaction(function () {
            $now = Carbon::now('Asia/Jakarta');
            $todayPo = $now->copy()->toDateString();
            $tomorrowPo = $now->copy()->addDay()->toDateString();
            $todayCode = $now->format('Ymd');
            $tomorrowCode = $now->copy()->addDay()->format('Ymd');

            $zonaDekat = ZonaPengiriman::where('nama_zona', 'Sekitar Kecamatan')->first();
            $zonaSedang = ZonaPengiriman::where('nama_zona', 'Sekitar Kabupaten')->first();

            // 1. Akun Staf (Owner & Admin)
            $owner = User::create([
                'nama' => 'Siti Rahmawati',
                'username' => 'owner',
                'password' => Hash::make('OwnerSipom123!'),
                'role' => User::ROLE_OWNER,
                'status_aktif' => true,
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);

            $admin = User::create([
                'nama' => 'Budi Santoso',
                'username' => 'admin',
                'password' => Hash::make('AdminSipom123!'),
                'role' => User::ROLE_ADMIN,
                'status_aktif' => true,
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);

            // 2. Daftar Menu (4 aktif, 1 nonaktif)
            $menuBento = Menu::create([
                'nama_menu' => 'Nasi Bento Ayam Teriyaki',
                'deskripsi' => 'Nasi pulen, ayam teriyaki wijen, salad kol, dan saus mayo.',
                'harga_jual' => '25000.00',
                'modal_hpp' => '14500.00',
                'kuota_harian' => 30,
                'status_aktif' => true,
                'gambar' => null,
            ]);

            $menuNasiBakar = Menu::create([
                'nama_menu' => 'Nasi Bakar Tongkol Suwir',
                'deskripsi' => 'Nasi gurih daun kemangi isi tongkol suwir pedas sedang.',
                'harga_jual' => '20000.00',
                'modal_hpp' => '11500.00',
                'kuota_harian' => 25,
                'status_aktif' => true,
                'gambar' => null,
            ]);

            $menuNasiKuning = Menu::create([
                'nama_menu' => 'Paket Nasi Kuning Komplit',
                'deskripsi' => 'Nasi kuning, ayam goreng serundeng, orek tempe, telur iris, sambal.',
                'harga_jual' => '22000.00',
                'modal_hpp' => '12500.00',
                'kuota_harian' => 20,
                'status_aktif' => true,
                'gambar' => null,
            ]);

            $menuSalad = Menu::create([
                'nama_menu' => 'Salad Buah Cup 400ml',
                'deskripsi' => 'Potongan buah segar saus yogurt keju parut.',
                'harga_jual' => '18000.00',
                'modal_hpp' => '10000.00',
                'kuota_harian' => 15,
                'status_aktif' => true,
                'gambar' => null,
            ]);

            Menu::create([
                'nama_menu' => 'Nasi Uduk Empal (Arsip Nonaktif)',
                'deskripsi' => 'Menu musiman yang dinonaktifkan sementara.',
                'harga_jual' => '28000.00',
                'modal_hpp' => '17000.00',
                'kuota_harian' => 10,
                'status_aktif' => false,
                'gambar' => null,
            ]);

            // 3. Data Pelanggan
            $pelanggan1 = Pelanggan::create([
                'nama_pelanggan' => 'Rina Oktaviani',
                'no_wa' => '081234567801',
                'alamat_lengkap' => 'Jl. Melati No. 12, RT 03/04, dekat gerbang timur',
                'rute_default' => 'Jarak Menengah',
            ]);

            $pelanggan2 = Pelanggan::create([
                'nama_pelanggan' => 'Dedi Kurniawan',
                'no_wa' => '081234567802',
                'alamat_lengkap' => 'Jl. Kenanga Blok B4 No. 17, patokan dekat masjid',
                'rute_default' => 'Jarak Dekat',
            ]);

            $pelanggan3 = Pelanggan::create([
                'nama_pelanggan' => 'Nadia Putri',
                'no_wa' => '081234567803',
                'alamat_lengkap' => 'Ambil di tempat',
                'rute_default' => 'Ambil Sendiri',
            ]);

            $pelanggan4 = Pelanggan::create([
                'nama_pelanggan' => 'Hendra Wijaya',
                'no_wa' => '081234567804',
                'alamat_lengkap' => 'Jl. Anggrek Plot 4A, Lantai 2',
                'rute_default' => 'Jarak Menengah',
            ]);

            // 4A. Pesanan 1: 3 porsi, makanan 68.000, Sekitar Kabupaten -> ongkir 10.000, tagihan 78.000
            $ongkir1 = Pesanan::hitungOngkirZona($zonaSedang, 3, '68000.00');
            $total1 = bcadd('68000.00', $ongkir1, 2);

            $pesanan1 = Pesanan::create([
                'id_pelanggan' => $pelanggan1->id_pelanggan,
                'id_user' => null,
                'kode_pesanan' => "PO-{$todayCode}-A1B2",
                'tanggal_pesan' => $now->copy()->subHours(5),
                'tanggal_po' => $todayPo,
                'rute_pengiriman' => 'Jarak Menengah',
                'id_zona' => $zonaSedang?->id_zona,
                'nama_zona_snapshot' => $zonaSedang?->nama_zona ?? 'Sekitar Kabupaten',
                'catatan_order' => 'Titip di pos jaga depan.',
                'biaya_pengiriman' => $ongkir1,
                'total_harga' => $total1,
                'total_hpp' => '39000.00',
                'status_pesanan' => Pesanan::STATUS_SELESAI,
                'status_bayar' => Pesanan::BAYAR_LUNAS,
            ]);

            DetailPesanan::create([
                'id_pesanan' => $pesanan1->id_pesanan,
                'id_menu' => $menuBento->id_menu,
                'qty' => 2,
                'harga_satuan' => '25000.00',
                'hpp_satuan' => '14500.00',
                'subtotal_harga' => '50000.00',
                'subtotal_hpp' => '29000.00',
                'catatan_item' => 'Saus mayo dipisah.',
            ]);

            DetailPesanan::create([
                'id_pesanan' => $pesanan1->id_pesanan,
                'id_menu' => $menuSalad->id_menu,
                'qty' => 1,
                'harga_satuan' => '18000.00',
                'hpp_satuan' => '10000.00',
                'subtotal_harga' => '18000.00',
                'subtotal_hpp' => '10000.00',
                'catatan_item' => null,
            ]);

            Pembayaran::create([
                'id_pesanan' => $pesanan1->id_pesanan,
                'verified_by' => $admin->id_user,
                'metode_bayar' => Pembayaran::METODE_TRANSFER_BANK,
                'nominal_bayar' => $total1,
                'bukti_transfer' => null,
                'tanggal_bayar' => $now->copy()->subHours(4),
                'status_verifikasi' => Pembayaran::STATUS_LUNAS,
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan1->id_pesanan,
                'changed_by' => null,
                'status_sebelumnya' => null,
                'status_baru' => Pesanan::STATUS_MENUNGGU_KONFIRMASI,
                'waktu_ubah' => $now->copy()->subHours(5),
                'keterangan' => 'Pesanan Pre-Order dibuat melalui formulir publik.',
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan1->id_pesanan,
                'changed_by' => $admin->id_user,
                'status_sebelumnya' => Pesanan::STATUS_MENUNGGU_KONFIRMASI,
                'status_baru' => Pesanan::STATUS_DIKONFIRMASI,
                'waktu_ubah' => $now->copy()->subHours(4),
                'keterangan' => 'Pembayaran terverifikasi lunas.',
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan1->id_pesanan,
                'changed_by' => $admin->id_user,
                'status_sebelumnya' => Pesanan::STATUS_DIKONFIRMASI,
                'status_baru' => Pesanan::STATUS_DIPROSES,
                'waktu_ubah' => $now->copy()->subHours(3),
                'keterangan' => 'Masuk antrean masak dapur.',
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan1->id_pesanan,
                'changed_by' => $admin->id_user,
                'status_sebelumnya' => Pesanan::STATUS_DIPROSES,
                'status_baru' => Pesanan::STATUS_SELESAI,
                'waktu_ubah' => $now->copy()->subHour(),
                'keterangan' => 'Pesanan telah diterima pelanggan.',
            ]);

            // 4B. Pesanan 2: 3 porsi, makanan 60.000, Sekitar Kecamatan -> ongkir 5.000, tagihan 65.000
            $ongkir2 = Pesanan::hitungOngkirZona($zonaDekat, 3, '60000.00');
            $total2 = bcadd('60000.00', $ongkir2, 2);

            $pesanan2 = Pesanan::create([
                'id_pelanggan' => $pelanggan2->id_pelanggan,
                'id_user' => $admin->id_user,
                'kode_pesanan' => "PO-{$todayCode}-C3D4",
                'tanggal_pesan' => $now->copy()->subHours(3),
                'tanggal_po' => $todayPo,
                'rute_pengiriman' => 'Jarak Dekat',
                'id_zona' => $zonaDekat?->id_zona,
                'nama_zona_snapshot' => $zonaDekat?->nama_zona ?? 'Sekitar Kecamatan',
                'catatan_order' => 'Antar sebelum jam 12.00 WIB.',
                'biaya_pengiriman' => $ongkir2,
                'total_harga' => $total2,
                'total_hpp' => '34500.00',
                'status_pesanan' => Pesanan::STATUS_DIPROSES,
                'status_bayar' => Pesanan::BAYAR_LUNAS,
            ]);

            DetailPesanan::create([
                'id_pesanan' => $pesanan2->id_pesanan,
                'id_menu' => $menuNasiBakar->id_menu,
                'qty' => 3,
                'harga_satuan' => '20000.00',
                'hpp_satuan' => '11500.00',
                'subtotal_harga' => '60000.00',
                'subtotal_hpp' => '34500.00',
                'catatan_item' => '1 porsi tidak pedas.',
            ]);

            Pembayaran::create([
                'id_pesanan' => $pesanan2->id_pesanan,
                'verified_by' => $admin->id_user,
                'metode_bayar' => Pembayaran::METODE_QRIS,
                'nominal_bayar' => $total2,
                'bukti_transfer' => null,
                'tanggal_bayar' => $now->copy()->subHours(2),
                'status_verifikasi' => Pembayaran::STATUS_LUNAS,
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan2->id_pesanan,
                'changed_by' => $admin->id_user,
                'status_sebelumnya' => null,
                'status_baru' => Pesanan::STATUS_MENUNGGU_KONFIRMASI,
                'waktu_ubah' => $now->copy()->subHours(3),
                'keterangan' => 'Pesanan dicatat manual dari WhatsApp oleh Admin.',
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan2->id_pesanan,
                'changed_by' => $admin->id_user,
                'status_sebelumnya' => Pesanan::STATUS_MENUNGGU_KONFIRMASI,
                'status_baru' => Pesanan::STATUS_DIKONFIRMASI,
                'waktu_ubah' => $now->copy()->subHours(2),
                'keterangan' => 'Pembayaran QRIS terverifikasi.',
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan2->id_pesanan,
                'changed_by' => $admin->id_user,
                'status_sebelumnya' => Pesanan::STATUS_DIKONFIRMASI,
                'status_baru' => Pesanan::STATUS_DIPROSES,
                'waktu_ubah' => $now->copy()->subMinutes(45),
                'keterangan' => 'Sedang dimasak di dapur.',
            ]);

            // 4C. Pesanan 3: Ambil di Tempat -> ongkir Rp 0, tagihan 44.000
            $pesanan3 = Pesanan::create([
                'id_pelanggan' => $pelanggan3->id_pelanggan,
                'id_user' => null,
                'kode_pesanan' => "PO-{$tomorrowCode}-E5F6",
                'tanggal_pesan' => $now->copy()->subMinutes(30),
                'tanggal_po' => $tomorrowPo,
                'rute_pengiriman' => 'Ambil Sendiri',
                'id_zona' => null,
                'nama_zona_snapshot' => 'Ambil di Tempat',
                'catatan_order' => 'Diambil pukul 11.30 WIB.',
                'biaya_pengiriman' => '0.00',
                'total_harga' => '44000.00',
                'total_hpp' => '25000.00',
                'status_pesanan' => Pesanan::STATUS_MENUNGGU_KONFIRMASI,
                'status_bayar' => Pesanan::BAYAR_MENUNGGU_VERIFIKASI,
            ]);

            DetailPesanan::create([
                'id_pesanan' => $pesanan3->id_pesanan,
                'id_menu' => $menuNasiKuning->id_menu,
                'qty' => 2,
                'harga_satuan' => '22000.00',
                'hpp_satuan' => '12500.00',
                'subtotal_harga' => '44000.00',
                'subtotal_hpp' => '25000.00',
                'catatan_item' => null,
            ]);

            Pembayaran::create([
                'id_pesanan' => $pesanan3->id_pesanan,
                'verified_by' => null,
                'metode_bayar' => Pembayaran::METODE_QRIS,
                'nominal_bayar' => '44000.00',
                'bukti_transfer' => null,
                'tanggal_bayar' => $now->copy()->subMinutes(20),
                'status_verifikasi' => Pembayaran::STATUS_MENUNGGU_VERIFIKASI,
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan3->id_pesanan,
                'changed_by' => null,
                'status_sebelumnya' => null,
                'status_baru' => Pesanan::STATUS_MENUNGGU_KONFIRMASI,
                'waktu_ubah' => $now->copy()->subMinutes(30),
                'keterangan' => 'Pesanan Pre-Order dibuat melalui formulir publik.',
            ]);

            // 4D. Pesanan 4: Hari ini, Dibatalkan (dikecualikan dari laporan)
            $ongkir4 = Pesanan::hitungOngkirZona($zonaSedang, 2, '50000.00');
            $total4 = bcadd('50000.00', $ongkir4, 2);

            $pesanan4 = Pesanan::create([
                'id_pelanggan' => $pelanggan4->id_pelanggan,
                'id_user' => null,
                'kode_pesanan' => "PO-{$todayCode}-G7H8",
                'tanggal_pesan' => $now->copy()->subHours(4),
                'tanggal_po' => $todayPo,
                'rute_pengiriman' => 'Jarak Menengah',
                'id_zona' => $zonaSedang?->id_zona,
                'nama_zona_snapshot' => $zonaSedang?->nama_zona ?? 'Sekitar Kabupaten',
                'catatan_order' => 'Dibatalkan karena pelanggan dinas luar mendadak.',
                'biaya_pengiriman' => $ongkir4,
                'total_harga' => $total4,
                'total_hpp' => '29000.00',
                'status_pesanan' => Pesanan::STATUS_DIBATALKAN,
                'status_bayar' => Pesanan::BAYAR_BELUM,
            ]);

            DetailPesanan::create([
                'id_pesanan' => $pesanan4->id_pesanan,
                'id_menu' => $menuBento->id_menu,
                'qty' => 2,
                'harga_satuan' => '25000.00',
                'hpp_satuan' => '14500.00',
                'subtotal_harga' => '50000.00',
                'subtotal_hpp' => '29000.00',
                'catatan_item' => null,
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan4->id_pesanan,
                'changed_by' => null,
                'status_sebelumnya' => null,
                'status_baru' => Pesanan::STATUS_MENUNGGU_KONFIRMASI,
                'waktu_ubah' => $now->copy()->subHours(4),
                'keterangan' => 'Pesanan Pre-Order dibuat melalui formulir publik.',
            ]);

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan4->id_pesanan,
                'changed_by' => $admin->id_user,
                'status_sebelumnya' => Pesanan::STATUS_MENUNGGU_KONFIRMASI,
                'status_baru' => Pesanan::STATUS_DIBATALKAN,
                'waktu_ubah' => $now->copy()->subHours(3),
                'keterangan' => 'Dibatalkan atas permintaan pelanggan via WA; kuota kembali tersedia.',
            ]);

            // 5. Biaya Operasional Hari Ini (di luar bahan baku menu; Total = 50.000,00)
            BiayaOperasional::create([
                'id_user' => $admin->id_user,
                'tanggal_biaya' => $todayPo,
                'kategori_biaya' => 'Gas',
                'deskripsi_biaya' => 'Isi ulang gas LPG 3kg dapur produksi',
                'nominal_biaya' => '22000.00',
            ]);

            BiayaOperasional::create([
                'id_user' => $admin->id_user,
                'tanggal_biaya' => $todayPo,
                'kategori_biaya' => 'Kemasan',
                'deskripsi_biaya' => 'Bento box, sendok plastik, dan kantong kraft',
                'nominal_biaya' => '18000.00',
            ]);

            BiayaOperasional::create([
                'id_user' => $admin->id_user,
                'tanggal_biaya' => $todayPo,
                'kategori_biaya' => 'Transport',
                'deskripsi_biaya' => 'BBM kurir pengantaran pesanan harian',
                'nominal_biaya' => '10000.00',
            ]);

            unset($owner);
        });
    }
}