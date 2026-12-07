import { Head, router } from '@inertiajs/react';
import {
    AlertCircle,
    CheckCircle2,
    Clock3,
    ExternalLink,
    FileText,
    Scale,
    Search,
    ShieldCheck,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

type DisputeStatus =
    | 'waiting_employer'
    | 'waiting_worker'
    | 'mediation'
    | 'resolved';

type DisputePriority = 'low' | 'medium' | 'high';

type DisputeItem = {
    id: number;
    disputeCode: string;
    title: string;
    description: string;
    priority: DisputePriority;
    status: DisputeStatus;
    partiesLabel: string;
    reporterName: string;
    reporterRole: string;
    reportedUserName: string;
    taskTitle: string;
    evidenceUrl: string | null;
    resolutionNote: string | null;
    createdAt: string | null;
    resolvedAt: string | null;
};

type Stats = {
    openCount: number;
    highPriorityCount: number;
    mediationCount: number;
    avgSlaHours: number;
    resolvedThisMonthCount: number;
    agreementRate: number;
};

type Props = {
    disputes: DisputeItem[];
    stats: Stats;
    filters: {
        search: string;
        status: string;
    };
};

function getStatusBadge(status: DisputeStatus) {
    switch (status) {
        case 'waiting_employer':
            return {
                label: 'Menunggu UMKM',
                className: 'bg-amber-50 text-amber-800 border-amber-200',
            };
        case 'waiting_worker':
            return {
                label: 'Menunggu Pekerja',
                className: 'bg-amber-50 text-amber-800 border-amber-200',
            };
        case 'mediation':
            return {
                label: 'Mediasi',
                className: 'bg-slate-100 text-slate-700 border-slate-300',
            };
        case 'resolved':
            return {
                label: 'Selesai',
                className: 'bg-sky-100 text-sky-800 border-sky-200',
            };
        default:
            return {
                label: status,
                className: 'bg-slate-50 text-slate-600 border-slate-200',
            };
    }
}

function getPriorityBadge(priority: DisputePriority) {
    switch (priority) {
        case 'high':
            return {
                label: 'Prioritas Tinggi',
                className: 'bg-rose-50 text-rose-700 border-rose-200',
            };
        case 'medium':
            return {
                label: 'Prioritas Sedang',
                className: 'bg-amber-50 text-amber-800 border-amber-200',
            };
        default:
            return {
                label: 'Prioritas Rendah',
                className: 'bg-slate-50 text-slate-600 border-slate-200',
            };
    }
}

function formatDateTime(value: string | null): string {
    if (!value) {
        return '-';
    }

    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(parsed);
}

export default function AdminReports({ disputes, stats, filters }: Props) {
    const [search, setSearch] = useState(filters?.search ?? '');
    const [status, setStatus] = useState(filters?.status ?? 'all');
    const [selectedDispute, setSelectedDispute] = useState<DisputeItem | null>(
        null,
    );
    const [resolutionNote, setResolutionNote] = useState('');
    const [processing, setProcessing] = useState(false);
    const [formError, setFormError] = useState<string | null>(null);

    const initialized = useRef(false);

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
                    status: status === 'all' ? '' : status,
                },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    only: ['disputes', 'stats', 'filters'],
                },
            );
        }, 300);

        return () => window.clearTimeout(timeout);
    }, [search, status]);

    const openDetail = (item: DisputeItem) => {
        setSelectedDispute(item);
        setResolutionNote(item.resolutionNote ?? '');
        setFormError(null);
    };

    const handleMediate = (item: DisputeItem) => {
        setProcessing(true);
        setFormError(null);

        router.patch(
            `/admin/reports/${item.id}/mediate`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedDispute((prev) =>
                        prev ? { ...prev, status: 'mediation' } : null,
                    );
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    const handleResolve = (item: DisputeItem) => {
        if (resolutionNote.trim().length < 10) {
            setFormError('Catatan keputusan admin minimal 10 karakter.');
            return;
        }

        setProcessing(true);
        setFormError(null);

        router.patch(
            `/admin/reports/${item.id}/resolve`,
            {
                resolution_note: resolutionNote.trim(),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedDispute(null);
                },
                onError: (errors) => {
                    setFormError(
                        errors.resolution_note ??
                            'Gagal menyelesaikan sengketa.',
                    );
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    const safeStats: Stats = {
        openCount: stats?.openCount ?? 0,
        highPriorityCount: stats?.highPriorityCount ?? 0,
        mediationCount: stats?.mediationCount ?? 0,
        avgSlaHours: stats?.avgSlaHours ?? 0,
        resolvedThisMonthCount: stats?.resolvedThisMonthCount ?? 0,
        agreementRate: stats?.agreementRate ?? 0,
    };

    return (
        <>
            <Head title="Sengketa & Laporan - Admin KarsaNursa" />

            <main className="min-h-[calc(100svh-70px)] w-full bg-[#173B7A] px-4 py-8 text-[#192842] sm:px-6 lg:px-8 lg:py-10">
                <div className="mx-auto max-w-[1440px] space-y-5">
                    {/* HERO HEADER */}
                    <header>
                        <p className="text-[11px] font-bold tracking-widest text-sky-200 uppercase">
                            RESOLUSI MASALAH
                        </p>
                        <h1 className="mt-1.5 text-[28px] font-semibold tracking-tight text-white">
                            Sengketa &amp; laporan
                        </h1>
                        <p className="mt-1.5 text-xs text-white/85">
                            Tangani ketidaksesuaian kerja berdasarkan bukti
                            presensi, laporan, dan kesepakatan.
                        </p>
                    </header>

                    {/* 3 KARTU STATISTIK */}
                    <section className="grid gap-3 md:grid-cols-3">
                        <div className="flex items-start justify-between rounded-2xl bg-white p-5 shadow-xs">
                            <div>
                                <p className="text-xs font-medium text-slate-500">
                                    Sengketa terbuka
                                </p>
                                <p className="mt-2 text-2xl font-bold tracking-tight text-[#17233A]">
                                    {safeStats.openCount.toLocaleString(
                                        'id-ID',
                                    )}{' '}
                                    Kasus
                                </p>
                                <p className="mt-1 text-xs text-slate-400">
                                    {safeStats.highPriorityCount} prioritas
                                    tinggi
                                </p>
                            </div>
                            <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-500">
                                <FileText className="size-5" />
                            </div>
                        </div>

                        <div className="flex items-start justify-between rounded-2xl bg-white p-5 shadow-xs">
                            <div>
                                <p className="text-xs font-medium text-slate-500">
                                    Dalam mediasi
                                </p>
                                <p className="mt-2 text-2xl font-bold tracking-tight text-[#17233A]">
                                    {safeStats.mediationCount.toLocaleString(
                                        'id-ID',
                                    )}{' '}
                                    Kasus
                                </p>
                                <p className="mt-1 text-xs text-slate-400">
                                    SLA rata-rata {safeStats.avgSlaHours} jam
                                </p>
                            </div>
                            <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                                <Clock3 className="size-5" />
                            </div>
                        </div>

                        <div className="flex items-start justify-between rounded-2xl bg-white p-5 shadow-xs">
                            <div>
                                <p className="text-xs font-medium text-slate-500">
                                    Selesai bulan ini
                                </p>
                                <p className="mt-2 text-2xl font-bold tracking-tight text-[#17233A]">
                                    {safeStats.resolvedThisMonthCount.toLocaleString(
                                        'id-ID',
                                    )}{' '}
                                    Kasus
                                </p>
                                <p className="mt-1 text-xs text-slate-400">
                                    {safeStats.agreementRate}% disepakati
                                </p>
                            </div>
                            <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-[#173B7A]">
                                <CheckCircle2 className="size-5" />
                            </div>
                        </div>
                    </section>

                    {/* DAFTAR SENGKETA */}
                    <section className="rounded-2xl bg-white p-5 shadow-xs sm:p-6">
                        <div className="flex flex-col justify-between gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                            <div className="relative w-full sm:max-w-sm">
                                <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari ID, pengguna, atau kata kunci..."
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-4 pl-10 text-xs text-[#17233A] transition focus:border-[#173B7A] focus:bg-white focus:outline-none"
                                />
                            </div>

                            <select
                                value={status}
                                onChange={(e) => setStatus(e.target.value)}
                                className="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-[#17233A] focus:border-[#173B7A] focus:outline-none"
                            >
                                <option value="all">Semua status</option>
                                <option value="waiting_employer">
                                    Menunggu UMKM
                                </option>
                                <option value="waiting_worker">
                                    Menunggu Pekerja
                                </option>
                                <option value="mediation">Mediasi</option>
                                <option value="resolved">Selesai</option>
                            </select>
                        </div>

                        {disputes.length > 0 ? (
                            <div className="divide-y divide-slate-100">
                                {disputes.map((item) => {
                                    const statusBadge = getStatusBadge(
                                        item.status,
                                    );
                                    const isWaiting =
                                        item.status === 'waiting_employer' ||
                                        item.status === 'waiting_worker';

                                    return (
                                        <div
                                            key={item.id}
                                            className="flex flex-col justify-between gap-4 py-4 transition hover:bg-slate-50/60 sm:flex-row sm:items-center sm:px-2"
                                        >
                                            <div className="flex items-center gap-3.5">
                                                <div
                                                    className={`flex size-11 shrink-0 items-center justify-center rounded-xl border ${
                                                        isWaiting
                                                            ? 'border-amber-200 bg-amber-50 text-amber-600'
                                                            : 'border-slate-200 bg-slate-100 text-slate-500'
                                                    }`}
                                                >
                                                    <FileText className="size-5" />
                                                </div>

                                                <div>
                                                    <h3 className="text-sm font-bold text-[#17233A]">
                                                        {item.disputeCode} ·{' '}
                                                        {item.title}
                                                    </h3>
                                                    <p className="mt-0.5 text-xs text-slate-500">
                                                        {item.partiesLabel}
                                                    </p>
                                                </div>
                                            </div>

                                            <div className="flex items-center justify-between gap-4 sm:justify-end">
                                                <span
                                                    className={`inline-flex rounded-full border px-3 py-1 text-xs font-semibold ${statusBadge.className}`}
                                                >
                                                    {statusBadge.label}
                                                </span>

                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openDetail(item)
                                                    }
                                                    className="cursor-pointer text-xs font-bold text-[#173B7A] transition hover:text-[#14356E] hover:underline"
                                                >
                                                    Tinjau Detail
                                                </button>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        ) : (
                            <div className="py-14 text-center">
                                <div className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <ShieldCheck className="size-6" />
                                </div>
                                <h3 className="mt-3 text-sm font-bold text-[#17233A]">
                                    Tidak ada kasus sengketa
                                </h3>
                                <p className="mt-1 text-xs text-slate-500">
                                    Seluruh laporan sengketa atau hasil
                                    pencarian akan tampil di daftar ini.
                                </p>
                            </div>
                        )}
                    </section>
                </div>
            </main>

            {/* MODAL TINJAU DETAIL & MEDIASI */}
            {selectedDispute && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
                    <div className="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                        <div className="flex items-start justify-between gap-3 border-b border-slate-200 pb-4">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-xs font-bold text-[#173B7A]">
                                        {selectedDispute.disputeCode}
                                    </span>
                                    <span
                                        className={`inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${getStatusBadge(selectedDispute.status).className}`}
                                    >
                                        {
                                            getStatusBadge(
                                                selectedDispute.status,
                                            ).label
                                        }
                                    </span>
                                    <span
                                        className={`inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${getPriorityBadge(selectedDispute.priority).className}`}
                                    >
                                        {
                                            getPriorityBadge(
                                                selectedDispute.priority,
                                            ).label
                                        }
                                    </span>
                                </div>
                                <h2 className="mt-1.5 text-lg font-bold text-[#17233A]">
                                    {selectedDispute.title}
                                </h2>
                            </div>

                            <button
                                type="button"
                                onClick={() => setSelectedDispute(null)}
                                className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="size-5" />
                            </button>
                        </div>

                        <div className="mt-4 space-y-4 text-xs">
                            <div className="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/80 p-4 sm:grid-cols-2">
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Pihak Terlibat
                                    </p>
                                    <p className="mt-0.5 font-bold text-[#17233A]">
                                        {selectedDispute.partiesLabel}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Tugas Terkait
                                    </p>
                                    <p className="mt-0.5 font-semibold text-[#17233A]">
                                        {selectedDispute.taskTitle}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Pelapor
                                    </p>
                                    <p className="mt-0.5 font-semibold text-[#17233A]">
                                        {selectedDispute.reporterName} (
                                        {selectedDispute.reporterRole})
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Waktu Laporan
                                    </p>
                                    <p className="mt-0.5 font-semibold text-[#17233A]">
                                        {formatDateTime(
                                            selectedDispute.createdAt,
                                        )}
                                    </p>
                                </div>
                            </div>

                            <div>
                                <p className="mb-1.5 text-xs font-bold text-[#17233A]">
                                    Kronologi Masalah
                                </p>
                                <p className="rounded-xl border border-slate-200 bg-white p-3.5 text-xs leading-relaxed text-slate-600">
                                    {selectedDispute.description}
                                </p>
                            </div>

                            {selectedDispute.evidenceUrl && (
                                <div>
                                    <p className="mb-1.5 text-xs font-bold text-[#17233A]">
                                        Lampiran Bukti
                                    </p>
                                    <a
                                        href={selectedDispute.evidenceUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-semibold text-[#173B7A] transition hover:bg-blue-100"
                                    >
                                        <ExternalLink className="size-4" />
                                        Lihat Dokumen / Foto Bukti
                                    </a>
                                </div>
                            )}

                            <div>
                                <label className="mb-1.5 block text-xs font-bold text-[#17233A]">
                                    Catatan Keputusan Admin
                                </label>
                                <textarea
                                    rows={3}
                                    disabled={
                                        selectedDispute.status === 'resolved'
                                    }
                                    value={resolutionNote}
                                    onChange={(e) =>
                                        setResolutionNote(e.target.value)
                                    }
                                    placeholder="Tuliskan hasil verifikasi bukti dan kesepakatan penyelesaian..."
                                    className="w-full rounded-xl border border-slate-200 p-3 text-xs text-[#17233A] focus:border-[#173B7A] focus:outline-none disabled:bg-slate-50 disabled:text-slate-500"
                                />
                                {formError && (
                                    <p className="mt-1 flex items-center gap-1 text-xs text-rose-600">
                                        <AlertCircle className="size-3.5" />
                                        {formError}
                                    </p>
                                )}
                            </div>
                        </div>

                        <div className="mt-5 flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                            <button
                                type="button"
                                onClick={() => setSelectedDispute(null)}
                                className="cursor-pointer rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50"
                            >
                                Tutup
                            </button>

                            {selectedDispute.status !== 'resolved' && (
                                <>
                                    {selectedDispute.status !== 'mediation' && (
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={() =>
                                                handleMediate(selectedDispute)
                                            }
                                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-bold text-amber-800 transition hover:bg-amber-100 disabled:opacity-50"
                                        >
                                            <Scale className="size-4" />
                                            Tandai Dalam Mediasi
                                        </button>
                                    )}

                                    <button
                                        type="button"
                                        disabled={processing}
                                        onClick={() =>
                                            handleResolve(selectedDispute)
                                        }
                                        className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#173B7A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#14356E] disabled:opacity-50"
                                    >
                                        <CheckCircle2 className="size-4" />
                                        Selesaikan Sengketa
                                    </button>
                                </>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
