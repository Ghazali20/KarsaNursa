<?php

use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Admin\DisputeController as AdminDisputeController;
use App\Http\Controllers\Admin\PaymentValidationController as AdminPaymentValidationController;
use App\Http\Controllers\Admin\TaskReviewController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\Employer\ApplicationInboxController;
use App\Http\Controllers\Employer\DashboardController as EmployerDashboardController;
use App\Http\Controllers\Employer\TaskApplicationController as EmployerTaskApplicationController;
use App\Http\Controllers\Employer\TaskController as EmployerTaskController;
use App\Http\Controllers\Employer\TaskPaymentController as EmployerTaskPaymentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Worker\DashboardController as WorkerDashboardController;
use App\Http\Controllers\Worker\EarningsController as WorkerEarningsController;
use App\Http\Controllers\Worker\NotificationController as WorkerNotificationController;
use App\Http\Controllers\Worker\TaskApplicationController as WorkerTaskApplicationController;
use App\Http\Controllers\Worker\TaskController as WorkerTaskController;
use App\Http\Controllers\Worker\WorkHistoryController as WorkerWorkHistoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// ========================================
// HALAMAN UTAMA
// ========================================

Route::inertia('/', 'welcome')->name('home');

// ========================================
// GOOGLE OAUTH - LOGIN DAN REGISTRASI
// ========================================

Route::middleware('guest')->group(function () {

    // Mengarahkan pengguna ke Google.
    Route::get(
        '/auth/google/redirect',
        [GoogleAuthController::class, 'redirect']
    )->name('google.redirect');

    // Callback dari Google.
    Route::get(
        '/auth/google/callback',
        [GoogleAuthController::class, 'callback']
    )->name('google.callback');

    // Form melengkapi pendaftaran Google.
    Route::get(
        '/auth/google/complete',
        [GoogleAuthController::class, 'showComplete']
    )->name('google.complete');

    // Simpan data pendaftaran Google.
    Route::post(
        '/auth/google/complete',
        [GoogleAuthController::class, 'storeComplete']
    )->name('google.complete.store');
});

// ========================================
// AUTHENTICATION
// ========================================

