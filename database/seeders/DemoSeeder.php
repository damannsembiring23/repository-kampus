<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\DownloadLog;
use App\Models\Item;
use App\Models\StudyProgram;
use App\Models\User;
use App\Support\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Data contoh repositori (fiktif): karya terbit beragam jenis, antrean verifikasi, dan riwayat unduhan. */
class DemoSeeder extends Seeder
{
    private string $pdf;

    private array $lecturers = [
        '57201' => ['Sari Wulandari, S.Kom., M.T.I.', 'Dr. Andreas Ginting, M.Kom.', 'Maria Tampubolon, S.Kom., M.Kom.'],
        '55201' => ['Dr. Yohana Sitepu, M.T.', 'Rudi Siahaan, S.Kom., M.Eng.'],
        '61201' => ['Dr. Lestari Pane, S.E., M.M.', 'Ricardo Hutabarat, S.E., M.B.A.'],
        '62201' => ['Dewi Lestari, S.E., M.Ak.', 'Dr. Benny Silalahi, Ak., M.Si.'],
        '74201' => ['Hasan Basri, S.H., M.H.', 'Dr. Martha Sinaga, S.H., M.Hum.'],
    ];

    private array $theses = [
        '57201' => [
            ['Sistem Informasi Peminjaman Ruang dan Alat Laboratorium Berbasis Web dengan Notifikasi Otomatis', 'peminjaman ruang, laboratorium, notifikasi, laravel'],
            ['Evaluasi Usability Portal Akademik Mahasiswa Menggunakan System Usability Scale', 'usability, system usability scale, portal akademik'],
            ['Perancangan Dasbor Kinerja Keuangan UMKM Kopi di Kabupaten Karo', 'dasbor, umkm, kopi, business intelligence'],
            ['Analisis Penerimaan E-Learning Menggunakan Technology Acceptance Model', 'technology acceptance model, e-learning, pls-sem'],
            ['Sistem Informasi Bank Sampah Berbasis Android untuk Kelurahan Padang Bulan', 'bank sampah, android, lingkungan'],
        ],
        '55201' => [
            ['Klasifikasi Tingkat Kematangan Buah Jeruk Berbasis Citra Menggunakan CNN', 'cnn, klasifikasi citra, jeruk, deep learning'],
            ['Optimasi Rute Pengiriman Logistik Menggunakan Algoritma Genetika', 'algoritma genetika, rute, logistik, optimasi'],
            ['Analisis Sentimen Ulasan Aplikasi Transportasi Daring dengan Naive Bayes', 'analisis sentimen, naive bayes, text mining'],
            ['Deteksi Serangan DDoS pada Jaringan Kampus Menggunakan Random Forest', 'ddos, random forest, keamanan jaringan, intrusion detection'],
        ],
        '61201' => [
            ['Pengaruh Kualitas Pelayanan terhadap Loyalitas Pelanggan Kedai Kopi di Medan', 'kualitas pelayanan, loyalitas, kedai kopi'],
            ['Strategi Pemasaran Digital UMKM Tenun Ulos di Tapanuli Utara', 'pemasaran digital, umkm, ulos, media sosial'],
            ['Pengaruh Kepemimpinan Transformasional terhadap Kinerja Karyawan Koperasi', 'kepemimpinan transformasional, kinerja, koperasi'],
        ],
        '62201' => [
            ['Analisis Penerapan SAK EMKM pada Laporan Keuangan UMKM Kuliner', 'sak emkm, laporan keuangan, umkm'],
            ['Pengaruh Pemahaman Perpajakan terhadap Kepatuhan Wajib Pajak UMKM', 'perpajakan, kepatuhan, wajib pajak, umkm'],
            ['Evaluasi Sistem Pengendalian Internal Persediaan pada Toko Bangunan', 'pengendalian internal, persediaan, coso'],
        ],
        '74201' => [
            ['Perlindungan Hukum bagi Konsumen Transaksi Elektronik di Lokapasar', 'perlindungan konsumen, transaksi elektronik, lokapasar'],
            ['Kedudukan Hukum Adat Batak dalam Penyelesaian Sengketa Tanah Ulayat', 'hukum adat, tanah ulayat, sengketa'],
            ['Tinjauan Yuridis Perlindungan Data Pribadi dalam Layanan Pinjaman Daring', 'data pribadi, pinjaman daring, yuridis'],
        ],
    ];

