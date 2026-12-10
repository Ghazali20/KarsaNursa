import { Head } from '@inertiajs/react';
import {
    CheckCircle2,
    ClipboardCheck,
    Flag,
    History,
    Search,
    ShieldAlert,
    ShieldCheck,
    Wallet,
    X,
} from 'lucide-react';
import { useMemo, useState } from 'react';

type LogCategory =
    | 'verification'
    | 'moderation'
    | 'ledger'
    | 'dispute'
    | 'system';

type ActivityLogItem = {
    id: number;
    logCode: string;
    category: LogCategory;
    categoryLabel: string;
    title: string;
    description: string;
    actorName: string;
    isSensitive: boolean;
    timeLabel: string;
    fullDateTime: string;
    ipAddress: string | null;
    subjectType: string | null;
    subjectId: number | null;
    metadata: Record<string, unknown>;
};

type ActivityLogStats = {
    todayCount: number;
    sensitiveCount: number;
    actorCoverageRate: number;
    auditIntegrityRate: number;
};

type Props = {
    stats: ActivityLogStats;
    logs: ActivityLogItem[];
};

type CategoryFilter =
    | 'all'
    | 'verification'
    | 'moderation'
    | 'ledger'
    | 'dispute'
    | 'system';

const CATEGORY_VISUALS: Record<
    LogCategory,
    {
        badgeClass: string;
        iconWrapperClass: string;
        icon: typeof History;
    }
> = {
    ledger: {
        badgeClass: 'border border-emerald-200 bg-emerald-50 text-emerald-700',
        iconWrapperClass: 'bg-emerald-50 text-emerald-600',
        icon: Wallet,
    },
    moderation: {
        badgeClass: 'border border-[#B6E2EC] bg-[#D8F1F6] text-[#173765]',
        iconWrapperClass: 'bg-[#D8F1F6] text-[#173765]',
        icon: ClipboardCheck,
    },
    verification: {
        badgeClass: 'border border-indigo-200 bg-indigo-50 text-indigo-700',
        iconWrapperClass: 'bg-indigo-50 text-indigo-600',
        icon: ShieldCheck,
    },
    dispute: {
        badgeClass: 'border border-[#D98A48]/25 bg-[#FFF4E8] text-[#D98A48]',
        iconWrapperClass: 'bg-[#FFF4E8] text-[#D98A48]',
        icon: Flag,
    },
    system: {
        badgeClass: 'border border-slate-200 bg-slate-100 text-slate-600',
        iconWrapperClass: 'bg-slate-100 text-slate-500',
        icon: History,
    },
};

function getCategoryVisual(category: LogCategory) {
    return CATEGORY_VISUALS[category] ?? CATEGORY_VISUALS.system;
}

function formatMetadataKey(key: string): string {
    return key
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
}

function formatMetadataValue(value: unknown): string {
    if (value === null || value === undefined) return '-';
    if (typeof value === 'string' || typeof value === 'number') {
        return String(value);
    }
    if (typeof value === 'boolean') {
        return value ? 'Ya' : 'Tidak';
    }
    return JSON.stringify(value);
}