Route::middleware(['auth'])->group(function () {

    // ========================================
    // HALAMAN STATUS VERIFIKASI LAMA
    // ========================================

    Route::get('/verification/pending', function (Request $request) {
        $user = $request->user();

        if (
            $user->role === 'admin'
            || $user->verification_status === 'approved'
        ) {
            return redirect()->route('dashboard');
        }

        // Cari dokumen yang ditolak beserta alasan penolakan dari admin
        $rejectedDocument = $user->verificationDocuments()
            ->where('status', 'rejected')
            ->latest('reviewed_at')
            ->first();

        $status = $user->verification_status;
        if ($status !== 'approved' && ($status === 'rejected' || $rejectedDocument !== null)) {
            $status = 'rejected';
        }

        $reviewNotes = $rejectedDocument?->review_notes;

        return Inertia::render('auth/verification-pending', [
            'status' => $status,
            'reviewNotes' => $reviewNotes,
        ]);
    })->name('verification.pending');

    // ========================================
    // AKUN YANG DAPAT MENGAKSES DASHBOARD
    // ========================================

    Route::middleware('approved')->group(function () {

        // Redirect berdasarkan role.
        Route::get(
            '/dashboard',
            DashboardRedirectController::class
        )->name('dashboard');

        // ========================================
        // ROLE PENCARI KERJA (WORKER)
        // ========================================

        Route::middleware('role:worker')->group(function () {

            // Dashboard Pencari Kerja.
            Route::get(
                '/worker/dashboard',
                WorkerDashboardController::class
            )->name('worker.dashboard');

            // Halaman Cari Tugas.
            Route::get(
                '/worker/tasks',
                [WorkerTaskController::class, 'index']
            )->name('worker.tasks.index');

            // Halaman Lamaran Saya.
            Route::get(
                '/worker/applications',
                [WorkerTaskApplicationController::class, 'index']
            )->name('worker.applications.index');

            // Mengajukan lamaran tugas.
            Route::post(
                '/worker/tasks/{task}/applications',
                [WorkerTaskApplicationController::class, 'store']
            )->name('worker.tasks.applications.store');

            // Detail tugas.
            Route::get(
                '/worker/tasks/{task}',
                [WorkerTaskController::class, 'show']
            )->name('worker.tasks.show');

            // Halaman notifikasi.
            // Menampilkan notifikasi Worker.
            Route::get(
                '/worker/notifications',
                [WorkerNotificationController::class, 'index']
            )->name('worker.notifications.index');

            // Menandai notifikasi sebagai dibaca.
            Route::patch(
                '/worker/notifications/{notification}/read',
                [WorkerNotificationController::class, 'markAsRead']
            )->name('worker.notifications.read');

            // Check-in tugas aktif.
            Route::post(
                '/worker/applications/{application}/check-in',
                [WorkerTaskApplicationController::class, 'checkIn']
            )->name('worker.applications.check-in');

            // Check-out tugas aktif.
            Route::post(
                '/worker/applications/{application}/check-out',
                [WorkerTaskApplicationController::class, 'checkOut']
            )->name('worker.applications.check-out');

            // Kirim bukti penyelesaian tugas.
            Route::post(
                '/worker/applications/{application}/submit-proof',
                [WorkerTaskApplicationController::class, 'submitProof']
            )->name('worker.applications.submit-proof');

            // Ajukan laporan sengketa dari sisi Worker.
            Route::post(
                '/worker/applications/{application}/disputes',
                [DisputeController::class, 'storeFromWorker']
            )->name('worker.applications.disputes.store');

            // Halaman Pendapatan Pekerja.
            Route::get(
                '/worker/earnings',
                WorkerEarningsController::class
            )->name('worker.earnings.index');

            // Halaman Riwayat Kerja Pekerja.
            Route::get(
                '/worker/history',
                WorkerWorkHistoryController::class
            )->name('worker.history.index');
        });

        // ========================================
        // ROLE PEMILIK UMKM (EMPLOYER)
        // ========================================

        Route::middleware('role:employer')->group(function () {

            // Dashboard Pemilik UMKM.
            Route::get(
                '/employer/dashboard',
                EmployerDashboardController::class
            )->name('employer.dashboard');

            // Daftar tugas UMKM.
            Route::get(
                '/employer/tasks',
                [EmployerTaskController::class, 'index']
            )->name('employer.tasks.index');

            // Form membuat tugas.
            Route::get(
                '/employer/tasks/create',
                [EmployerTaskController::class, 'create']
            )->name('employer.tasks.create');

            // Simpan tugas.
            Route::post(
                '/employer/tasks',
                [EmployerTaskController::class, 'store']
            )->name('employer.tasks.store');

            // Edit tugas Draft.
            Route::get(
                '/employer/tasks/{task}/edit',
                [EmployerTaskController::class, 'edit']
            )->name('employer.tasks.edit');

            // Update tugas Draft.
            Route::patch(
                '/employer/tasks/{task}',
                [EmployerTaskController::class, 'update']
            )->name('employer.tasks.update');

            // Ajukan tugas untuk diperiksa Admin.
            Route::patch(
                '/employer/tasks/{task}/submit',
                [EmployerTaskController::class, 'submit']
            )->name('employer.tasks.submit');

            // ====================================
            // MANAJEMEN LAMARAN UMKM
            // ====================================

            // Seluruh lamaran yang masuk.
            Route::get(
                '/employer/applications',
                ApplicationInboxController::class
            )->name('employer.applications.index');

            // Lamaran pada satu tugas.
            Route::get(
                '/employer/tasks/{task}/applications',
                [EmployerTaskApplicationController::class, 'index']
            )->name('employer.tasks.applications.index');

            // Menerima atau menolak pelamar.
            Route::patch(
                '/employer/tasks/{task}/applications/{application}/decision',
                [EmployerTaskApplicationController::class, 'decide']
            )->name('employer.tasks.applications.decide');

            // Setujui hasil kerja & berikan upah (mendukung upload bukti transfer via POST/PATCH).
            Route::match(
                ['post', 'patch'],
                '/employer/tasks/{task}/applications/{application}/approve-work',
                [EmployerTaskApplicationController::class, 'approveWork']
            )->name('employer.tasks.applications.approve-work');

            // Beri saran atau catatan perbaikan hasil kerja.
            Route::patch(
                '/employer/tasks/{task}/applications/{application}/feedback',
                [EmployerTaskApplicationController::class, 'giveFeedback']
            )->name('employer.tasks.applications.feedback');

            // Mencatat pembayaran pekerja (mendukung upload bukti transfer via POST/PATCH).
            Route::match(
                ['post', 'patch'],
                '/employer/applications/{application}/mark-paid',
                [EmployerTaskPaymentController::class, 'markPaid']
            )->name('employer.applications.mark-paid');

            // Ajukan laporan sengketa dari sisi UMKM.
            Route::post(
                '/employer/applications/{application}/disputes',
                [DisputeController::class, 'storeFromEmployer']
            )->name('employer.applications.disputes.store');

            // ====================================
            // BUKU PENGELUARAN TENAGA KERJA
            // ====================================

            Route::get(
                '/employer/payments',
                [EmployerTaskPaymentController::class, 'index']
            )->name('employer.payments.index');

            // Tandai notifikasi UMKM sebagai dibaca.
            Route::post(
                '/employer/notifications/{notification}/read',
                [NotificationController::class, 'markAsRead']
            )->name('employer.notifications.read');

            Route::post(
                '/employer/notifications/read-all',
                [NotificationController::class, 'markAllAsRead']
            )->name('employer.notifications.read-all');
        });

        // ========================================
        // ROLE ADMIN
        // SESUAI STRUKTUR FIGMA FINAL
        // ========================================

        Route::middleware('role:admin')->group(function () {

            // ====================================
            // 1. DASHBOARD ADMIN
            // ====================================

            // Dashboard statistik platform.
            // Menggunakan index() yang sudah
            // diperbarui di VerificationController.
            Route::get(
                '/admin',
                [VerificationController::class, 'index']
            )->name('admin.dashboard');

            // ========================================
            // MANAJEMEN AKUN ADMIN
            // ========================================

            // Menampilkan halaman Manajemen Akun.
            Route::get(
                '/admin/users',
                [VerificationController::class, 'users']
            )->name('admin.users.index');

            // Menyetujui dokumen pengguna.
            Route::patch(
                '/admin/users/documents/{document}/approve',
                [VerificationController::class, 'approveDocument']
            )->name('admin.users.documents.approve');

            // Menolak dokumen dengan alasan.
            Route::patch(
                '/admin/users/documents/{document}/reject',
                [VerificationController::class, 'rejectDocument']
            )->name('admin.users.documents.reject');

            // ====================================
            // 3. MANAJEMEN TUGAS
            // ====================================

            // Daftar tugas yang ditinjau Admin.
            Route::get(
                '/admin/tasks',
                [TaskReviewController::class, 'index']
            )->name('admin.tasks.index');

            // Detail tugas.
            Route::get(
                '/admin/tasks/{task}',
                [TaskReviewController::class, 'show']
            )->name('admin.tasks.show');

            // Menyetujui tugas.
            Route::patch(
                '/admin/tasks/{task}/approve',
                [TaskReviewController::class, 'approve']
            )->name('admin.tasks.approve');

            // Menolak tugas dengan alasan.
            Route::patch(
                '/admin/tasks/{task}/reject',
                [TaskReviewController::class, 'reject']
            )->name('admin.tasks.reject');

            // ====================================
            // 4. SENGKETA & LAPORAN
            // ====================================

<<<<<<< HEAD
            // Menampilkan daftar laporan pengguna.
            Route::get(
                '/admin/reports',
                [ReportController::class, 'index']
            )->name('admin.reports.index');

            // Menampilkan detail laporan.
            Route::get(
                '/admin/reports/{report}',
                [ReportController::class, 'show']
            )->name('admin.reports.show');

            // Memperbarui status dan penanganan laporan.
            Route::patch(
                '/admin/reports/{report}/status',
                [ReportController::class, 'updateStatus']
            )->name('admin.reports.update-status');
=======
            Route::get(
                '/admin/reports',
                [AdminDisputeController::class, 'index']
            )->name('admin.reports.index');

            Route::patch(
                '/admin/reports/{dispute}/mediate',
                [AdminDisputeController::class, 'mediate']
            )->name('admin.reports.mediate');

            Route::patch(
                '/admin/reports/{dispute}/resolve',
                [AdminDisputeController::class, 'resolve']
            )->name('admin.reports.resolve');
>>>>>>> f41ae4a6bbc90987bd6e36b448549f05b1d464df

            // ====================================
            // 5. LOG AKTIVITAS
            // ====================================

            Route::get(
                '/admin/logs',
                [AdminActivityLogController::class, 'index']
            )->name('admin.logs.index');

            // ====================================
            // 6. VALIDASI PEMBAYARAN
            // ====================================

            Route::get(
                '/admin/payments',
                [AdminPaymentValidationController::class, 'index']
            )->name('admin.payments.index');

            Route::patch(
                '/admin/payments/{payment}/validate',
                [AdminPaymentValidationController::class, 'validateTransfer']
            )->name('admin.payments.validate');

            Route::patch(
                '/admin/payments/{payment}/reject',
                [AdminPaymentValidationController::class, 'rejectTransfer']
            )->name('admin.payments.reject');

            Route::post(
                '/admin/payments/{payment}/disburse',
                [AdminPaymentValidationController::class, 'disburse']
            )->name('admin.payments.disburse');

            // Tandai notifikasi Admin sebagai dibaca.
            Route::post(
                '/admin/notifications/{notification}/read',
                [NotificationController::class, 'markAsRead']
            )->name('admin.notifications.read');

            Route::post(
                '/admin/notifications/read-all',
                [NotificationController::class, 'markAllAsRead']
            )->name('admin.notifications.read-all');

            // ====================================
            // PEMERIKSAAN DOKUMEN
            // BAGIAN DARI MANAJEMEN AKUN
            // ====================================

            // Redirect ke halaman Manajemen Akun.
            Route::get(
                '/admin/documents',
                fn () => redirect()->route('admin.users.index')
            )->name('admin.documents.index');

            // ====================================
            // VERIFIKASI AKUN LAMA
            // ====================================

            // Dipertahankan untuk kompatibilitas
            // fitur dan pengujian sebelumnya.
            //
            // Akun baru langsung aktif,
            // sehingga tidak perlu approval akun.

            // Approve akun lama.
            Route::post(
                '/admin/verifications/{user}/approve',
                [VerificationController::class, 'approve']
            )->name('admin.verifications.approve');

            // Reject akun lama.
            Route::post(
                '/admin/verifications/{user}/reject',
                [VerificationController::class, 'reject']
            )->name('admin.verifications.reject');

            // ====================================
            // DOWNLOAD DOKUMEN PRIVAT
            // ====================================

            // Dokumen hanya boleh diakses Admin.
            Route::get(
                '/admin/verifications/documents/{document}',
                [VerificationController::class, 'download']
            )->name('admin.verifications.document');
        });
    });
});

// ========================================
// SETTINGS
// ========================================

require __DIR__.'/settings.php';
