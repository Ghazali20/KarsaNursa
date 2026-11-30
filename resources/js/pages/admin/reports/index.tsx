import { Head, router, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock3,
    FileText,
    Search,
    ShieldCheck,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { toast } from 'sonner';

type DisputeItem = {
    id: number;
    disputeCode: string;
    title: string;
    description: string;
    priority: 'low' | 'medium' | 'high';
    status: 'waiting_employer' | 'waiting_worker' | 'mediation' | 'resolved';
    statusLabel: string;
    employerName: string;
    workerName: string;
    reporterName: string;
    reporterRole: string;
    taskTitle: string;
    wageAmount: number;
    evidenceUrl: string | null;
    resolutionNote: string | null;
    createdAt: string;
    resolvedAt: string | null;
};

type DisputeStats = {
    openCount: number;
    highPriorityCount: number;
    mediationCount: number;
    avgSlaHours: number;
    resolvedThisMonthCount: number;
    agreementRate: number;
};

type Props = {
    stats: DisputeStats;
    disputes: DisputeItem[];
};

type StatusFilter =
    | 'all'
    | 'waiting_employer'
    | 'waiting_worker'
    | 'mediation'
    | 'resolved';

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

function statusBadgeClass(status: DisputeItem['status']): string {
    if (status === 'waiting_employer' || status === 'waiting_worker') {
        return 'bg-amber-50 text-amber-700';
    }
    if (status === 'mediation') {
        return 'bg-slate-100 text-slate-700';
    }
    return 'bg-sky-100 text-sky-800';
}

function isPdfUrl(url: string): boolean {
    return url.toLowerCase().split('?')[0].endsWith('.pdf');
}

export default function AdminReportsIndex({ stats, disputes }: Props) {
    const pageProps = usePage().props as unknown as {
        flash?: { success?: string; error?: string };
    };

    const [searchQuery, setSearchQuery] = useState('');
    const [statusFilter, setStatusFilter] = useState<StatusFilter>('all');
    const [selectedDispute, setSelectedDispute] = useState<DisputeItem | null>(
        null,
    );
    const [resolutionNote, setResolutionNote] = useState('');
    const [resolutionError, setResolutionError] = useState<string | null>(null);
    const [processing, setProcessing] = useState(false);

    useEffect(() => {
        if (pageProps.flash?.success) {
            toast.success(pageProps.flash.success);
        }
        if (pageProps.flash?.error) {
            toast.error(pageProps.flash.error);
        }
    }, [pageProps.flash]);

    const filteredDisputes = useMemo(() => {
        const keyword = searchQuery.trim().toLowerCase();

        return disputes.filter((item) => {
            if (statusFilter !== 'all' && item.status !== statusFilter) {
                return false;
            }

            if (keyword === '') {
                return true;
            }

            return [
                item.disputeCode,
                item.title,
                item.employerName,
                item.workerName,
                item.taskTitle,
            ].some((field) => field.toLowerCase().includes(keyword));
        });
    }, [disputes, searchQuery, statusFilter]);

    const openDetailModal = (item: DisputeItem) => {
        setSelectedDispute(item);
        setResolutionNote(item.resolutionNote ?? '');
        setResolutionError(null);
    };

    const handleMarkMediation = () => {
        if (!selectedDispute || processing) return;

        setProcessing(true);
        setResolutionError(null);
        router.patch(
            `/admin/reports/${selectedDispute.id}/mediate`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedDispute((prev) =>
                        prev
                            ? {
                                  ...prev,
                                  status: 'mediation',
                                  statusLabel: 'Mediasi',
                              }
                            : null,
                    );
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    const handleResolveDispute = () => {
        if (!selectedDispute || processing) return;

        const trimmed = resolutionNote.trim();
        if (trimmed.length < 10) {
            setResolutionError(
                'Catatan keputusan admin wajib diisi minimal 10 karakter.',
            );
            return;
        }

        setProcessing(true);
        setResolutionError(null);
        router.patch(
            `/admin/reports/${selectedDispute.id}/resolve`,
            { resolution_note: trimmed },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedDispute(null);
                    setResolutionNote('');
                },
                onError: (errors) => {
                    setResolutionError(
                        Object.values(errors)[0] ??
                            'Gagal menyelesaikan sengketa.',
                    );
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    const summaryCards = [
        {
            label: 'Sengketa terbuka',
            value: `${stats.openCount.toLocaleString('id-ID')} Kasus`,
            subtitle: `${stats.highPriorityCount} prioritas tinggi`,
            icon: FileText,
            iconClass: 'bg-rose-50 text-rose-500',
        },
        {
            label: 'Dalam mediasi',
            value: `${stats.mediationCount.toLocaleString('id-ID')} Kasus`,
            subtitle: `SLA rata-rata ${stats.avgSlaHours} jam`,
            icon: Clock3,
            iconClass: 'bg-amber-50 text-amber-600',
        },
        {
            label: 'Selesai bulan ini',
            value: `${stats.resolvedThisMonthCount.toLocaleString('id-ID')} Kasus`,
            subtitle: `${stats.agreementRate}% disepakati`,
            icon: CheckCircle2,
            iconClass: 'bg-sky-50 text-[#173B7A]',
        },
    ];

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
                        {summaryCards.map((card) => {
                            const Icon = card.icon;
                            return (
                                <div
                                    key={card.label}
                                    className="flex items-start justify-between rounded-2xl bg-white p-5 shadow-xs"
                                >
                                    <div>
                                        <p className="text-xs font-medium text-slate-500">
                                            {card.label}
                                        </p>
                                        <p className="mt-2 text-2xl font-bold tracking-tight text-[#17233A]">
                                            {card.value}
                                        </p>
                                        <p className="mt-1 text-xs text-slate-400">
                                            {card.subtitle}
                                        </p>
                                    </div>
                                    <div
                                        className={`flex size-10 shrink-0 items-center justify-center rounded-xl ${card.iconClass}`}
                                    >
                                        <Icon className="size-5" />
                                    </div>
                                </div>
                            );
                        })}
                    </section>

                    {/* KONTEN DAFTAR KASUS */}
                    <section className="rounded-2xl bg-white p-5 shadow-xs sm:p-6">
                        {/* BAR PENCARIAN & FILTER */}
                        <div className="flex flex-col justify-between gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                            <div className="relative w-full sm:max-w-sm">
                                <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={searchQuery}
                                    onChange={(e) =>
                                        setSearchQuery(e.target.value)
                                    }
                                    placeholder="Cari ID, pengguna, atau kata kunci..."
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-4 pl-10 text-xs text-[#17233A] transition focus:border-[#173B7A] focus:bg-white focus:outline-none"
                                />
                            </div>

                            <div className="flex items-center gap-2">
                                <select
                                    value={statusFilter}
                                    onChange={(e) =>
                                        setStatusFilter(
                                            e.target.value as StatusFilter,
                                        )
                                    }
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
                        </div>

                        {/* DAFTAR ITEM SENGKETA */}
                        {filteredDisputes.length === 0 ? (
                            <div className="py-14 text-center">
                                <div className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <ShieldCheck className="size-6" />
                                </div>
                                <h3 className="mt-3 text-sm font-bold text-[#17233A]">
                                    Tidak ada laporan sengketa
                                </h3>
                                <p className="mt-1 text-xs text-slate-500">
                                    Belum ada kasus yang sesuai dengan filter
                                    pencarian Anda saat ini.
                                </p>
                            </div>
                        ) : (
                            <div className="divide-y divide-slate-100">
                                {filteredDisputes.map((item) => {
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
                                                    className={`flex size-11 shrink-0 items-center justify-center rounded-xl ${
                                                        isWaiting
                                                            ? 'bg-amber-50 text-amber-600'
                                                            : 'bg-slate-100 text-slate-500'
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
                                                        {item.employerName} vs{' '}
                                                        {item.workerName}
                                                    </p>
                                                </div>
                                            </div>

                                            <div className="flex items-center justify-between gap-4 sm:justify-end">
                                                <span
                                                    className={`rounded-full px-3 py-1 text-xs font-semibold ${statusBadgeClass(
                                                        item.status,
                                                    )}`}
                                                >
                                                    {item.statusLabel}
                                                </span>

                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openDetailModal(item)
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
                        )}
                    </section>
                </div>
            </main>

            {/* MODAL TINJAU DETAIL SENGKETA */}
            {selectedDispute && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
                    <div className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                        {/* MODAL HEADER */}
                        <div className="flex items-start justify-between gap-3 border-b border-slate-200 pb-4">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-xs font-bold text-[#173B7A]">
                                        {selectedDispute.disputeCode}
                                    </span>
                                    <span
                                        className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${statusBadgeClass(
                                            selectedDispute.status,
                                        )}`}
                                    >
                                        {selectedDispute.statusLabel}
                                    </span>
                                </div>
                                <h2 className="mt-1.5 text-lg font-bold text-[#17233A]">
                                    {selectedDispute.title}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-400">
                                    Dilaporkan pada {selectedDispute.createdAt}
                                </p>
                            </div>

                            <button
                                type="button"
                                onClick={() => setSelectedDispute(null)}
                                className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="size-5" />
                            </button>
                        </div>

                        <div className="mt-4 space-y-4">
                            {/* INFORMASI PIHAK & TUGAS */}
                            <div className="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/80 p-4 text-xs sm:grid-cols-2">
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Pihak UMKM
                                    </p>
                                    <p className="mt-0.5 font-bold text-[#17233A]">
                                        {selectedDispute.employerName}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Pihak Pekerja
                                    </p>
                                    <p className="mt-0.5 font-bold text-[#17233A]">
                                        {selectedDispute.workerName}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Pelapor
                                    </p>
                                    <p className="mt-0.5 font-semibold text-[#173B7A]">
                                        {selectedDispute.reporterName} (
                                        {selectedDispute.reporterRole})
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Tugas &amp; Upah
                                    </p>
                                    <p className="mt-0.5 font-semibold text-[#17233A]">
                                        {selectedDispute.taskTitle} •{' '}
                                        {formatRupiah(
                                            selectedDispute.wageAmount,
                                        )}
                                    </p>
                                </div>
                            </div>

                            {/* KRONOLOGI LAPORAN */}
                            <div>
                                <p className="mb-1.5 text-xs font-bold text-[#17233A]">
                                    Kronologi Laporan
                                </p>
                                <p className="rounded-xl border border-slate-200 bg-white p-3.5 text-xs leading-relaxed whitespace-pre-line text-slate-600">
                                    {selectedDispute.description}
                                </p>
                            </div>

                            {/* PRATINJAU BUKTI LAMPIRAN */}
                            {selectedDispute.evidenceUrl && (
                                <div>
                                    <p className="mb-1.5 text-xs font-bold text-[#17233A]">
                                        Pratinjau Bukti Lampiran
                                    </p>
                                    <div className="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                        {isPdfUrl(
                                            selectedDispute.evidenceUrl,
                                        ) ? (
                                            <iframe
                                                src={
                                                    selectedDispute.evidenceUrl
                                                }
                                                title="Bukti Lampiran Sengketa"
                                                className="h-72 w-full"
                                            />
                                        ) : (
                                            <img
                                                src={
                                                    selectedDispute.evidenceUrl
                                                }
                                                alt="Bukti Lampiran Sengketa"
                                                className="max-h-72 w-full object-contain"
                                            />
                                        )}
                                    </div>
                                </div>
                            )}

                            {/* PANEL KEPUTUSAN ADMIN */}
                            {selectedDispute.status === 'resolved' ? (
                                <div className="rounded-xl border border-sky-200 bg-sky-50/70 p-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-xs font-bold text-sky-900">
                                            Catatan Keputusan Akhir Admin
                                        </p>
                                        {selectedDispute.resolvedAt && (
                                            <span className="text-[11px] text-sky-700">
                                                Selesai:{' '}
                                                {selectedDispute.resolvedAt}
                                            </span>
                                        )}
                                    </div>
                                    <p className="mt-1.5 text-xs leading-relaxed whitespace-pre-line text-sky-900/90">
                                        {selectedDispute.resolutionNote ?? '-'}
                                    </p>
                                </div>
                            ) : (
                                <div className="space-y-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                    <label className="block text-xs font-bold text-[#17233A]">
                                        Catatan Keputusan / Mediasi Admin{' '}
                                        <span className="text-red-500">*</span>
                                    </label>
                                    <textarea
                                        rows={3}
                                        value={resolutionNote}
                                        onChange={(e) => {
                                            setResolutionNote(e.target.value);
                                            if (resolutionError) {
                                                setResolutionError(null);
                                            }
                                        }}
                                        placeholder="Tuliskan hasil mediasi atau keputusan penyelesaian sengketa (minimal 10 karakter)..."
                                        className="w-full rounded-xl border border-slate-200 bg-white p-3 text-xs text-[#17233A] focus:border-[#173B7A] focus:outline-none"
                                    />
                                    {resolutionError && (
                                        <p className="text-[11px] font-medium text-red-600">
                                            {resolutionError}
                                        </p>
                                    )}
                                </div>
                            )}
                        </div>

                        {/* MODAL FOOTER */}
                        <div className="mt-5 flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                            {selectedDispute.status === 'resolved' ? (
                                <button
                                    type="button"
                                    onClick={() => setSelectedDispute(null)}
                                    className="cursor-pointer rounded-xl bg-[#173B7A] px-5 py-2 text-xs font-bold text-white transition hover:bg-[#14356E]"
                                >
                                    Tutup
                                </button>
                            ) : (
                                <>
                                    <button
                                        type="button"
                                        onClick={() => setSelectedDispute(null)}
                                        className="cursor-pointer rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                                    >
                                        Batal
                                    </button>

                                    {selectedDispute.status !== 'mediation' && (
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={handleMarkMediation}
                                            className="cursor-pointer rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-bold text-amber-800 transition hover:bg-amber-100 disabled:opacity-50"
                                        >
                                            Tandai Dalam Mediasi
                                        </button>
                                    )}

                                    <button
                                        type="button"
                                        disabled={processing}
                                        onClick={handleResolveDispute}
                                        className="cursor-pointer rounded-xl bg-[#173B7A] px-5 py-2 text-xs font-bold text-white transition hover:bg-[#14356E] disabled:opacity-50"
                                    >
                                        {processing
                                            ? 'Menyimpan...'
                                            : 'Selesaikan Sengketa'}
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