    private array $articles = [
        ['Penerapan Metode Scrum pada Pengembangan Sistem Informasi Akademik Perguruan Tinggi Swasta', 'artikel', 'Jurnal Sistem Informasi Nusantara, Vol. 8 No. 2', '57201', 'scrum, sistem informasi akademik, agile', '10.31000/jsin.v8i2.1101'],
        ['Model Prediksi Kelulusan Tepat Waktu Mahasiswa Berbasis Decision Tree', 'artikel', 'Jurnal Informatika dan Komputasi, Vol. 12 No. 1', '55201', 'prediksi kelulusan, decision tree, data mining', '10.31000/jik.v12i1.2207'],
        ['Literasi Digital Pelaku UMKM Desa: Studi Pendampingan di Kabupaten Deli Serdang', 'pengabdian', null, '61201', 'literasi digital, umkm, pengabdian masyarakat', null],
        ['Pengembangan Instrumen Evaluasi Kepuasan Layanan Akademik Berbasis Servqual', 'penelitian', null, '57201', 'servqual, kepuasan, layanan akademik', null],
        ['Analisis Kesiapan Desa Menuju Layanan Administrasi Daring', 'prosiding', 'Prosiding Seminar Nasional Teknologi dan Masyarakat 2025', '57201', 'desa digital, e-government, kesiapan', null],
        ['Akuntabilitas Pengelolaan Dana Desa: Bukti dari Tiga Kabupaten di Sumatera Utara', 'artikel', 'Jurnal Akuntansi Publik Indonesia, Vol. 5 No. 1', '62201', 'dana desa, akuntabilitas, akuntansi sektor publik', '10.31000/japi.v5i1.3301'],
    ];

    private array $students = ['Nadia Putri Siregar', 'Kevin Simatupang', 'Ahmad Fauzi', 'Bella Simanjuntak', 'Christian Tarigan', 'Dinda Ayu Lestari', 'Erwin Saragih', 'Fitri Handayani', 'Gilang Ramadhan', 'Hana Nasution', 'Irfan Hakim Lubis', 'Josephine Manurung', 'Lukas Purba', 'Melati Sembiring', 'Nico Pardede', 'Olivia Hutapea', 'Putra Damanik', 'Rahel Situmorang'];