export default function AdminLogsIndex({ stats, logs }: Props) {
    const [searchQuery, setSearchQuery] = useState('');
    const [categoryFilter, setCategoryFilter] = useState<CategoryFilter>('all');
    const [selectedLog, setSelectedLog] = useState<ActivityLogItem | null>(
        null,
    );

    const filteredLogs = useMemo(() => {
        const keyword = searchQuery.trim().toLowerCase();

        return logs.filter((item) => {
            if (categoryFilter !== 'all' && item.category !== categoryFilter) {
                return false;
            }

            if (keyword === '') {
                return true;
            }

            return [
                item.logCode,
                item.title,
                item.description,
                item.actorName,
                item.categoryLabel,
            ].some((field) => field.toLowerCase().includes(keyword));
        });
    }, [logs, searchQuery, categoryFilter]);

    const summaryCards = [
        {
            label: 'Aktivitas hari ini',
            value: `${stats.todayCount.toLocaleString('id-ID')} Log`,
            subtitle: 'Semua layanan tercatat',
            icon: History,
            iconClass: 'bg-slate-100 text-slate-600',
        },
        {
            label: 'Aksi sensitif',
            value: `${stats.sensitiveCount.toLocaleString('id-ID')} Aksi`,
            subtitle: `${stats.actorCoverageRate}% memiliki pelaksana`,
            icon: ShieldCheck,
            iconClass: 'bg-amber-50 text-amber-600',
        },
        {
            label: 'Integritas audit',
            value: `${stats.auditIntegrityRate}%`,
            subtitle: 'Tidak ada anomali',
            icon: CheckCircle2,
            iconClass: 'bg-sky-50 text-[#173B7A]',
        },
    ];

    const selectedMetadataEntries = selectedLog
        ? Object.entries(selectedLog.metadata ?? {})
        : [];

    return (
        <>
            <Head title="Log Aktivitas" />
            <main className="min-h-[calc(100svh-70px)] w-full bg-[#173B7A] px-4 py-8 text-[#192842] sm:px-6 lg:px-8 lg:py-10">
                <div className="mx-auto max-w-[1440px] space-y-5">
                    {/* HERO HEADER */}
                    <header>
                        <p className="text-[11px] font-bold tracking-widest text-sky-200 uppercase">
                            AUDIT SISTEM
                        </p>
                        <h1 className="mt-1.5 text-[28px] font-semibold tracking-tight text-white">
                            Log aktivitas
                        </h1>
                        <p className="mt-1.5 text-xs text-white/85">
                            Jejak audit perubahan status, verifikasi, moderasi,
                            dan transaksi ledger.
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

                    {/* KONTAINER DAFTAR LOG */}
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
                                    value={categoryFilter}
                                    onChange={(e) =>
                                        setCategoryFilter(
                                            e.target.value as CategoryFilter,
                                        )
                                    }
                                    className="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-[#17233A] focus:border-[#173B7A] focus:outline-none"
                                >
                                    <option value="all">Semua status</option>
                                    <option value="verification">
                                        Verifikasi Akun
                                    </option>
                                    <option value="moderation">
                                        Moderasi Tugas
                                    </option>
                                    <option value="ledger">
                                        Transaksi Ledger
                                    </option>
                                    <option value="dispute">
                                        Resolusi Sengketa
                                    </option>
                                    <option value="system">
                                        Aktivitas Sistem
                                    </option>
                                </select>
                            </div>
                        </div>

                        {/* DAFTAR BARIS LOG AKTIVITAS */}
                        {filteredLogs.length === 0 ? (
                            <div className="py-14 text-center">
                                <div className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <History className="size-6" />
                                </div>
                                <h3 className="mt-3 text-sm font-bold text-[#17233A]">
                                    Belum ada log aktivitas
                                </h3>
                                <p className="mt-1 text-xs text-slate-500">
                                    Tidak ditemukan catatan audit yang sesuai
                                    dengan filter pencarian Anda.
                                </p>
                            </div>
                        ) : (
                            <div className="divide-y divide-slate-100">
                                {filteredLogs.map((item) => {
                                    const visual = getCategoryVisual(
                                        item.category,
                                    );
                                    const RowIcon = visual.icon;

                                    return (
                                        <div
                                            key={item.id}
                                            className="flex flex-col justify-between gap-4 py-4 transition hover:bg-slate-50/60 sm:flex-row sm:items-center sm:px-2"
                                        >
                                            <div className="flex items-center gap-3.5">
                                                <div
                                                    className={`flex size-11 shrink-0 items-center justify-center rounded-xl ${visual.iconWrapperClass}`}
                                                >
                                                    <RowIcon className="size-5" />
                                                </div>

                                                <div>
                                                    <h3 className="text-sm font-bold text-[#17233A]">
                                                        {item.logCode} ·{' '}
                                                        {item.title}
                                                    </h3>
                                                    <p className="mt-0.5 text-xs text-slate-500">
                                                        {item.description}
                                                    </p>
                                                </div>
                                            </div>

                                            <div className="flex items-center justify-between gap-4 sm:justify-end">
                                                <span
                                                    className={`rounded-full px-3 py-1 text-xs font-semibold ${visual.badgeClass}`}
                                                >
                                                    {item.timeLabel}
                                                </span>

                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setSelectedLog(item)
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

            {/* MODAL TINJAU DETAIL JEJAK AUDIT (READ-ONLY) */}
            {selectedLog && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
                    <div className="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                        {/* HEADER MODAL */}
                        <div className="flex items-start justify-between gap-3 border-b border-slate-200 pb-4">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-xs font-bold text-[#173B7A]">
                                        {selectedLog.logCode}
                                    </span>
                                    <span
                                        className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${
                                            getCategoryVisual(
                                                selectedLog.category,
                                            ).badgeClass
                                        }`}
                                    >
                                        {selectedLog.categoryLabel}
                                    </span>
                                    {selectedLog.isSensitive && (
                                        <span className="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">
                                            <ShieldAlert className="size-3" />
                                            <span>Aksi Sensitif</span>
                                        </span>
                                    )}
                                </div>
                                <h2 className="mt-1.5 text-lg font-bold text-[#17233A]">
                                    {selectedLog.title}
                                </h2>
                            </div>

                            <button
                                type="button"
                                onClick={() => setSelectedLog(null)}
                                className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="size-5" />
                            </button>
                        </div>

                        <div className="mt-4 space-y-4">
                            {/* DETAIL PELAKSANA & WAKTU */}
                            <div className="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/80 p-4 text-xs sm:grid-cols-2">
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Pelaksana Aksi
                                    </p>
                                    <p className="mt-0.5 font-bold text-[#17233A]">
                                        {selectedLog.actorName}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Waktu Kejadian
                                    </p>
                                    <p className="mt-0.5 font-semibold text-[#17233A]">
                                        {selectedLog.fullDateTime}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Alamat IP
                                    </p>
                                    <p className="mt-0.5 font-mono text-[#173B7A]">
                                        {selectedLog.ipAddress ?? '-'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] font-semibold text-slate-400 uppercase">
                                        Referensi Objek
                                    </p>
                                    <p className="mt-0.5 font-semibold text-[#17233A]">
                                        {selectedLog.subjectType
                                            ? `${selectedLog.subjectType.split('\\').pop()} #${selectedLog.subjectId ?? '-'}`
                                            : '-'}
                                    </p>
                                </div>
                            </div>

                            {/* DESKRIPSI LENGKAP */}
                            <div>
                                <p className="mb-1.5 text-xs font-bold text-[#17233A]">
                                    Deskripsi Aktivitas
                                </p>
                                <p className="rounded-xl border border-slate-200 bg-white p-3.5 text-xs leading-relaxed text-slate-600">
                                    {selectedLog.description}
                                </p>
                            </div>

                            {/* METADATA & DETAIL PERUBAHAN */}
                            <div>
                                <p className="mb-1.5 text-xs font-bold text-[#17233A]">
                                    Metadata &amp; Detail Perubahan
                                </p>
                                {selectedMetadataEntries.length === 0 ? (
                                    <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-400">
                                        Tidak ada metadata tambahan yang
                                        tercatat.
                                    </p>
                                ) : (
                                    <div className="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-slate-50/60">
                                        {selectedMetadataEntries.map(
                                            ([key, value]) => (
                                                <div
                                                    key={key}
                                                    className="flex flex-col justify-between gap-1 px-4 py-2.5 text-xs sm:flex-row sm:items-center"
                                                >
                                                    <span className="font-semibold text-slate-500">
                                                        {formatMetadataKey(key)}
                                                    </span>
                                                    <span className="font-semibold text-[#17233A] sm:text-right">
                                                        {formatMetadataValue(
                                                            value,
                                                        )}
                                                    </span>
                                                </div>
                                            ),
                                        )}
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* FOOTER MODAL */}
                        <div className="mt-5 flex justify-end border-t border-slate-200 pt-4">
                            <button
                                type="button"
                                onClick={() => setSelectedLog(null)}
                                className="cursor-pointer rounded-xl bg-[#173B7A] px-5 py-2 text-xs font-bold text-white transition hover:bg-[#14356E]"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
