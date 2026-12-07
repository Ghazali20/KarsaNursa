<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use App\Models\VerificationDocument;
<<<<<<< HEAD
use App\Services\ActivityLogger;
=======
use App\Notifications\AccountVerificationStatusNotification;
use App\Notifications\PlatformNotification;
>>>>>>> a7f58c2 (feat: add escrow payment flow, worker payout bank details, multi-worker quota handling, and account notifications)
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class VerificationController extends Controller
{
    /**
     * Status tugas yang sedang menunggu persetujuan Admin.
     */
    private const PENDING_TASK_STATUSES = [
        'submitted',
        'pending_review',
        'pending',
    ];

    /**
     * Dashboard Admin Karsa Nursa.
     */
    public function index(): Response
    {
        // 1. Statistik platform.
        $stats = [
            'workers' => User::query()
                ->where('role', 'worker')
                ->count(),

            'employers' => User::query()
                ->where('role', 'employer')
                ->count(),

            'tasks' => Task::query()
                ->count(),

            'pendingTasks' => Task::query()
                ->whereIn('status', self::PENDING_TASK_STATUSES)
                ->count(),

            'publishedTasks' => Task::query()
                ->where('status', 'published')
                ->count(),

            'pendingDocuments' => VerificationDocument::query()
                ->where('status', 'pending')
                ->whereHas('user', function ($query): void {
                    $query->whereIn('role', [
                        'worker',
                        'employer',
                    ]);
                })
                ->count(),
        ];

        // 2. Antrian pemeriksaan identitas.
        $documentQueue = VerificationDocument::query()
            ->where('status', 'pending')
            ->whereHas('user', function ($query): void {
                $query->whereIn('role', [
                    'worker',
                    'employer',
                ]);
            })
            ->with('user:id,name,role')
            ->latest()
            ->limit(3)
            ->get()
            ->map(
                function (
                    VerificationDocument $document
                ): ?array {
                    $user = $document->user;

                    if ($user === null) {
                        return null;
                    }

                    return [
                        'id' => $document->id,
                        'userName' => $user->name,
                        'userRole' => $user->role,
                        'documentType' => $document->document_type,
                        'createdAt' => $document->created_at
                            ?->toIso8601String(),
                        'downloadUrl' => route(
                            'admin.verifications.document',
                            $document
                        ),
                        'documentFileName' => $document->original_name,
                        'documentMimeType' => $document->mime_type,
                    ];
                }
            )
            ->filter(
                fn (?array $document): bool => $document !== null
            )
            ->values()
            ->all();

        // 3. Tiga tugas terbaru.
        $recentTasks = Task::query()
            ->latest()
            ->limit(3)
            ->get([
                'id',
                'title',
                'status',
                'created_at',
            ])
            ->map(
                fn (Task $task): array => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'status' => (string) $task
                        ->getRawOriginal('status'),
                    'createdAt' => $task->created_at
                        ?->toIso8601String(),
                ]
            )
            ->values()
            ->all();

        // 4. Kirim data ke dashboard React.
        return Inertia::render('admin/dashboard', [
            'stats' => $stats,
            'documentQueue' => $documentQueue,
            'recentTasks' => $recentTasks,
        ]);
    }

    /**
     * Halaman manajemen akun.
     */
    public function users(Request $request): Response
    {
        $search = trim(
            substr((string) $request->query('search', ''), 0, 100)
        );

        $status = (string) $request->query('status', 'all');

        if (! in_array(
            $status,
            ['all', 'pending', 'approved', 'rejected'],
            true
        )) {
            $status = 'all';
        }

        // Statistik antrian.
        $pendingUsers = User::query()
            ->whereIn('role', ['worker', 'employer'])
            ->whereHas('verificationDocuments', function ($query): void {
                $query->where('status', 'pending');
            });

        $stats = [
            'totalQueue' => (clone $pendingUsers)->count(),

            'pendingWorkers' => (clone $pendingUsers)
                ->where('role', 'worker')
                ->count(),

            'pendingEmployers' => (clone $pendingUsers)
                ->where('role', 'employer')
                ->count(),

            'activeUsers' => User::query()
                ->whereIn('role', ['worker', 'employer'])
                ->where('verification_status', 'approved')
                ->count(),

            'verifiedDocuments' => VerificationDocument::query()
                ->where('status', 'approved')
                ->whereHas('user', function ($query): void {
                    $query->whereIn('role', ['worker', 'employer']);
                })
                ->count(),
        ];

        $accounts = User::query()
            ->whereIn('role', ['worker', 'employer']);

        // Pencarian akun.
        if ($search !== '') {
            $accounts->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhereHas(
                        'business',
                        function ($businessQuery) use ($search): void {
                            $businessQuery->where(
                                'name',
                                'like',
                                '%'.$search.'%'
                            );
                        }
                    );

                if (ctype_digit($search)) {
                    $query->orWhere('id', (int) $search);
                }
            });
        }

        // Filter status akun.
        if ($status === 'approved') {
            $accounts->where('verification_status', 'approved');

        } elseif ($status === 'rejected') {
            $accounts->where(function ($query): void {
                $query->where('verification_status', 'rejected')
                    ->orWhere(function ($pendingQuery): void {
                        $pendingQuery->where(
                            'verification_status',
                            'pending'
                        );

                        $pendingQuery->whereNotIn(
                            'id',
                            VerificationDocument::query()
                                ->select('user_id')
                                ->where('status', 'pending')
                        );

                        $pendingQuery->whereIn(
                            'id',
                            VerificationDocument::query()
                                ->select('user_id')
                                ->where('status', 'rejected')
                        );
                    });
            });

        } elseif ($status === 'pending') {
            $accounts->where('verification_status', 'pending')
                ->where(function ($query): void {
                    $query->whereHas(
                        'verificationDocuments',
                        function ($documents): void {
                            $documents->where('status', 'pending');
                        }
                    )->orWhereDoesntHave(
                        'verificationDocuments',
                        function ($documents): void {
                            $documents->where('status', 'rejected');
                        }
                    );
                });
        }

        // Ambil data akun dan dokumen.
        $queue = $accounts
            ->with([
                'business:id,user_id,name',
                'workerProfile:id,user_id,bank_name,account_number,account_holder_name',
                'verificationDocuments' => function ($query): void {
                    $query->latest('id');
                },
            ])
            ->latest('id')
            ->paginate(8)
            ->withQueryString()
            ->through(function (User $user): array {
                $documents = $user->verificationDocuments;

                $pendingDocument = $documents->first(
                    function (VerificationDocument $document): bool {
                        return $document->status === 'pending';
                    }
                );

                $document = $pendingDocument ?? $documents->first();

                $hasPending = $pendingDocument !== null;

                $hasRejected = $documents->contains(
                    function (VerificationDocument $item): bool {
                        return $item->status === 'rejected';
                    }
                );

                $rawStatus = (string) $user->getRawOriginal(
                    'verification_status'
                );

                $accountStatus = $rawStatus === 'approved'
                    ? 'approved'
                    : (
                        (
                            $rawStatus === 'rejected'
                            || (! $hasPending && $hasRejected)
                        )
                        ? 'rejected'
                        : 'pending'
                    );

                $documentType = $document === null
                    ? '-'
                    : match (
                        strtolower((string) $document->document_type)
                    ) {
                        'ktp' => 'KTP',
                        'ktm' => 'KTM',
                        'nib' => 'NIB',
                        'surat_usaha' => 'Surat Usaha',
                        default => (string) $document->document_type,
                    };

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'businessName' => $user->business->name ?? null,
                    'bankName' => $user->workerProfile?->bank_name,
                    'accountNumber' => $user->workerProfile?->account_number,
                    'accountHolderName' => $user->workerProfile?->account_holder_name,
                    'accountStatus' => $accountStatus,

                    'documentId' => $pendingDocument?->id,
                    'documentType' => $documentType,

                    'documentStatus' => $document === null
                        ? 'none'
                        : (string) $document->status,

                    'documentsRemaining' => $documents
                        ->filter(
                            function (VerificationDocument $item): bool {
                                return $item->status === 'pending';
                            }
                        )
                        ->count(),

                    'createdLabel' => $user->created_at === null
                        ? '-'
                        : Carbon::parse((string) $user->created_at)
                            ->diffForHumans(),

                    'downloadUrl' => $document === null
                        ? null
                        : route(
                            'admin.verifications.document',
                            $document
                        ),
                    'documentFileName' => $document?->original_name,
                    'documentMimeType' => $document?->mime_type,
                ];
            });

        return Inertia::render('admin/users/index', [
            'stats' => $stats,
            'queue' => $queue,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Menyetujui dokumen.
     */
    public function approveDocument(
        Request $request,
        VerificationDocument $document
    ): RedirectResponse {
        $admin = $request->user();

        $this->reviewDocument(
            $document,
<<<<<<< HEAD
            $request->user(),
=======
            (int) $admin->id,
>>>>>>> f41ae4a6bbc90987bd6e36b448549f05b1d464df
            'approved',
            null
        );

        $document->loadMissing('user:id,name,role,verification_status');
        $owner = $document->user;
        $ownerName = $owner->name ?? 'Pengguna';

        ActivityLog::record(
            category: 'verification',
            title: 'Dokumen diverifikasi',
            description: "{$admin->name} menyetujui dokumen {$document->document_type} milik {$ownerName}",
            actor: $admin,
            subject: $owner ?? $document,
            isSensitive: true,
            metadata: [
                'dokumen_id' => $document->id,
                'jenis_dokumen' => $document->document_type,
                'status_akun' => $owner->verification_status ?? 'pending',
            ],
            ipAddress: $request->ip(),
        );

        if ($owner instanceof User && $owner->role === 'employer') {
            PlatformNotification::sendToUser(
                user: $owner,
                type: 'verification',
                title: 'Dokumen verifikasi disetujui',
                message: "Dokumen {$document->document_type} usaha Anda telah disetujui Admin.",
                url: '/employer/dashboard',
            );
        }

        if ($owner instanceof User && $owner->verification_status === 'approved') {
            $this->sendVerificationEmail($owner, 'approved', null);
        }

        return to_route('admin.users.index')
            ->with('success', 'Dokumen berhasil diverifikasi.');
    }

    /**
     * Menolak dokumen.
     */
    public function rejectDocument(
        Request $request,
        VerificationDocument $document
    ): RedirectResponse {
        $validated = $request->validate([
            'review_notes' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ]);

        $admin = $request->user();

        $this->reviewDocument(
            $document,
<<<<<<< HEAD
            $request->user(),
=======
            (int) $admin->id,
>>>>>>> f41ae4a6bbc90987bd6e36b448549f05b1d464df
            'rejected',
            $validated['review_notes']
        );

        $document->loadMissing('user:id,name,role');
        $owner = $document->user;
        $ownerName = $owner->name ?? 'Pengguna';

        ActivityLog::record(
            category: 'verification',
            title: 'Dokumen ditolak',
            description: "{$admin->name} menolak dokumen {$document->document_type} milik {$ownerName}",
            actor: $admin,
            subject: $owner ?? $document,
            isSensitive: true,
            metadata: [
                'dokumen_id' => $document->id,
                'jenis_dokumen' => $document->document_type,
                'status_sesudah' => 'rejected',
                'alasan' => $validated['review_notes'],
            ],
            ipAddress: $request->ip(),
        );

        if ($owner instanceof User && $owner->role === 'employer') {
            PlatformNotification::sendToUser(
                user: $owner,
                type: 'verification',
                title: 'Dokumen verifikasi ditolak',
                message: "Dokumen {$document->document_type} ditolak: {$validated['review_notes']}",
                url: '/employer/dashboard',
            );
        }

        if ($owner instanceof User) {
            $this->sendVerificationEmail($owner, 'rejected', $validated['review_notes']);
        }

        return to_route('admin.users.index')
            ->with('success', 'Dokumen berhasil ditolak.');
    }

    /**
     * Pemeriksaan dokumen dan aktivasi akun.
     */
    private function reviewDocument(
        VerificationDocument $document,
        User $admin,
        string $decision,
        ?string $notes
    ): void {
        DB::transaction(function () use (
            $document,
            $admin,
            $decision,
            $notes
        ): void {

            // 1. Kunci akun pengguna.
            $owner = User::query()
                ->lockForUpdate()
                ->findOrFail($document->user_id);

            // 2. Validasi role pengguna.
            abort_unless(
                in_array(
                    $owner->role,
                    ['worker', 'employer'],
                    true
                ),
                403
            );

            // 3. Kunci dokumen yang sedang diperiksa.
            $target = VerificationDocument::query()
                ->where('user_id', $owner->id)
                ->lockForUpdate()
                ->findOrFail($document->id);
            $oldAccountStatus = $owner->verification_status;

            // 4. Pastikan dokumen belum diproses.
            if ($target->status !== 'pending') {
                throw ValidationException::withMessages([
                    'document' => 'Dokumen sudah diproses. Muat ulang halaman.',
                ]);
            }

            // 5. Simpan keputusan Admin.
            $target->status = $decision;
            $target->review_notes = $notes;
            $target->reviewed_by = max(0, (int) $admin->id);
            $target->reviewed_at = now();

            $target->save();

            // 6. Jika ditolak, tandai juga status akun pengguna menjadi rejected.
            if ($decision === 'rejected') {
                $owner->verification_status = 'rejected';
                $owner->save();
            }


            // 7. Aktifkan akun jika semua dokumen sudah disetujui.
            if (
                $decision === 'approved'
                && $owner->verification_status === 'pending'
            ) {
                $hasDocuments = $owner
                    ->verificationDocuments()
                    ->exists();

                $hasUnapprovedDocuments = $owner
                    ->verificationDocuments()
                    ->where('status', '!=', 'approved')
                    ->exists();

                if (
                    $hasDocuments
                    && ! $hasUnapprovedDocuments
                ) {
                    $owner->verification_status = 'approved';
                    $owner->verified_at = now();
                    $owner->save();
                }
            }

            // 8. Catat aktivitas verifikasi dokumen.
            ActivityLogger::log(
                $admin,
                $decision === 'approved'
                    ? 'document_approved'
                    : 'document_rejected',
                "Admin {$admin->name} {$decision} dokumen milik {$owner->name}.",
                $target,
                [
                    'document_status' => 'pending',
                    'account_verification_status' => $oldAccountStatus,
                ],
                [
                    'document_status' => $target->status,
                    'account_verification_status' => $owner->verification_status,
                ]
            );
            }
        );
    }

    /**
     * Persetujuan akun lama.
     * Dipertahankan untuk kompatibilitas route.
     */
    public function approve(
        Request $request,
        User $user
    ): RedirectResponse {
        $admin = $request->user();

        $this->decide(
<<<<<<< HEAD
        $user,
        $request->user(),
        'approved',
        null
    );
=======
            $user,
            (int) $admin->id,
            'approved',
            null
        );
>>>>>>> f41ae4a6bbc90987bd6e36b448549f05b1d464df

        ActivityLog::record(
            category: 'verification',
            title: 'Akun diverifikasi',
            description: "{$admin->name} menyetujui akun {$user->name}",
            actor: $admin,
            subject: $user,
            isSensitive: true,
            metadata: [
                'status_sebelum' => 'pending',
                'status_sesudah' => 'approved',
                'peran_akun' => $user->role,
            ],
            ipAddress: $request->ip(),
        );

        if ($user->role === 'employer') {
            PlatformNotification::sendToUser(
                user: $user,
                type: 'verification',
                title: 'Akun UMKM disetujui',
                message: 'Akun usaha Anda telah diverifikasi dan disetujui Admin.',
                url: '/employer/dashboard',
            );
        }

        $this->sendVerificationEmail($user, 'approved', null);

        return to_route('admin.dashboard')
            ->with('success', 'Akun berhasil disetujui.');
    }

    /**
     * Penolakan akun lama.
     */
    public function reject(
        Request $request,
        User $user
    ): RedirectResponse {
        $validated = $request->validate([
            'review_notes' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ]);

        $admin = $request->user();

        $this->decide(
            $user,
<<<<<<< HEAD
            $request->user(),
=======
            (int) $admin->id,
>>>>>>> f41ae4a6bbc90987bd6e36b448549f05b1d464df
            'rejected',
            $validated['review_notes']
        );

        ActivityLog::record(
            category: 'verification',
            title: 'Akun ditolak',
            description: "{$admin->name} menolak verifikasi akun {$user->name}",
            actor: $admin,
            subject: $user,
            isSensitive: true,
            metadata: [
                'status_sebelum' => 'pending',
                'status_sesudah' => 'rejected',
                'alasan' => $validated['review_notes'],
            ],
            ipAddress: $request->ip(),
        );

        if ($user->role === 'employer') {
            PlatformNotification::sendToUser(
                user: $user,
                type: 'verification',
                title: 'Verifikasi akun ditolak',
                message: "Pengajuan verifikasi akun UMKM ditolak: {$validated['review_notes']}",
                url: '/employer/dashboard',
            );
        }

        $this->sendVerificationEmail($user, 'rejected', $validated['review_notes']);

        return to_route('admin.dashboard')
            ->with('success', 'Akun berhasil ditolak.');
    }

    /**
     * Tampilkan pratinjau (inline) atau unduh dokumen verifikasi secara privat.
     */
    public function download(
        Request $request,
        VerificationDocument $document
    ): StreamedResponse|BinaryFileResponse {
        abort_unless(
            $document->disk === 'local'
                && str_starts_with(
                    $document->storage_path,
                    "verifications/{$document->user_id}/"
                )
                && Storage::disk('local')->exists(
                    $document->storage_path
                ),
            404
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        if ($request->boolean('download')) {
            return $disk->download(
                $document->storage_path,
                $document->original_name
            );
        }

        $fullPath = $disk->path($document->storage_path);
        $mimeType = $document->mime_type ?: ($disk->mimeType($document->storage_path) ?: 'application/octet-stream');

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.$document->original_name.'"',
        ]);
    }

    /**
     * Proses keputusan verifikasi akun lama.
     */
    private function decide(
        User $user,
        User $admin,
        string $decision,
        ?string $notes
    ): void {
        DB::transaction(function () use (
            $user,
            $admin,
            $decision,
            $notes
        ): void {

            // 1. Kunci data pengguna.
            $target = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            // 2. Validasi role pengguna.
            abort_unless(
                in_array(
                    $target->role,
                    ['worker', 'employer'],
                    true
                ),
                403
            );

            // 3. Validasi status akun.
            if ($target->verification_status !== 'pending') {
                throw ValidationException::withMessages([
                    'verification' => 'Akun ini sudah diproses. Muat ulang halaman.',
                ]);
            }

            // 4. Validasi dokumen.
            if (
                ! $target->verificationDocuments()
                    ->where('status', 'pending')
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'verification' => 'Akun belum memiliki dokumen verifikasi berstatus pending.',
                ]);
            }

            // Simpan kondisi awal sebelum perubahan.
            $oldVerificationStatus = $target->verification_status;

            $pendingDocumentCount = $target
                ->verificationDocuments()
                ->where('status', 'pending')
                ->count();

            // 5. Perbarui status akun.
            $target->verification_status = $decision;

            $target->verified_at = $decision === 'approved'
                ? now()
                : null;

            $target->save();

            // 6. Perbarui seluruh dokumen yang masih pending.
            $target->verificationDocuments()
                ->where('status', 'pending')
                ->update([
                    'status' => $decision,
                    'review_notes' => $notes,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]);
            // 7. Catat aktivitas verifikasi akun.
            ActivityLogger::log(
                $admin,
                $decision === 'approved'
                    ? 'user_approved'
                    : 'user_rejected',
                "Admin {$admin->name} {$decision} akun {$target->name}.",
                $target,
                [
                    'verification_status' => $oldVerificationStatus,
                    'pending_documents' => $pendingDocumentCount,
                ],
                [
                    'verification_status' => $target->verification_status,
                    'documents_updated' => $pendingDocumentCount,
                    'document_status' => $decision,
                ]
            );
        });
    }

    private function sendVerificationEmail(
        User $user,
        string $status,
        ?string $reason,
    ): void {
        try {
            $user->notify(new AccountVerificationStatusNotification($status, $reason));
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim email status verifikasi akun.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'status' => $status,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