    public function run(): void
    {
        $this->pdf = Pdf::render('pdf.sample-document', ['title' => 'Naskah contoh repositori']);
        $librarian = UserSeeder::make('pustakawan@kampus.test', 'Agustina Pasaribu, S.IP.', 'pustakawan');
        $dosen = UserSeeder::make('dosen@kampus.test', 'Sari Wulandari, S.Kom., M.T.I.', 'dosen');
        $si = StudyProgram::where('code', '57201')->first();
        $dosen->update(['identity_number' => '0121088503', 'study_program_id' => $si->id]);
        $programs = StudyProgram::all()->keyBy('code');

        $n = 0;
        $published = collect();
        foreach ($this->theses as $code => $list) {
            foreach ($list as $k => [$title, $keywords]) {
                $name = $this->students[$n % count($this->students)];
                $nim = sprintf('21%s%03d', substr($code, 2), 100 + $n);
                $email = $n === 0 ? 'mahasiswa@kampus.test' : $nim.'@student.kampus.test';
                $student = UserSeeder::make($email, $name, 'mahasiswa');
                $student->update(['identity_number' => $nim, 'study_program_id' => $programs[$code]->id]);
                $year = 2023 + ($n % 4);
                if ($year > 2026) {
                    $year = 2026;
                }
                $item = $this->item($student, [
                    'type' => 'skripsi', 'title' => $title, 'keywords' => explode(', ', $keywords), 'year' => $year, 'study_program_id' => $programs[$code]->id,
                    'pages' => 80 + ($n * 7) % 60, 'license' => 'CC BY-NC 4.0',
                    'access' => match ($n % 7) { 3 => 'campus', 5 => 'embargo', default => 'open' },
                    'embargo_until' => $n % 7 === 5 ? now()->addMonths(10)->toDateString() : null,
                ], [[$name, $nim]], array_map(fn ($l) => [$l, null], array_slice($this->lecturers[$code], $k % 2, 2)));
                $published->push($this->publish($item, $librarian, now()->subDays(400 - $n * 20)));
                $n++;
            }
        }
        foreach ($this->articles as $k => [$title, $type, $publisher, $code, $keywords, $doi]) {
            $authors = array_map(fn ($l) => [$l, null], array_slice($this->lecturers[$code], 0, 2));
            $item = $this->item($dosen, [
                'type' => $type, 'title' => $title, 'keywords' => explode(', ', $keywords), 'year' => 2024 + $k % 3, 'study_program_id' => $programs[$code]->id,
                'pages' => 12 + $k * 2, 'publisher' => $publisher, 'doi' => $doi, 'license' => 'CC BY 4.0', 'access' => 'open',
            ], $authors, []);
            $published->push($this->publish($item, $librarian, now()->subDays(300 - $k * 40)));
        }

        // Riwayat unduhan 12 bulan terakhir.
        foreach ($published as $i => $item) {
            $file = $item->files()->where('kind', 'fulltext')->first();
            $count = 6 + (($i * 37) % 70);
            for ($d = 0; $d < $count; $d++) {
                DownloadLog::create(['item_id' => $item->id, 'item_file_id' => $file->id, 'visitor' => hash('sha256', 'v'.$i.'-'.$d),
                    'created_at' => now()->subDays(($d * 53 + $i * 11) % 360)->setTime(9 + $d % 10, 0)]);
            }
            $file->update(['downloads' => $count]);
            $item->update(['downloads' => $count, 'views' => $count * 3 + ($i * 13) % 40]);
        }

        // Antrean verifikasi dan status lain.
        $queue = [
            ['Rancang Bangun Aplikasi Pemantauan Kehadiran Karyawan Berbasis Lokasi', '57201', 'presensi, geolokasi, aplikasi mobile', 2, 'submitted', 'open'],
            ['Sistem Rekomendasi Destinasi Wisata Danau Toba Berbasis Content-Based Filtering', '55201', 'sistem rekomendasi, content-based filtering, pariwisata', 1, 'submitted', 'embargo'],
            ['Pengaruh Harga dan Promosi terhadap Keputusan Pembelian Produk Lokal', '61201', 'harga, promosi, keputusan pembelian', 4, 'submitted', 'open'],
            ['Audit Keamanan Jaringan Nirkabel Kampus Menggunakan Framework OWASP', '55201', 'audit keamanan, owasp, jaringan nirkabel', 9, 'revision', 'open'],
        ];
        foreach ($queue as $q => [$title, $code, $keywords, $daysAgo, $status, $access]) {
            $name = $this->students[($n + $q) % count($this->students)].' '.['Jr.', '', '', ''][$q];
            $nim = sprintf('22%s%03d', substr($code, 2), 300 + $q);
            $student = UserSeeder::make($nim.'@student.kampus.test', trim($name), 'mahasiswa');
            $student->update(['identity_number' => $nim, 'study_program_id' => $programs[$code]->id]);
            $item = $this->item($student, [
                'type' => 'skripsi', 'title' => $title, 'keywords' => explode(', ', $keywords), 'year' => 2026, 'study_program_id' => $programs[$code]->id, 'pages' => 96,
                'license' => 'CC BY-NC 4.0', 'access' => $access, 'embargo_until' => $access === 'embargo' ? now()->addYear()->toDateString() : null,
            ], [[trim($name), $nim]], [[$this->lecturers[$code][0], null]]);
            $item->update(['status' => $status, 'submitted_at' => now()->subDays($daysAgo),
                'verification_note' => $status === 'revision' ? 'Lembar pengesahan belum bertanda tangan pembimbing kedua, dan abstrak bahasa Inggris belum ada.' : null]);
        }
        $draft = $this->item($dosen, ['type' => 'penelitian', 'title' => 'Pemetaan Kompetensi Digital Mahasiswa Baru Lintas Program Studi', 'keywords' => ['kompetensi digital', 'mahasiswa baru'], 'year' => 2026, 'study_program_id' => $si->id, 'license' => 'CC BY 4.0', 'access' => 'open'], [[$dosen->name, '0121088503']], [], false);

        Announcement::create(['title' => 'Unggah mandiri skripsi untuk syarat bebas pustaka', 'category' => 'akademik', 'author_id' => $librarian->id, 'is_published' => true, 'published_at' => now()->subDays(5),
            'body' => "Mahasiswa yang sudah lulus sidang mengunggah skripsi melalui menu Unggahan saya.\nSiapkan naskah lengkap PDF dan berkas abstrak beserta lembar pengesahan bertanda tangan. Verifikasi paling lama 3 hari kerja; batas kemiripan naskah ".config('kampus.max_similarity').'%.']);
        Announcement::create(['title' => 'Repositori kini menyediakan format sitasi APA, IEEE, dan BibTeX', 'category' => 'umum', 'author_id' => $librarian->id, 'is_published' => true, 'published_at' => now()->subDays(30),
            'body' => "Setiap halaman karya kini menampilkan sitasi siap salin dan berkas .bib untuk pengelola referensi.\nMetadata juga dibaca mesin pencari akademik sehingga karya lebih mudah ditemukan."]);
    }

