<?php
namespace Database\Seeders;

use App\Models\Kecamatan;
use App\Models\KodePenari;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * DATA PALSU untuk uji beban. Hanya untuk komputer sendiri.
 * Akun: penari-uji-0001@contoh.test, password: password
 * Hapus semuanya: php artisan db:seed --class=HapusDataUjiSeeder
 */
class DataUjiSeeder extends Seeder {
    // Mulai dari angka kecil (misalnya 50) untuk memastikan seeder berjalan, lalu naikkan ke 1300
    private const JUMLAH = 1300;
    private const KOMPOSISI = ['desa' => 0.35, 'umum' => 0.12, 'luar' => 0.07]; // sisanya jalur Sekolah

    private const HURUF = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    private const WARNA = [[139, 30, 45], [110, 20, 39], [201, 150, 43], [120, 90, 60], [60, 90, 110], [70, 110, 80], [100, 70, 120], [150, 80, 60]];

    private const DEPAN = ['Ayu', 'Dewi', 'Siti', 'Nur', 'Putri', 'Sari', 'Rina', 'Indah', 'Lestari', 'Wulan', 'Fitri', 'Anggun', 'Citra',
        'Maya', 'Rani', 'Tika', 'Novi', 'Lia', 'Yuni', 'Eka', 'Dian', 'Rizka', 'Salsa', 'Nabila', 'Aulia', 'Cantika', 'Ratna', 'Sekar', 'Intan', 'Bunga'];
    private const BELAKANG = ['Lestari', 'Anggraini', 'Wulandari', 'Puspita', 'Ningsih', 'Rahayu', 'Maharani', 'Safitri', 'Kusuma', 'Permata',
        'Setiawati', 'Handayani', 'Pratiwi', 'Utami', 'Azahra', 'Syafitri', 'Amelia', 'Febrianti', 'Oktaviani', 'Purnama'];
    private const DESA = ['Rejosari', 'Sidomulyo', 'Tegalrejo', 'Sumberjo', 'Karangharjo', 'Kebaman', 'Bagorejo', 'Wringinputih', 'Sumbersari',
        'Mojosari', 'Kalisat', 'Tamansari', 'Banjarsari', 'Ringintelu', 'Sukorejo', 'Gambiran', 'Karangrejo', 'Sembulung', 'Tampo', 'Bencalukan'];
    private const DUSUN = ['Krajan', 'Sumberejo', 'Tegalan', 'Kebonsari', 'Karanganyar', 'Barat', 'Timur'];
    private const SANGGAR = ['Sanggar Tari Arum', 'Sanggar Sritanjung', 'Sanggar Kembang Dermo', 'Sanggar Gandrung Sari', 'Sanggar Blambangan', 'Sanggar Osing Lestari'];
    private const INSTANSI_UMUM = ['PKK Desa', 'Komunitas Ibu Penari', 'Kelompok Tani Wanita', 'Dharma Wanita', 'Karang Taruna'];
    private const INSTANSI_LUAR = ['Sanggar Seni Daerah', 'Universitas Negeri', 'Dinas Kebudayaan', 'Komunitas Tari'];
    private const LUAR = [
        'Bali' => ['Denpasar', 'Gianyar', 'Badung'], 'Jawa Timur' => ['Sumenep', 'Jember', 'Malang'], 'Nusa Tenggara Barat' => ['Mataram'],
        'Kalimantan Timur' => ['Samarinda'], 'Sumatera Utara' => ['Medan'], 'Jawa Tengah' => ['Semarang'],
        'Sulawesi Selatan' => ['Makassar'], 'Lampung' => ['Bandar Lampung'],
    ];

