<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\ReportAction;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * Menampilkan daftar laporan dan statistik
     * untuk halaman Sengketa & Laporan Admin.
     */
    public function index(Request $request): Response
    {
        // Validasi filter pencarian.
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                'in:pending,in_progress,resolved,rejected',
            ],
            'type' => ['nullable', 'string', 'max:30'],
        ]);

        // Query utama daftar laporan.
        $reports = Report::query()
            ->with([
                'reporter:id,name,role',
                'reportedUser:id,name,role',
                'assignedAdmin:id,name',
            ])
            ->withCount([
                'evidences',
                'actions',
            ])
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('subject', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%")
                            ->orWhere('reporter_name_snapshot', 'like', "%{$search}%")
                            ->orWhere('reported_user_name_snapshot', 'like', "%{$search}%")
                            ->orWhere('task_title_snapshot', 'like', "%{$search}%");

                        if (is_numeric($search)) {
                            $query->orWhere('id', (int) $search);
                        }
                    });
                }
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )
            ->when(
                $filters['type'] ?? null,
                fn ($query, $type) => $query->where('type', $type)
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Statistik laporan berdasarkan status.
        $stats = [
            'total' => Report::count(),

            'pending' => Report::where(
                'status',
                'pending'
            )->count(),

            'in_progress' => Report::where(
                'status',
                'in_progress'
            )->count(),

            'resolved' => Report::where(
                'status',
                'resolved'
            )->count(),

            'rejected' => Report::where(
                'status',
                'rejected'
            )->count(),
        ];

        return Inertia::render('admin/reports/index', [
            'reports' => $reports,
            'stats' => $stats,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'type' => $filters['type'] ?? '',
            ],
        ]);
    }

    /**
     * Menampilkan detail laporan untuk Admin.
     */
    public function show(Report $report): Response
    {
        $report->load([
            'reporter:id,name,role',
            'reportedUser:id,name,role',
            'assignedAdmin:id,name',
            'evidences' => function ($query) {
                $query->select([
                    'id',
                    'report_id',
                    'uploaded_by',
                    'uploader_name_snapshot',
                    'original_name',
                    'mime_type',
                    'file_size',
                    'caption',
                    'created_at',
                ]);
            },
            'actions.admin:id,name',
        ]);

        return Inertia::render('admin/reports/show', [
            'report' => $report,
        ]);
    }

    /**
     * Memperbarui status dan mencatat penanganan laporan.
     */
    public function updateStatus(
        Request $request,
        Report $report
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => [
                'required',
                'in:in_progress,resolved,rejected',
            ],
            'admin_resolution_note' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ]);

        $admin = $request->user();

        DB::transaction(function () use (
            $report,
            $admin,
            $validated
        ): void {
            $target = Report::query()
                ->lockForUpdate()
                ->findOrFail($report->id);

            if (in_array($target->status, ['resolved', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan ini sudah selesai ditangani dan tidak dapat diubah lagi.',
                ]);
            }

            $oldStatus = $target->status;
            $newStatus = $validated['status'];
            $note = $validated['admin_resolution_note'];

            $target->update([
                'status' => $newStatus,
                'assigned_admin_id' => $target->assigned_admin_id ?? $admin->id,
                'admin_resolution_note' => $note,
                'resolved_at' => in_array($newStatus, ['resolved', 'rejected'], true)
                    ? now()
                    : null,
            ]);

            ReportAction::create([
                'report_id' => $target->id,
                'admin_id' => $admin->id,
                'admin_name_snapshot' => $admin->name,
                'action' => $newStatus === 'in_progress'
                    ? 'status_changed'
                    : $newStatus,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'note' => $note,
            ]);

            ActivityLogger::log(
                $admin,
                'report_'.$newStatus,
                "Admin {$admin->name} mengubah status laporan #{$target->id} menjadi {$newStatus}.",
                $target,
                [
                    'status' => $oldStatus,
                ],
                [
                    'status' => $newStatus,
                    'admin_resolution_note' => $note,
                ]
            );
        });

        return redirect()
            ->route('admin.reports.show', $report)
            ->with('success', 'Status laporan berhasil diperbarui.');
    }
}