    private function item(User $submitter, array $attrs, array $authors, array $advisors, bool $withFiles = true): Item
    {
        $abstract = 'Penelitian ini membahas '.mb_strtolower($attrs['title']).'. Permasalahan yang diangkat berangkat dari kebutuhan nyata di lapangan dan kajian penelitian terdahulu. '
            .'Data dikumpulkan melalui observasi, wawancara, dan kuesioner, kemudian dianalisis sesuai metode yang dipilih. '
            .'Hasil penelitian menunjukkan temuan yang relevan bagi pengambil keputusan, disertai keterbatasan penelitian dan saran untuk penelitian berikutnya.';
        $item = Item::create($attrs + ['submitter_id' => $submitter->id, 'abstract' => $abstract, 'status' => 'draft', 'language' => 'id',
            'abstract_en' => 'This study examines the topic described in the title using field data and a suitable analysis method, and reports findings, limitations, and recommendations.']);
        foreach ($authors as $i => [$name, $id]) {
            $item->people()->create(['name' => $name, 'identity_number' => $id, 'role' => 'author', 'position' => $i + 1]);
        }
        foreach ($advisors as $i => [$name, $id]) {
            $item->people()->create(['name' => $name, 'identity_number' => $id, 'role' => 'advisor', 'position' => $i + 1]);
        }
        if ($withFiles) {
            foreach (array_filter(['fulltext' => 'Naskah lengkap', 'abstract' => $item->isFinalWork() ? 'Abstrak & halaman depan' : null]) as $kind => $label) {
                $path = 'items/'.$item->id.'/'.$kind.'.pdf';
                Storage::disk('local')->put($path, $this->pdf);
                $item->files()->create(['kind' => $kind, 'label' => $label, 'path' => $path, 'name' => Str::slug(Str::limit($item->title, 40, '')).'-'.$kind.'.pdf', 'size' => strlen($this->pdf) * ($kind === 'fulltext' ? 180 : 12)]);
            }
        }

        return $item;
    }

    private function publish(Item $item, User $librarian, $at): Item
    {
        static $seq = [];
        $seq[$item->year] = ($seq[$item->year] ?? 0) + 1;
        $item->update([
            'status' => 'published', 'submitted_at' => $at->copy()->subDays(2), 'published_at' => $at, 'verified_by' => $librarian->id,
            'similarity' => 8 + ($item->id * 3) % 15,
            'slug' => Str::limit(Str::slug($item->title), 150, '').'-'.$item->id,
            'handle' => sprintf('%s/%d.%04d', config('kampus.handle_prefix'), $item->year, $seq[$item->year]),
            'receipt_code' => $item->isFinalWork() ? strtoupper(Str::random(10)) : null,
        ]);

        return $item;
    }
}