    public function run(): void {
        if (app()->environment('production')) {
            $this->command->error('Seeder ini tidak boleh dijalankan di production.');
            return;
        }
        if (DB::table('users')->where('email', 'like', 'penari-uji-%@contoh.test')->exists()) {
            $this->command->error('Data uji sudah ada. Hapus dulu dengan: php artisan db:seed --class=HapusDataUjiSeeder');
            return;
        }
        if (!Kecamatan::exists()) $this->call(KecamatanSeeder::class);

        $kecamatan = Kecamatan::all(['id', 'nama', 'kode_singkat']);
        $kelompokId = DB::table('kelompok_luar')->where('kode_singkat', 'UJI')->value('id')
            ?? DB::table('kelompok_luar')->insertGetId(['nama' => 'Uji Beban', 'kode_singkat' => 'UJI', 'created_at' => now(), 'updated_at' => now()]);

        // Susun daftar jalur sesuai komposisi, lalu diacak
        $jumlah = [];
        foreach (self::KOMPOSISI as $jalur => $bagian) $jumlah[$jalur] = (int) round(self::JUMLAH * $bagian);
        $jumlah['sekolah'] = self::JUMLAH - array_sum($jumlah);
        $daftar = [];
        foreach ($jumlah as $jalur => $n) for ($i = 0; $i < $n; $i++) $daftar[] = $jalur;
        shuffle($daftar);

        $sandi = Hash::make('password'); // di-hash sekali saja supaya cepat
        $terpakai = [];
        $mulai = microtime(true);
        $bar = $this->command->getOutput()->createProgressBar(count($daftar));
        $bar->start();

        DB::transaction(function () use ($daftar, $kecamatan, $kelompokId, $sandi, &$terpakai, $bar) {
            foreach ($daftar as $i => $jalur) {
                $no = str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
                $kec = $jalur === 'luar' ? null : $kecamatan->random();
                $waktu = now()->subDays(random_int(0, 13))->subMinutes(random_int(0, 1439));
                $nama = $this->nama();

                // Status campuran. Penari dicabut = kodenya ikut dicabut (sama seperti aturan di aplikasi)
                $acak = random_int(1, 100);
                $status = $acak <= 90 ? 'aktif' : ($acak <= 96 ? 'perlu_ditinjau' : 'dicabut');

                $userId = DB::table('users')->insertGetId([
                    'name' => $nama, 'email' => "penari-uji-$no@contoh.test", 'email_verified_at' => $waktu,
                    'password' => $sandi, 'role' => 'penari', 'created_at' => $waktu, 'updated_at' => $waktu,
                ]);

                $prefix = ($kec?->kode_singkat ?? 'UJI') . '-' . KodePenari::JALUR[$jalur]['huruf'];
                do { $kode = $prefix . '-' . $this->acak(4) . '-' . $this->acak(4); } while (isset($terpakai[$kode]));
                $terpakai[$kode] = true;

                $kodeId = DB::table('kode_penari')->insertGetId([
                    'jalur' => $jalur, 'kecamatan_id' => $kec?->id, 'kelompok_luar_id' => $jalur === 'luar' ? $kelompokId : null,
                    'kode' => $kode, 'status' => $status === 'dicabut' ? 'dicabut' : 'dipakai',
                    'dipakai_oleh' => $userId, 'dipakai_pada' => $waktu, 'created_at' => $waktu, 'updated_at' => $waktu,
                ]);

                // Isian khusus tiap jalur
                $f = ['desa' => null, 'provinsi' => null, 'kota' => null, 'sekolah' => null, 'kelas' => null, 'instansi' => null];
                if ($jalur === 'sekolah') {
                    $umur = random_int(11, 18);
                    $f['sekolah'] = $this->sekolah($kec->nama);
                    $f['kelas'] = (string) random_int(7, 12);
                } elseif ($jalur === 'desa') {
                    $umur = random_int(10, 45);
                    $f['desa'] = $this->pilih(self::DESA);
                    if (random_int(1, 100) <= 60) {
                        $umur = random_int(11, 18);
                        $f['sekolah'] = $this->sekolah($kec->nama);
                        $f['kelas'] = (string) random_int(7, 12);
                    }
                } elseif ($jalur === 'umum') {
                    $umur = random_int(25, 55);
                    if (random_int(0, 1)) $f['instansi'] = $this->pilih(self::INSTANSI_UMUM);
                } else {
                    $umur = random_int(15, 40);
                    $f['provinsi'] = array_rand(self::LUAR);
                    $f['kota'] = $this->pilih(self::LUAR[$f['provinsi']]);
                    if (random_int(1, 100) <= 60) $f['instansi'] = $this->pilih(self::INSTANSI_LUAR);
                }

                $foto = "foto-penari/uji-beban/$no.jpg";
                $this->foto($foto, $i);

                DB::table('penari')->insert(array_merge($f, [
                    'user_id' => $userId, 'kode_penari_id' => $kodeId, 'jalur' => $jalur, 'kecamatan_id' => $kec?->id,
                    'nama' => $nama, 'tanggal_lahir' => now()->subYears($umur)->subDays(random_int(0, 364))->toDateString(),
                    'alamat' => 'Dusun ' . $this->pilih(self::DUSUN) . ' RT ' . random_int(1, 9) . ' RW ' . random_int(1, 5),
                    'no_wa' => '08' . random_int(11, 99) . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
                    'sanggar' => random_int(1, 100) <= 45 ? $this->pilih(self::SANGGAR) : null,
                    'foto' => $foto, 'status' => $status,
                    'catatan' => $status === 'perlu_ditinjau' ? 'Data uji: nama di form beda dengan nama penerima kode' : null,
                    'created_at' => $waktu, 'updated_at' => $waktu,
                ]));

                $bar->advance();
            }
        });

        $bar->finish();
        $this->command->newLine(2);
        $this->command->info(count($daftar) . ' penari uji dibuat dalam ' . round(microtime(true) - $mulai) . ' detik.');
        $this->command->line('Login contoh: penari-uji-0001@contoh.test / password');
    }

    private function pilih(array $a): string { return $a[array_rand($a)]; }

    private function nama(): string {
        $n = $this->pilih(self::DEPAN);
        if (random_int(0, 1)) $n .= ' ' . $this->pilih(self::DEPAN);
        return $n . ' ' . $this->pilih(self::BELAKANG);
    }

    private function sekolah(string $kecamatan): string {
        return $this->pilih(['SDN', 'SMPN', 'SMAN', 'SMKN', 'MTsN']) . ' ' . random_int(1, 3) . ' ' . $kecamatan;
    }

    private function acak(int $n): string {
        $out = '';
        for ($i = 0; $i < $n; $i++) $out .= self::HURUF[random_int(0, strlen(self::HURUF) - 1)];
        return $out;
    }

    // Foto siluet berwarna ukuran 450x600. Jauh lebih kecil dari foto asli (foto asli biasanya puluhan sampai ratusan KB).
    private function foto(string $path, int $urutan): void {
        $im = imagecreatetruecolor(90, 120);
        [$r, $g, $b] = self::WARNA[$urutan % count(self::WARNA)];
        imagefill($im, 0, 0, imagecolorallocate($im, $r, $g, $b));
        $terang = imagecolorallocate($im, min(255, $r + 70), min(255, $g + 70), min(255, $b + 70));
        imagefilledellipse($im, 45, 48, 34, 40, $terang);   // kepala
        imagefilledellipse($im, 45, 112, 74, 60, $terang);  // bahu

        $besar = imagecreatetruecolor(450, 600);
        imagecopyresampled($besar, $im, 0, 0, 0, 0, 450, 600, 90, 120);
        ob_start();
        imagejpeg($besar, null, 80);
        Storage::disk('public')->put($path, ob_get_clean());
        imagedestroy($im);
        imagedestroy($besar);
    }
}