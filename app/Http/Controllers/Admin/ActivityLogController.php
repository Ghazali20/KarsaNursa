<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $todayCount = ActivityLog::query()
            ->whereDate('created_at', today())
            ->count();

        $sensitiveCount = ActivityLog::query()
            ->where('is_sensitive', true)
            ->count();

        $totalCount = ActivityLog::query()->count();
        $withActorCount = ActivityLog::query()
            ->where('actor_name', '!=', '')
            ->count();

        $actorCoverageRate = $totalCount > 0
            ? (int) round(($withActorCount / $totalCount) * 100)
            : 100;

        $auditIntegrityRate = 100;

        $logs = ActivityLog::query()
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(function (ActivityLog $log): array {
                $categoryLabel = match ($log->category) {
                    'verification' => 'Verifikasi Akun',
                    'moderation' => 'Moderasi Tugas',
                    'ledger' => 'Transaksi Ledger',
                    'dispute' => 'Resolusi Sengketa',
                    default => 'Sistem',
                };

                $createdAtWib = $log->created_at?->copy()->timezone('Asia/Jakarta');

                return [
                    'id' => $log->id,
                    'logCode' => $log->log_code ?? ActivityLog::prefixForCategory($log->category).str_pad((string) $log->id, 4, '0', STR_PAD_LEFT),
                    'category' => $log->category,
                    'categoryLabel' => $categoryLabel,
                    'title' => $log->title,
                    'description' => $log->description,
                    'actorName' => $log->actor_name,
                    'isSensitive' => $log->is_sensitive,
                    'timeLabel' => $createdAtWib ? $createdAtWib->format('H:i').' WIB' : '-',
                    'fullDateTime' => $createdAtWib ? $createdAtWib->translatedFormat('d M Y, H:i').' WIB' : '-',
                    'ipAddress' => $log->ip_address,
                    'subjectType' => $log->subject_type,
                    'subjectId' => $log->subject_id,
                    'metadata' => $log->metadata ?? [],
                ];
            })
            ->values()
            ->all();

        return Inertia::render('admin/logs/index', [
            'stats' => [
                'todayCount' => $todayCount,
                'sensitiveCount' => $sensitiveCount,
                'actorCoverageRate' => $actorCoverageRate,
                'auditIntegrityRate' => $auditIntegrityRate,
            ],
            'logs' => $logs,
        ]);
    }
}
