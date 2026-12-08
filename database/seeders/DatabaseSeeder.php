<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Seeder hanya dijalankan pada environment lokal.
        if (! app()->environment('local')) {
            return;
        }

        // ========================================
        // 0. SIAPKAN SUMBER GAMBAR DOKUMEN DUMMY
        // ========================================
        $sourceImagePath = database_path('seeders/dummy-document.jpeg');
        $imageContents = File::exists($sourceImagePath)
            ? File::get($sourceImagePath)
            : '';
        $fileSize = strlen($imageContents);
        $sha256 = hash('sha256', $imageContents);

        $attachVerificationDocument = function (
            User $user,
            string $documentType,
            string $originalName,
            string $status,
            int $adminId,
        ) use ($imageContents, $fileSize, $sha256): void {
            $storagePath = "verifications/{$user->id}/dummy-document.jpeg";

            if ($imageContents !== '') {
                Storage::disk('local')->put($storagePath, $imageContents);
            }

            DB::table('verification_documents')->updateOrInsert(
                [
                    'user_id' => $user->id,
                    'document_type' => $documentType,
                ],
                [
                    'disk' => 'local',
                    'storage_path' => $storagePath,
                    'original_name' => $originalName,
                    'mime_type' => 'image/jpeg',
                    'file_size' => $fileSize > 0 ? $fileSize : 140190,
                    'sha256' => $sha256,
                    'status' => $status,
                    'review_notes' => null,
                    'reviewed_by' => $status === 'approved' ? $adminId : null,
                    'reviewed_at' => $status === 'approved' ? now() : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        };

        // ========================================
        // 1. AKUN UTAMA ADMIN KARSA NURSA
        // ========================================
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Administrator KarsaNursa',
                'role' => 'admin',
                'phone' => '081234567800',
                'verification_status' => 'approved',
                'password' => Hash::make('Admin123!'),
            ],
        );

        $admin->forceFill([
            'email_verified_at' => now(),
            'verified_at' => now(),
        ])->save();

        // ========================================
        // 2. AKUN UTAMA PEMILIK UMKM + 20 TUGAS pending_review
        // ========================================
        $employer = User::query()->updateOrCreate(
            ['email' => 'umkm@gmail.com'],
            [
                'name' => 'Muhammad Ghazali',
                'role' => 'employer',
                'phone' => '081234567802',
                'verification_status' => 'approved',
                'password' => Hash::make('Password'),
            ],
        );

        $employer->forceFill([
            'email_verified_at' => now(),
            'verified_at' => now(),
        ])->save();

        $mainBusiness = Business::query()->updateOrCreate(
            ['user_id' => $employer->id],
            [
                'name' => 'UMKM Muhammad Ghazali',
                'document_type' => 'nib',
                'category' => 'Kuliner',
                'address' => 'Jl. Ketintang Baru No. 12, Surabaya',
            ],
        );

        $attachVerificationDocument(
            $employer,
            'surat_usaha',
            'Surat Usaha UMKM Muhammad Ghazali.jpeg',
            'approved',
            $admin->id,
        );

        $ghazaliTasks = [
            [
                'title' => 'Bantu bungkus 250 nasi kotak acara syukuran',
                'category' => 'Katering',
                'description' => 'Menyusun nasi, lauk pauk, sambal, dan sendok ke dalam dus kemasan katering dengan rapi dan higienis.',
                'requirements' => 'Teliti, menjaga kebersihan tangan, dan mampu bekerja cepat dalam tim.',
                'instructions' => 'Datang 15 menit sebelum jadwal mulai, gunakan penutup kepala yang disediakan di lokasi.',
                'location_address' => 'Jl. Raya Tenggilis Mejoyo No. 34, Surabaya',
                'latitude' => -7.3204500,
                'longitude' => 112.7523100,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 08:00:00',
                'ends_at' => '2027-01-12 12:00:00',
                'worker_quota' => 3,
                'wage_amount' => 90000,
            ],
            [
                'title' => 'Distribusi paket hampers kue kering area Ketintang',
                'category' => 'Logistik & Pengiriman',
                'description' => 'Membantu pengecekan label alamat dan pengantaran paket hampers ke pelanggan di area Surabaya Selatan.',
                'requirements' => 'Memiliki kendaraan bermotor pribadi dan memahami rute area Ketintang - Gayungan.',
                'instructions' => 'Cek kelengkapan kartu ucapan pada setiap kotak sebelum berangkat mengantar.',
                'location_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
                'latitude' => -7.3125400,
                'longitude' => 112.7291200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 09:00:00',
                'ends_at' => '2027-01-12 14:00:00',
                'worker_quota' => 2,
                'wage_amount' => 110000,
            ],
            [
                'title' => 'Persiapan bahan & kupas bumbu prasmanan 150 porsi',
                'category' => 'Katering',
                'description' => 'Membantu mencuci sayuran, mengupas bawang, dan menata wadah prasmanan sebelum acara dimulai.',
                'requirements' => 'Terbiasa membantu pekerjaan dapur dan menjaga kerapian area kerja.',
                'instructions' => 'Peralatan pisau dan wadah sudah disiapkan di dapur utama.',
                'location_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
                'latitude' => -7.3125400,
                'longitude' => 112.7291200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 07:00:00',
                'ends_at' => '2027-01-12 11:00:00',
                'worker_quota' => 3,
                'wage_amount' => 85000,
            ],
            [
                'title' => 'Bantu tempel stiker & packing 500 botol minuman kemasan',
                'category' => 'Packing & Produksi',
                'description' => 'Menempelkan label merek pada botol kemasan, menyegel tutup botol, dan menyusun ke kardus pengiriman.',
                'requirements' => 'Cekatan, teliti agar stiker terpasang lurus dan tidak bergelembung.',
                'instructions' => 'Kerjakan di ruang produksi sesuai urutan batch produksi.',
                'location_address' => 'Jl. Ketintang Madya No. 40, Surabaya',
                'latitude' => -7.3156800,
                'longitude' => 112.7263400,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 09:00:00',
                'ends_at' => '2027-01-12 13:00:00',
                'worker_quota' => 2,
                'wage_amount' => 80000,
            ],
            [
                'title' => 'Pramusaji harian acara resepsi gedung Gayungsari',
                'category' => 'Acara & Operasional',
                'description' => 'Menjaga stan makanan, mengisi ulang piring saji, dan merapikan peralatan makan tamu.',
                'requirements' => 'Berpenampilan rapi, sopan, memakai celana panjang hitam dan sepatu tertutup.',
                'instructions' => 'Lapor ke koordinator katering setibanya di lokasi gedung.',
                'location_address' => 'Jl. Gayungsari Barat No. 45, Surabaya',
                'latitude' => -7.3341200,
                'longitude' => 112.7214500,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 10:00:00',
                'ends_at' => '2027-01-12 15:00:00',
                'worker_quota' => 4,
                'wage_amount' => 115000,
            ],
            [
                'title' => 'Stock opname & penataan ulang stok bahan baku akhir tahun',
                'category' => 'Ritel & Gudang',
                'description' => 'Menghitung stok bahan masuk-keluar, mengecek tanggal kedaluwarsa, dan merapikan rak penyimpanan.',
                'requirements' => 'Teliti dalam menghitung dan mencatat jumlah dus/kemasan.',
                'instructions' => 'Gunakan lembar cek stok yang diberikan penanggung jawab gudang.',
                'location_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
                'latitude' => -7.3125400,
                'longitude' => 112.7291200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 08:00:00',
                'ends_at' => '2027-01-12 13:00:00',
                'worker_quota' => 2,
                'wage_amount' => 105000,
            ],
            [
                'title' => 'Penjaga stan bazar kuliner akhir tahun di Jemursari',
                'category' => 'Ritel & Gudang',
                'description' => 'Menata display produk, melayani pembeli dengan ramah, dan mencatat transaksi penjualan harian.',
                'requirements' => 'Ramah, jujur, dan terbiasa menghitung uang kembalian dengan cepat.',
                'instructions' => 'Catat setiap item terjual di buku kas stan.',
                'location_address' => 'Jl. Jemursari No. 112, Surabaya',
                'latitude' => -7.3179200,
                'longitude' => 112.7425600,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 14:00:00',
                'ends_at' => '2027-01-12 19:00:00',
                'worker_quota' => 2,
                'wage_amount' => 100000,
            ],
            [
                'title' => 'Admin rekap pesanan online & cetak resi pengiriman',
                'category' => 'Administrasi & Kasir',
                'description' => 'Mencatat order masuk dari WhatsApp, mencetak label resi, dan menyiapkan paket untuk kurir.',
                'requirements' => 'Terbiasa menggunakan komputer/spreadsheet dasar dan teliti alamat pengiriman.',
                'instructions' => 'Perangkat laptop dan printer thermal sudah disediakan di tempat.',
                'location_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
                'latitude' => -7.3125400,
                'longitude' => 112.7291200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 09:00:00',
                'ends_at' => '2027-01-12 14:00:00',
                'worker_quota' => 1,
                'wage_amount' => 105000,
            ],
            [
                'title' => 'Bantu lipat dus snack & tata 300 kotak kue pagi',
                'category' => 'Katering',
                'description' => 'Melipat kotak snack box dan mengisi 3 macam kue basah serta air mineral sesuai pesanan instansi.',
                'requirements' => 'Hadir tepat waktu pukul 06.00 WIB dan menjaga kebersihan.',
                'instructions' => 'Pastikan setiap kue sudah terbungkus plastik individual sebelum masuk dus.',
                'location_address' => 'Jl. Wonokromo Tengah No. 19, Surabaya',
                'latitude' => -7.3021500,
                'longitude' => 112.7358900,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 06:00:00',
                'ends_at' => '2027-01-12 10:00:00',
                'worker_quota' => 3,
                'wage_amount' => 90000,
            ],
            [
                'title' => 'Timbang & kemas vakum 150 bungkus frozen food',
                'category' => 'Packing & Produksi',
                'description' => 'Menimbang produk olahan beku per 500 gram dan menyegel kemasan menggunakan mesin vacuum sealer.',
                'requirements' => 'Teliti membaca timbangan digital dan menjaga higienitas produk.',
                'instructions' => 'Gunakan sarung tangan plastik food-grade yang tersedia di meja kerja.',
                'location_address' => 'Jl. Siwalankerto Timur No. 23, Surabaya',
                'latitude' => -7.3389200,
                'longitude' => 112.7396100,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 08:00:00',
                'ends_at' => '2027-01-12 12:00:00',
                'worker_quota' => 2,
                'wage_amount' => 85000,
            ],
            [
                'title' => 'Pembersihan & sanitasi area dapur produksi pasca pesanan besar',
                'category' => 'Jasa Kebersihan',
                'description' => 'Mencuci peralatan masak besar, mengepel lantai dapur, dan mensterilkan meja persiapan.',
                'requirements' => 'Rajin, teliti pada kebersihan sudut ruangan, dan fisik prima.',
                'instructions' => 'Sabun pembersih dan perlengkapan pel sudah tersedia di gudang alat.',
                'location_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
                'latitude' => -7.3125400,
                'longitude' => 112.7291200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 13:00:00',
                'ends_at' => '2027-01-12 17:00:00',
                'worker_quota' => 2,
                'wage_amount' => 85000,
            ],
            [
                'title' => 'Kru stan minuman & kasir event malam tahun baru',
                'category' => 'Kuliner & Kafe',
                'description' => 'Membantu penyajian minuman dingin, menyiapkan es batu & cup, serta melayani pembeli di stan.',
                'requirements' => 'Komunikatif, cepat tanggap saat antrean ramai, dan jujur.',
                'instructions' => 'Briefing singkat 20 menit sebelum acara dimulai pukul 17.00 WIB.',
                'location_address' => 'Jl. Darmo Permai Selatan No. 61, Surabaya',
                'latitude' => -7.2845100,
                'longitude' => 112.6941200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 17:00:00',
                'ends_at' => '2027-01-12 22:00:00',
                'worker_quota' => 3,
                'wage_amount' => 130000,
            ],
            [
                'title' => 'Bongkar muat & penyusunan 120 karton bahan baku kering',
                'category' => 'Logistik & Pengiriman',
                'description' => 'Memindahkan karton tepung, gula, dan minyak goreng dari mobil boks ke rak palet gudang.',
                'requirements' => 'Fisik kuat dan mampu bekerja sama mengatur urutan FIFO barang.',
                'instructions' => 'Susun karton maksimal 5 tumpuk per palet kayu.',
                'location_address' => 'Jl. Rungkut Industri III No. 7, Surabaya',
                'latitude' => -7.3284100,
                'longitude' => 112.7618200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 08:00:00',
                'ends_at' => '2027-01-12 12:00:00',
                'worker_quota' => 3,
                'wage_amount' => 95000,
            ],
            [
                'title' => 'Pengemasan sambal botol & pemasangan segel shrink',
                'category' => 'Packing & Produksi',
                'description' => 'Mengisi botol sambal ukuran 200ml, memasang segel plastik heat-gun, dan mengecek berat bersih.',
                'requirements' => 'Teliti, higienis, dan hati-hati menggunakan alat pemanas segel.',
                'instructions' => 'Pastikan tutup botol terpasang rapat sebelum dipasang plastik segel.',
                'location_address' => 'Jl. Menanggal Indah No. 9, Surabaya',
                'latitude' => -7.3431800,
                'longitude' => 112.7254100,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 09:00:00',
                'ends_at' => '2027-01-12 14:00:00',
                'worker_quota' => 2,
                'wage_amount' => 95000,
            ],
            [
                'title' => 'Kurir pengantaran pesanan tumpeng & katering siang',
                'category' => 'Logistik & Pengiriman',
                'description' => 'Mengantar paket tumpeng mini dan nasi kotak ke 6 titik kantor di area Surabaya Pusat dan Selatan.',
                'requirements' => 'Memiliki sepeda motor dengan rak belakang/box dan SIM C aktif.',
                'instructions' => 'Minta tanda tangan penerima pada lembar surat jalan di setiap lokasi.',
                'location_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
                'latitude' => -7.3125400,
                'longitude' => 112.7291200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 09:30:00',
                'ends_at' => '2027-01-12 13:30:00',
                'worker_quota' => 2,
                'wage_amount' => 110000,
            ],
            [
                'title' => 'Asisten dapur produksi gorengan & camilan acara kampus',
                'category' => 'Katering',
                'description' => 'Membantu proses penirisan minyak, penataan camilan ke nampan, dan pengemasan ke dalam boks.',
                'requirements' => 'Cekatan, tahan bekerja di area dapur, dan menjaga kebersihan.',
                'instructions' => 'Gunakan celemek dan sarung tangan yang telah disediakan.',
                'location_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
                'latitude' => -7.3125400,
                'longitude' => 112.7291200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 07:00:00',
                'ends_at' => '2027-01-12 11:00:00',
                'worker_quota' => 2,
                'wage_amount' => 85000,
            ],
            [
                'title' => 'Penyusunan merchandise & goodie bag seminar UMKM',
                'category' => 'Packing & Produksi',
                'description' => 'Memasukkan brosur katalog, sampel produk kemasan mini, dan kupon promo ke dalam 300 goodie bag.',
                'requirements' => 'Rapi, teliti menghitung kelengkapan isi setiap tas.',
                'instructions' => 'Ikat pita pada setiap goodie bag yang telah terisi lengkap.',
                'location_address' => 'Jl. Gubeng Kertajaya VII No. 14, Surabaya',
                'latitude' => -7.2741800,
                'longitude' => 112.7568900,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 09:00:00',
                'ends_at' => '2027-01-12 13:00:00',
                'worker_quota' => 3,
                'wage_amount' => 85000,
            ],
            [
                'title' => 'Penataan dekorasi meja & perlengkapan acara gathering',
                'category' => 'Acara & Operasional',
                'description' => 'Membantu pemasangan taplak meja, penataan kursi tamu, dan penempatan papan petunjuk acara.',
                'requirements' => 'Komunikatif, rapi, dan mampu mengikuti arahan koordinator lapangan.',
                'instructions' => 'Hadir tepat waktu untuk pemasangan sebelum tamu undangan datang.',
                'location_address' => 'Jl. Ngagel Jaya Selatan No. 54, Surabaya',
                'latitude' => -7.2943100,
                'longitude' => 112.7531400,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 08:00:00',
                'ends_at' => '2027-01-12 13:00:00',
                'worker_quota' => 3,
                'wage_amount' => 100000,
            ],
            [
                'title' => 'Input data inventaris & pelabelan barcode produk baru',
                'category' => 'Administrasi & Kasir',
                'description' => 'Menempelkan label harga barcode pada 400 kemasan produk dan mencocokkan daftar stok di sistem.',
                'requirements' => 'Teliti membaca kode SKU dan terbiasa menggunakan scanner barcode.',
                'instructions' => 'Pisahkan produk yang labelnya belum terbaca scanner.',
                'location_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
                'latitude' => -7.3125400,
                'longitude' => 112.7291200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 09:00:00',
                'ends_at' => '2027-01-12 14:00:00',
                'worker_quota' => 2,
                'wage_amount' => 95000,
            ],
            [
                'title' => 'Pencucian & pengeringan perlengkapan katering pasca acara',
                'category' => 'Jasa Kebersihan',
                'description' => 'Mencuci piring saji, pemanas prasmanan (chafing dish), dan sendok garpu lalu menyusun ke kontainer.',
                'requirements' => 'Teliti memastikan peralatan bersih bebas minyak dan kering sebelum disimpan.',
                'instructions' => 'Kelompokkan peralatan berdasarkan jenisnya ke dalam boks kontainer.',
                'location_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
                'latitude' => -7.3125400,
                'longitude' => 112.7291200,
                'attendance_radius_meters' => 150,
                'application_deadline' => '2027-01-11 18:00:00',
                'starts_at' => '2027-01-12 13:00:00',
                'ends_at' => '2027-01-12 17:00:00',
                'worker_quota' => 3,
                'wage_amount' => 90000,
            ],
        ];

        foreach ($ghazaliTasks as $index => $taskData) {
            Task::query()->updateOrCreate(
                [
                    'business_id' => $mainBusiness->id,
                    'title' => $taskData['title'],
                ],
                [
                    'category' => $taskData['category'],
                    'description' => $taskData['description'],
                    'requirements' => $taskData['requirements'],
                    'instructions' => $taskData['instructions'],
                    'location_address' => $taskData['location_address'],
                    'latitude' => $taskData['latitude'],
                    'longitude' => $taskData['longitude'],
                    'attendance_radius_meters' => $taskData['attendance_radius_meters'],
                    'application_deadline' => $taskData['application_deadline'],
                    'starts_at' => $taskData['starts_at'],
                    'ends_at' => $taskData['ends_at'],
                    'worker_quota' => $taskData['worker_quota'],
                    'wage_amount' => $taskData['wage_amount'],
                    'status' => 'pending_review',
                    'submitted_at' => now()->subMinutes(20 - $index),
                    'reviewed_at' => null,
                    'reviewed_by' => null,
                    'published_at' => null,
                ],
            );
        }

        // ========================================
        // 3. AKUN UTAMA PEKERJA (WORKER)
        // ========================================
        $worker = User::query()->updateOrCreate(
            ['email' => 'worker@gmail.com'],
            [
                'name' => 'Muhammad Nurudin',
                'role' => 'worker',
                'phone' => '081234567801',
                'verification_status' => 'approved',
                'password' => Hash::make('Password'),
            ],
        );

        $worker->forceFill([
            'email_verified_at' => now(),
            'verified_at' => now(),
        ])->save();

        WorkerProfile::query()->updateOrCreate(
            ['user_id' => $worker->id],
            [
                'identity_type' => 'ktp',
                'address' => 'Jl. Raya Tenggilis Mejoyo No. 34, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210493821',
                'account_holder_name' => 'Muhammad Nuruddin Yusuf Ardin',
            ],
        );

        $attachVerificationDocument(
            $worker,
            'ktp',
            'KTP_Muhammad Nurudin.jpeg',
            'approved',
            $admin->id,
        );

        // ========================================
        // 4. DATA DUMMY 10 AKUN UMKM + DOKUMEN USAHA (SEMUA APPROVED)
        // ========================================
        $dummyEmployers = [
            [
                'name' => 'Siti Aminah',
                'email' => 'umkm1@gmail.com',
                'phone' => '081330100101',
                'status' => 'approved',
                'business_name' => 'Dapur Bu Aminah Catering',
                'document_type' => 'nib',
                'category' => 'Kuliner',
                'address' => 'Jl. Gayungsari Barat No. 45, Surabaya',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'umkm2@gmail.com',
                'phone' => '081330100102',
                'status' => 'approved',
                'business_name' => 'Kopi Sudut Ketintang',
                'document_type' => 'nib',
                'category' => 'Minuman & Kafe',
                'address' => 'Jl. Ketintang Madya No. 88, Surabaya',
            ],
            [
                'name' => 'Rina Marlina',
                'email' => 'umkm3@gmail.com',
                'phone' => '081330100103',
                'status' => 'approved',
                'business_name' => 'Kilau Bersih Laundry Express',
                'document_type' => 'sku',
                'category' => 'Jasa Kebersihan',
                'address' => 'Jl. Wonokromo Tengah No. 19, Surabaya',
            ],
            [
                'name' => 'Hendra Wijaya',
                'email' => 'umkm4@gmail.com',
                'phone' => '081330100104',
                'status' => 'approved',
                'business_name' => 'Toko Kelontong & Grosir Wijaya',
                'document_type' => 'nib',
                'category' => 'Ritel & Logistik',
                'address' => 'Jl. Rungkut Industri III No. 7, Surabaya',
            ],
            [
                'name' => 'Dewi Kartika',
                'email' => 'umkm5@gmail.com',
                'phone' => '081330100105',
                'status' => 'approved',
                'business_name' => 'Kartika Bakery & Kue Basah',
                'document_type' => 'nib',
                'category' => 'Kuliner',
                'address' => 'Jl. Jemursari No. 112, Surabaya',
            ],
            [
                'name' => 'Agus Setiawan',
                'email' => 'umkm6@gmail.com',
                'phone' => '081330100106',
                'status' => 'approved',
                'business_name' => 'Konveksi Jahit Nusantara',
                'document_type' => 'nib',
                'category' => 'Fesyen & Kerajinan',
                'address' => 'Jl. Ngagel Jaya Selatan No. 54, Surabaya',
            ],
            [
                'name' => 'Nurul Hidayah',
                'email' => 'umkm7@gmail.com',
                'phone' => '081330100107',
                'status' => 'approved',
                'business_name' => 'Hidayah Frozen Food & Sembako',
                'document_type' => 'sku',
                'category' => 'Ritel & Logistik',
                'address' => 'Jl. Siwalankerto Timur No. 23, Surabaya',
            ],
            [
                'name' => 'Fajar Pratama',
                'email' => 'umkm8@gmail.com',
                'phone' => '081330100108',
                'status' => 'approved',
                'business_name' => 'Percetakan & Sablon Kilat',
                'document_type' => 'nib',
                'category' => 'Percetakan & Kreatif',
                'address' => 'Jl. Gubeng Kertajaya VII No. 14, Surabaya',
            ],
            [
                'name' => 'Lestari Handayani',
                'email' => 'umkm9@gmail.com',
                'phone' => '081330100109',
                'status' => 'approved',
                'business_name' => 'Florist & Dekorasi Lestari',
                'document_type' => 'sku',
                'category' => 'Acara & Dekorasi',
                'address' => 'Jl. Darmo Permai Selatan No. 61, Surabaya',
            ],
            [
                'name' => 'Eko Prasetyo',
                'email' => 'umkm10@gmail.com',
                'phone' => '081330100110',
                'status' => 'approved',
                'business_name' => 'Warung Sambal Bakar Cak Eko',
                'document_type' => 'nib',
                'category' => 'Kuliner',
                'address' => 'Jl. Menanggal Indah No. 9, Surabaya',
            ],
        ];

        foreach ($dummyEmployers as $item) {
            $user = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'role' => 'employer',
                    'phone' => $item['phone'],
                    'verification_status' => $item['status'],
                    'password' => Hash::make('Password'),
                ],
            );

            $user->forceFill([
                'email_verified_at' => now(),
                'verified_at' => now(),
            ])->save();

            Business::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => $item['business_name'],
                    'document_type' => $item['document_type'],
                    'category' => $item['category'],
                    'address' => $item['address'],
                ],
            );

            $attachVerificationDocument(
                $user,
                'surat_usaha',
                "Surat Usaha {$item['business_name']}.jpeg",
                $item['status'],
                $admin->id,
            );
        }

        // ========================================
        // 5. DATA DUMMY 10 AKUN WORKER + DOKUMEN IDENTITAS & REKENING BCA (SEMUA APPROVED)
        // ========================================
        $dummyWorkers = [
            [
                'name' => 'Ahmad Fauzi',
                'email' => 'worker1@gmail.com',
                'phone' => '085730200201',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Ketintang Barat No. 18, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551001',
                'account_holder_name' => 'Ahmad Fauzi',
            ],
            [
                'name' => 'Putri Rahmawati',
                'email' => 'worker2@gmail.com',
                'phone' => '085730200202',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Wonocolo Pabrik Kulit No. 42, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551002',
                'account_holder_name' => 'Putri Rahmawati',
            ],
            [
                'name' => 'Rizky Ramadhan',
                'email' => 'worker3@gmail.com',
                'phone' => '085730200203',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Karah Indah Blok D No. 11, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551003',
                'account_holder_name' => 'Rizky Ramadhan',
            ],
            [
                'name' => 'Nadia Safitri',
                'email' => 'worker4@gmail.com',
                'phone' => '085730200204',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Margorejo Sawah No. 27, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551004',
                'account_holder_name' => 'Nadia Safitri',
            ],
            [
                'name' => 'Dimas Saputra',
                'email' => 'worker5@gmail.com',
                'phone' => '085730200205',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Dukuh Menanggal VII No. 5, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551005',
                'account_holder_name' => 'Dimas Saputra',
            ],
            [
                'name' => 'Ayu Lestari',
                'email' => 'worker6@gmail.com',
                'phone' => '085730200206',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Bendul Merisi Tengah No. 33, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551006',
                'account_holder_name' => 'Ayu Lestari',
            ],
            [
                'name' => 'Bagas Kurniawan',
                'email' => 'worker7@gmail.com',
                'phone' => '085730200207',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Rungkut Kidul Industri No. 16, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551007',
                'account_holder_name' => 'Bagas Kurniawan',
            ],
            [
                'name' => 'Fitriani Wulandari',
                'email' => 'worker8@gmail.com',
                'phone' => '085730200208',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Kendangsari Gang IV No. 20, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551008',
                'account_holder_name' => 'Fitriani Wulandari',
            ],
            [
                'name' => 'Ilham Maulana',
                'email' => 'worker9@gmail.com',
                'phone' => '085730200209',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Kutisari Selatan No. 14, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551009',
                'account_holder_name' => 'Ilham Maulana',
            ],
            [
                'name' => 'Zahra Aulia',
                'email' => 'worker10@gmail.com',
                'phone' => '085730200210',
                'status' => 'approved',
                'identity_type' => 'ktp',
                'address' => 'Jl. Jemur Wonosari Lebar No. 8, Surabaya',
                'bank_name' => 'BCA',
                'account_number' => '8210551010',
                'account_holder_name' => 'Zahra Aulia',
            ],
        ];

        foreach ($dummyWorkers as $item) {
            $user = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'role' => 'worker',
                    'phone' => $item['phone'],
                    'verification_status' => $item['status'],
                    'password' => Hash::make('Password'),
                ],
            );

            $user->forceFill([
                'email_verified_at' => now(),
                'verified_at' => now(),
            ])->save();

            WorkerProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'identity_type' => $item['identity_type'],
                    'address' => $item['address'],
                    'bank_name' => $item['bank_name'],
                    'account_number' => $item['account_number'],
                    'account_holder_name' => $item['account_holder_name'],
                ],
            );

            $attachVerificationDocument(
                $user,
                $item['identity_type'],
                "KTP_{$item['name']}.jpeg",
                $item['status'],
                $admin->id,
            );
        }
    }
}
