import { Head, Link, router } from '@inertiajs/react';
import {
    AlertCircle,
    BriefcaseBusiness,
    CheckCircle2,
    Clock3,
    FileText,
    Search,
    ShieldAlert,
    XCircle,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

// ========================================
// TIPE DATA
// ========================================

type ReportStatus = 'pending' | 'in_progress' | 'resolved' | 'rejected';

type ReportItem = {
    id: number;
    type: string;
    reporter_name_snapshot: string;
    reporter_role_snapshot: string;
    reported_user_name_snapshot: string | null;
    task_title_snapshot: string | null;
    category: string;
    subject: string;
    description: string;
    status: ReportStatus | (string & {});
    evidences_count: number;
    actions_count: number;
    created_at: string | null;
    reporter?: {
        id: number;
        name: string;
        role: string;
    } | null;
    reported_user?: {
        id: number;
        name: string;
        role: string;
    } | null;
    assigned_admin?: {
        id: number;
        name: string;
    } | null;
};

type PaginatedReports = {
    data: ReportItem[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Stats = {
    total: number;
    pending: number;
    in_progress: number;
    resolved: number;
    rejected: number;
};

type Props = {
    reports: PaginatedReports;
    stats: Stats;
    filters: {
        search: string;
        status: string;
        type: string;
    };
};

// ========================================
// HELPER
// ========================================

function getStatusLabel(status: string) {
    const labels: Record<string, string> = {
        pending: 'Menunggu',
        in_progress: 'Diproses',
        resolved: 'Selesai',
        rejected: 'Ditolak',
    };

    return labels[status] ?? status;
}

function getStatusStyle(status: string) {
    const styles: Record<string, string> = {
        pending: 'bg-amber-50 text-amber-700 border-amber-200',
        in_progress: 'bg-blue-50 text-blue-700 border-blue-200',
        resolved: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        rejected: 'bg-red-50 text-red-700 border-red-200',
    };

    return styles[status] ?? 'bg-slate-50 text-slate-600 border-slate-200';
}

function getTypeLabel(type: string) {
    const labels: Record<string, string> = {
        user_report: 'Laporan Pengguna',
        work_dispute: 'Sengketa Pekerjaan',
    };

    return labels[type] ?? type;
}

function getRoleLabel(role: string) {
    const labels: Record<string, string> = {
        admin: 'Admin',
        employer: 'Employer',
        worker: 'Worker',
    };

    return labels[role] ?? role;
}

function formatDate(value: string | null) {
    if (!value) return '—';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return value;

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
}

// ========================================
// KOMPONEN HALAMAN
// ========================================

export default function AdminReports({ reports, stats, filters }: Props) {
    const [search, setSearch] = useState(filters?.search ?? '');
    const [status, setStatus] = useState(filters?.status ?? '');
    const [type, setType] = useState(filters?.type ?? '');

    const initialized = useRef(false);

    // Pencarian dan filter menggunakan data dari server.
    useEffect(() => {
        if (!initialized.current) {
            initialized.current = true;
            return;
        }

        const timeout = window.setTimeout(() => {
            router.get(
                '/admin/reports',
                {
                    search: search.trim(),
                    status,
                    type,
                },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    only: ['reports', 'filters'],
                },
            );
        }, 350);

        return () => window.clearTimeout(timeout);
    }, [search, status, type]);

    const statisticCards = [
        {
            title: 'Total Laporan',
            value: stats.total,
            icon: FileText,
            color: 'bg-slate-100 text-slate-600',
        },
        {
            title: 'Menunggu',
            value: stats.pending,
            icon: Clock3,
            color: 'bg-amber-50 text-amber-600',
        },
        {
            title: 'Sedang Diproses',
            value: stats.in_progress,
            icon: AlertCircle,
            color: 'bg-blue-50 text-blue-600',
        },
        {
            title: 'Selesai',
            value: stats.resolved,
            icon: CheckCircle2,
            color: 'bg-emerald-50 text-emerald-600',
        },
        {
            title: 'Ditolak',
            value: stats.rejected,
            icon: XCircle,
            color: 'bg-red-50 text-red-600',
        },
    ];

    return (
        <>
            <Head title="Sengketa & Laporan" />

            <main className="min-h-[calc(100svh-70px)] w-full bg-[#21477F] px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
                <div className="mx-auto max-w-[1440px] space-y-6">
                    {/* HEADER */}
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 className="text-2xl font-bold text-white">
                                Sengketa & Laporan
                            </h1>
                            <p className="mt-1 text-sm text-blue-100">
                                Kelola laporan pengguna dan sengketa pekerjaan
                                KarsaNursa.
                            </p>
                        </div>

                        <div className="flex items-center gap-2 text-sm text-blue-100">
                            <ShieldAlert size={18} />
                            <span>Panel Pengelolaan Admin</span>
                        </div>
                    </div>

                    {/* STATISTIK */}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        {statisticCards.map((card) => {
                            const Icon = card.icon;

                            return (
                                <div
                                    key={card.title}
                                    className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
                                >
                                    <div className="flex items-center justify-between gap-3">
                                        <div>
                                            <p className="text-sm text-slate-500">
                                                {card.title}
                                            </p>
                                            <p className="mt-2 text-2xl font-bold text-slate-800">
                                                {card.value.toLocaleString(
                                                    'id-ID',
                                                )}
                                            </p>
                                        </div>

                                        <div
                                            className={`rounded-xl p-3 ${card.color}`}
                                        >
                                            <Icon size={22} />
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>

                    {/* DAFTAR LAPORAN */}
                    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div className="mb-5">
                            <h2 className="text-lg font-bold text-slate-800">
                                Daftar Laporan
                            </h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Tinjau laporan yang dikirimkan oleh pengguna.
                            </p>
                        </div>

                        {/* SEARCH DAN FILTER */}
                        <div className="mb-5 grid grid-cols-1 gap-3 md:grid-cols-3">
                            <div className="relative md:col-span-1">
                                <Search
                                    size={18}
                                    className="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400"
                                />

                                <input
                                    type="text"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Cari ID, subjek, pelapor..."
                                    className="w-full rounded-lg border border-slate-200 py-2.5 pr-3 pl-10 text-sm text-slate-700 transition outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                                />
                            </div>

                            <select
                                value={type}
                                onChange={(event) =>
                                    setType(event.target.value)
                                }
                                className="rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                            >
                                <option value="">Semua Jenis Laporan</option>
                                <option value="user_report">
                                    Laporan Pengguna
                                </option>
                                <option value="work_dispute">
                                    Sengketa Pekerjaan
                                </option>
                            </select>

                            <select
                                value={status}
                                onChange={(event) =>
                                    setStatus(event.target.value)
                                }
                                className="rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                            >
                                <option value="">Semua Status</option>
                                <option value="pending">Menunggu</option>
                                <option value="in_progress">
                                    Sedang Diproses
                                </option>
                                <option value="resolved">Selesai</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </div>

                        {/* TABEL */}
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[1050px] border-collapse text-left">
                                <thead>
                                    <tr className="border-b border-slate-200 text-[11px] font-semibold tracking-wide text-[#7790b0] uppercase">
                                        <th className="px-4 py-4">Laporan</th>
                                        <th className="px-4 py-4">Pelapor</th>
                                        <th className="px-4 py-4">Jenis</th>
                                        <th className="px-4 py-4">
                                            Terlapor / Pekerjaan
                                        </th>
                                        <th className="px-4 py-4">Bukti</th>
                                        <th className="px-4 py-4">Status</th>
                                        <th className="px-4 py-4">Tanggal</th>
                                    </tr>
                                </thead>

                                <tbody className="divide-y divide-slate-100">
                                    {reports.data.length > 0 ? (
                                        reports.data.map((report) => (
                                            <tr
                                                key={report.id}
                                                className="transition hover:bg-slate-50"
                                            >
                                                <td className="px-4 py-4">
                                                    <p className="font-semibold text-slate-800">
                                                        #{report.id} —{' '}
                                                        {report.subject}
                                                    </p>
                                                    <p className="mt-1 max-w-[240px] truncate text-xs text-slate-500">
                                                        {report.category}
                                                    </p>
                                                </td>

                                                <td className="px-4 py-4">
                                                    <p className="text-sm font-medium text-slate-700">
                                                        {report.reporter
                                                            ?.name ??
                                                            report.reporter_name_snapshot}
                                                    </p>
                                                    <p className="mt-1 text-xs text-slate-500">
                                                        {getRoleLabel(
                                                            report.reporter_role_snapshot,
                                                        )}
                                                    </p>
                                                </td>

                                                <td className="px-4 py-4">
                                                    <span className="inline-flex items-center gap-1.5 text-sm text-slate-700">
                                                        {report.type ===
                                                        'work_dispute' ? (
                                                            <BriefcaseBusiness
                                                                size={15}
                                                            />
                                                        ) : (
                                                            <ShieldAlert
                                                                size={15}
                                                            />
                                                        )}
                                                        {getTypeLabel(
                                                            report.type,
                                                        )}
                                                    </span>
                                                </td>

                                                <td className="px-4 py-4">
                                                    <p className="text-sm text-slate-700">
                                                        {report.reported_user_name_snapshot ??
                                                            '—'}
                                                    </p>
                                                    {report.task_title_snapshot && (
                                                        <p className="mt-1 max-w-[200px] truncate text-xs text-slate-500">
                                                            {
                                                                report.task_title_snapshot
                                                            }
                                                        </p>
                                                    )}
                                                </td>

                                                <td className="px-4 py-4">
                                                    <div className="flex items-center gap-1.5 text-sm text-slate-600">
                                                        <FileText size={15} />
                                                        {report.evidences_count}
                                                    </div>
                                                    <p className="mt-1 text-xs text-slate-400">
                                                        {report.actions_count}{' '}
                                                        riwayat
                                                    </p>
                                                </td>

                                                <td className="px-4 py-4">
                                                    <span
                                                        className={`inline-flex rounded-full border px-2.5 py-1 text-xs font-medium ${getStatusStyle(report.status)}`}
                                                    >
                                                        {getStatusLabel(
                                                            report.status,
                                                        )}
                                                    </span>
                                                </td>

                                                <td className="px-4 py-4 text-xs whitespace-nowrap text-slate-500">
                                                    {formatDate(
                                                        report.created_at,
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td
                                                colSpan={7}
                                                className="px-4 py-16 text-center"
                                            >
                                                <div className="flex flex-col items-center">
                                                    <div className="mb-3 rounded-full bg-slate-100 p-4">
                                                        <FileText
                                                            size={26}
                                                            className="text-slate-400"
                                                        />
                                                    </div>

                                                    <p className="font-semibold text-slate-700">
                                                        Belum ada laporan
                                                    </p>
                                                    <p className="mt-1 text-sm text-slate-500">
                                                        Laporan yang sesuai
                                                        dengan pencarian atau
                                                        filter akan muncul di
                                                        sini.
                                                    </p>
                                                </div>
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {/* PAGINATION */}
                        <div className="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                            <p className="text-xs text-slate-500">
                                Menampilkan {reports.data.length} dari{' '}
                                {reports.total} laporan
                                {reports.last_page > 1 && (
                                    <>
                                        {' '}
                                        · Halaman {
                                            reports.current_page
                                        } dari{' '}
                                        {reports.last_page}
                                    </>
                                )}
                            </p>

                            <div className="flex gap-2">
                                {reports.prev_page_url ? (
                                    <Link
                                        href={reports.prev_page_url}
                                        preserveScroll
                                        className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                                    >
                                        Sebelumnya
                                    </Link>
                                ) : (
                                    <span className="cursor-not-allowed rounded-lg border border-slate-100 px-4 py-2 text-sm text-slate-300">
                                        Sebelumnya
                                    </span>
                                )}

                                {reports.next_page_url ? (
                                    <Link
                                        href={reports.next_page_url}
                                        preserveScroll
                                        className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                                    >
                                        Selanjutnya
                                    </Link>
                                ) : (
                                    <span className="cursor-not-allowed rounded-lg border border-slate-100 px-4 py-2 text-sm text-slate-300">
                                        Selanjutnya
                                    </span>
                                )}
                            </div>
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}
