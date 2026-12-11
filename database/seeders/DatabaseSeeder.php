<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\JadwalKelas;
use App\Models\Member;
use App\Models\Paket;
use App\Models\Pengumuman;
use App\Models\PeranSequence;
use App\Models\TentangKami;
use App\Models\Trainer;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        PeranSequence::updateOrCreate(['role' => 'admin'], ['last_number' => 1]);
        PeranSequence::updateOrCreate(['role' => 'trainer'], ['last_number' => 2]);
        PeranSequence::updateOrCreate(['role' => 'member'], ['last_number' => 2]);

        TentangKami::updateOrCreate(
            ['id' => 1],
            [
                'nama_gym' => 'Lifeup Fitness',
                'deskripsi' => '<p><strong>Lifeup Fitness</strong> adalah pusat kebugaran modern dengan peralatan lengkap, kelas latihan dinamis, serta personal trainer bersertifikat yang siap mendampingi perjalanan transformasi tubuh dan kesehatan Anda.</p>',
                'alamat' => 'Jl. Ahmad Yani No. 88, Kawasan Bisnis Modern, Indonesia',
                'kontak' => '0812-3456-7890 | halo@lifeupfitness.id',
                'jam_operasional' => [
                    'html' => TentangKami::defaultJamOperasionalHtml(),
                    'status_override' => 'otomatis',
                    'catatan_status' => '',
                ],
            ]
        );

        $paketBulanan = Paket::updateOrCreate(
            ['nama_paket' => 'Starter Bulanan'],
            [
                'harga' => 250000,
                'durasi_hari' => 30,
                'deskripsi' => 'Akses penuh area beban & kardio selama 30 hari, loker gratis, dan akses jadwal kelas reguler.',
                'aktif' => true,
            ]
        );

        $paketPro = Paket::updateOrCreate(
            ['nama_paket' => 'Pro 3 Bulan'],
            [
                'harga' => 650000,
                'durasi_hari' => 90,
                'deskripsi' => 'Hemat lebih banyak! Akses penuh 90 hari, prioritas booking kelas, dan konsultasi kebugaran awal.',
                'aktif' => true,
            ]
        );

        Paket::updateOrCreate(
            ['nama_paket' => 'Elite Tahunan'],
            [
                'harga' => 2200000,
                'durasi_hari' => 365,
                'deskripsi' => 'Keanggotaan 1 tahun penuh tanpa ribet, bebas biaya pendaftaran ulang, dan fasilitas lengkap.',
                'aktif' => true,
            ]
        );

        // Tabel khusus admins
        $admin = Admin::updateOrCreate(
            ['username' => 'ADM001'],
            [
                'password' => Hash::make('password123'),
                'nama_lengkap' => 'Admin Utama Lifeup',
                'title' => 'Owner',
                'jenis_kelamin' => 'L',
                'no_hp' => '081200000001',
            ]
        );

        // Tabel khusus trainers
        $tr1 = Trainer::updateOrCreate(
            ['username' => 'TR001'],
            [
                'password' => Hash::make('password123'),
                'nama_lengkap' => 'Coach Raka Pratama',
                'jenis_kelamin' => 'L',
                'no_hp' => '081200000101',
                'spesialisasi' => 'Strength & Hypertrophy',
                'tarif_sesi' => 150000,
            ]
        );

        $tr2 = Trainer::updateOrCreate(
            ['username' => 'TR002'],
            [
                'password' => Hash::make('password123'),
                'nama_lengkap' => 'Coach Nadia Kusuma',
                'jenis_kelamin' => 'P',
                'no_hp' => '081200000102',
                'spesialisasi' => 'HIIT, Yoga & Fat Loss',
                'tarif_sesi' => 135000,
            ]
        );

        // Tabel khusus members
        $mr1 = Member::updateOrCreate(
            ['username' => 'MR001'],
            [
                'password' => Hash::make('password123'),
                'nama_lengkap' => 'Budi Santoso',
                'jenis_kelamin' => 'L',
                'no_hp' => '081200000201',
                'paket_id' => $paketBulanan->id,
                'tanggal_mulai' => Carbon::today()->subDays(5),
                'tanggal_berakhir' => Carbon::today()->addDays(25),
                'status' => 'aktif',
            ]
        );

        $mr2 = Member::updateOrCreate(
            ['username' => 'MR002'],
            [
                'password' => Hash::make('password123'),
                'nama_lengkap' => 'Siti Rahma',
                'jenis_kelamin' => 'P',
                'no_hp' => '081200000202',
                'paket_id' => $paketPro->id,
                'tanggal_mulai' => Carbon::today()->subDays(87),
                'tanggal_berakhir' => Carbon::today()->addDays(3),
                'status' => 'aktif',
            ]
        );

        Transaksi::updateOrCreate(
            ['kode_transaksi' => 'TRX-SEED-001'],
            [
                'member_id' => $mr1->id,
                'jenis' => 'registrasi',
                'paket_id' => $paketBulanan->id,
                'nominal' => $paketBulanan->harga,
                'metode' => 'QRIS',
                'status' => 'berhasil',
                'order_id' => 'ORD-SEED-001',
                'gateway_ref' => 'GW-SEED-001',
                'dibayar_pada' => Carbon::now()->subDays(5),
            ]
        );

        Transaksi::updateOrCreate(
            ['kode_transaksi' => 'TRX-SEED-002'],
            [
                'member_id' => $mr2->id,
                'jenis' => 'registrasi',
                'paket_id' => $paketPro->id,
                'nominal' => $paketPro->harga,
                'metode' => 'QRIS',
                'status' => 'berhasil',
                'order_id' => 'ORD-SEED-002',
                'gateway_ref' => 'GW-SEED-002',
                'dibayar_pada' => Carbon::now()->subDays(2),
            ]
        );

        JadwalKelas::updateOrCreate(
            ['nama_kelas' => 'Power Lifting Dasar', 'hari' => 'Senin'],
            [
                'trainer_id' => $tr1->id,
                'jam_mulai' => '18:00:00',
                'jam_selesai' => '19:30:00',
                'kapasitas' => 15,
                'biaya' => 0,
            ]
        );

        JadwalKelas::updateOrCreate(
            ['nama_kelas' => 'HIIT Fat Burn', 'hari' => 'Rabu'],
            [
                'trainer_id' => $tr2->id,
                'jam_mulai' => '17:30:00',
                'jam_selesai' => '18:30:00',
                'kapasitas' => 20,
                'biaya' => 35000,
            ]
        );

        JadwalKelas::updateOrCreate(
            ['nama_kelas' => 'Morning Mobility & Yoga', 'hari' => 'Sabtu'],
            [
                'trainer_id' => $tr2->id,
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '09:15:00',
                'kapasitas' => 18,
                'biaya' => 0,
            ]
        );

        Pengumuman::updateOrCreate(
            ['judul' => 'Selamat Datang di Lifeup Fitness Sistem Baru!'],
            [
                'admin_id' => $admin->id,
                'isi' => 'Kini pendaftaran, perpanjangan paket, dan pemesanan sesi trainer dapat dilakukan secara online menggunakan QRIS dengan pembaruan status realtime.',
                'tanggal_mulai' => Carbon::today()->subDays(2),
                'tanggal_berakhir' => Carbon::today()->addDays(30),
                'status' => 'aktif',
            ]
        );

        Pengumuman::updateOrCreate(
            ['judul' => 'Maintenance Alat Kardio Bulan Lalu'],
            [
                'admin_id' => $admin->id,
                'isi' => 'Perawatan rutin treadmill dan sepeda statis telah selesai dilaksanakan dengan lancar.',
                'tanggal_mulai' => Carbon::today()->subDays(20),
                'tanggal_berakhir' => Carbon::today()->subDays(10),
                'status' => 'arsip',
            ]
        );
    }
}
