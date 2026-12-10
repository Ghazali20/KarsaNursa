import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Clock3,
    Coins,
    Eye,
    FileUp,
    Landmark,
    Search,
    Send,
    Wallet,
    X,
    XCircle,
} from 'lucide-react';
import { useEffect, useMemo, useState, type FormEvent } from 'react';
import { toast } from 'sonner';

type AdminPaymentItem = {
    id: number;
    code: string;
    taskTitle: string;
    businessName: string;
    employerName: string;
    workerName: string;
    workerEmail: string;
    bankName: string | null;
    accountNumber: string | null;
    accountHolderName: string | null;
    baseWage?: number;
    lateMinutes?: number;
    latePenaltyPercent?: number;
    latePenaltyAmount?: number;
    amount: number;
    adminFee: number;
    totalPaidByEmployer: number;
    status: string;
    statusLabel: string;
    employerTransferProofUrl: string | null;
    adminDisbursementProofUrl: string | null;
    validationNote: string | null;
    adminValidatedAt: string | null;
    disbursedAt: string | null;
    createdAt: string;
};

type AdminPaymentStats = {
    pendingValidationCount: number;
    readyToDisburseCount: number;
    disbursedCount: number;
    totalAdminFeeRevenue: number;
};

type Props = {
    stats: AdminPaymentStats;
    payments: AdminPaymentItem[];
};

type StatusFilter =
    | 'all'
    | 'pending_admin_validation'
    | 'validated_by_admin'
    | 'disbursed'
    | 'rejected';

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

function statusBadgeClass(status: string): string {
    if (status === 'pending_admin_validation') {
        return 'bg-amber-50 text-amber-700';
    }
    if (status === 'validated_by_admin') {
        return 'bg-sky-100 text-sky-800';
    }
    if (status === 'disbursed' || status === 'paid') {
        return 'bg-emerald-50 text-emerald-700';
    }
    if (status === 'rejected') {
        return 'bg-rose-50 text-rose-700';
    }
    return 'bg-slate-100 text-slate-600';
}

function isPdfUrl(url: string): boolean {
    return url.toLowerCase().split('?')[0].endsWith('.pdf');
}

export default function AdminPaymentsIndex({ stats, payments }: Props) {
    const pageProps = usePage().props as unknown as {
        flash?: { success?: string; error?: string };
    };

    const [searchQuery, setSearchQuery] = useState('');
    const [statusFilter, setStatusFilter] = useState<StatusFilter>('all');
    const [validateTarget, setValidateTarget] =
        useState<AdminPaymentItem | null>(null);
    const [rejectNote, setRejectNote] = useState('');
    const [rejectMode, setRejectMode] = useState(false);
    const [rejectError, setRejectError] = useState<string | null>(null);
    const [processing, setProcessing] = useState(false);

    const [disburseTarget, setDisburseTarget] =
        useState<AdminPaymentItem | null>(null);

    const [disbursementProofModal, setDisbursementProofModal] =
        useState<AdminPaymentItem | null>(null);

    const disburseForm = useForm<{ disbursement_proof: File | null }>({
        disbursement_proof: null,
    });

    useEffect(() => {
        if (pageProps.flash?.success) {
            toast.success(pageProps.flash.success);
        }
        if (pageProps.flash?.error) {
            toast.error(pageProps.flash.error);
        }
    }, [pageProps.flash]);

    const filteredPayments = useMemo(() => {
        const keyword = searchQuery.trim().toLowerCase();

        return payments.filter((item) => {
            if (statusFilter === 'disbursed') {
                if (item.status !== 'disbursed' && item.status !== 'paid') {
                    return false;
                }
            } else if (statusFilter !== 'all' && item.status !== statusFilter) {
                return false;
            }

            if (keyword === '') {
                return true;
            }

            return [
                item.code,
                item.taskTitle,
                item.businessName,
                item.workerName,
                item.employerName,
            ].some((field) => field.toLowerCase().includes(keyword));
        });
    }, [payments, searchQuery, statusFilter]);

    const openValidateModal = (item: AdminPaymentItem) => {
        setValidateTarget(item);
        setRejectMode(false);
        setRejectNote('');
        setRejectError(null);
    };

    const handleValidateTransfer = () => {
        if (!validateTarget || processing) return;

        setProcessing(true);
        router.patch(
            `/admin/payments/${validateTarget.id}/validate`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setValidateTarget(null);
                },
                onError: (errors) => {
                    toast.error(
                        Object.values(errors)[0] ??
                            'Gagal memvalidasi dana masuk.',
                    );
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    const handleRejectTransfer = () => {
        if (!validateTarget || processing) return;

        const trimmed = rejectNote.trim();
        if (trimmed.length < 5) {
            setRejectError('Alasan penolakan minimal 5 karakter.');
            return;
        }

        setProcessing(true);
        setRejectError(null);
        router.patch(
            `/admin/payments/${validateTarget.id}/reject`,
            { validation_note: trimmed },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setValidateTarget(null);
                    setRejectMode(false);
                    setRejectNote('');
                },
                onError: (errors) => {
                    setRejectError(
                        Object.values(errors)[0] ??
                            'Gagal menolak bukti transfer.',
                    );
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    const handleDisburseSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!disburseTarget) return;

        disburseForm.post(`/admin/payments/${disburseTarget.id}/disburse`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setDisburseTarget(null);
                disburseForm.reset();
            },
        });
    };

    const summaryCards = [
        {
            label: 'Menunggu Validasi',
            value: `${stats.pendingValidationCount.toLocaleString('id-ID')} Transaksi`,
            subtitle: 'Bukti transfer dari UMKM',
            icon: Clock3,
            iconClass: 'bg-amber-50 text-amber-600',
        },
        {
            label: 'Siap Diteruskan',
            value: `${stats.readyToDisburseCount.toLocaleString('id-ID')} Transaksi`,
            subtitle: 'Dana masuk tervalidasi',
            icon: Send,
            iconClass: 'bg-sky-50 text-[#173B7A]',
        },
        {
            label: 'Sudah Dicairkan',
            value: `${stats.disbursedCount.toLocaleString('id-ID')} Transaksi`,
            subtitle: 'Transfer Worker',
            icon: CheckCircle2,
            iconClass: 'bg-emerald-50 text-emerald-600',
        },
        {
            label: 'Total Pendapatan Biaya Admin',
            value: formatRupiah(stats.totalAdminFeeRevenue),
            subtitle: 'Biaya layanan 5% tervalidasi',
            icon: Coins,
            iconClass: 'bg-indigo-50 text-indigo-700',
        },
    ];

    return (
        <>
            <Head title="Validasi Pembayaran" />
            <main className="min-h-[calc(100svh-70px)] w-full bg-[#173B7A] px-4 py-8 text-[#192842] sm:px-6 lg:px-8 lg:py-10">
                <div className="mx-auto max-w-[1440px] space-y-5">
                    {/* HERO HEADER */}
                    <header>
                        <p className="text-[11px] font-bold tracking-widest text-sky-200 uppercase">
                            REKENING BERSAMA &amp; ESCROW
                        </p>
                        <h1 className="mt-1.5 text-[28px] font-semibold tracking-tight text-white">
                            Validasi pembayaran
                        </h1>
                        <p className="mt-1.5 text-xs text-white/85">
                            Validasi bukti transfer dari UMKM (termasuk biaya
                            admin 5%) dan teruskan upah bersih ke rekening
                            Worker.
                        </p>
                    </header>

                    {/* 4 KARTU RINGKASAN */}
                    <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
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
                                        <p className="mt-2 text-xl font-bold tracking-tight text-[#17233A]">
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

                    {/* DAFTAR TRANSAKSI */}
                    <section className="rounded-2xl bg-white p-5 shadow-xs sm:p-6">
                        <div className="flex flex-col justify-between gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                            <div className="relative w-full sm:max-w-sm">
                                <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={searchQuery}
                                    onChange={(e) =>
                                        setSearchQuery(e.target.value)
                                    }
                                    placeholder="Cari kode, tugas, UMKM, atau pekerja..."
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-4 pl-10 text-xs text-[#17233A] transition focus:border-[#173B7A] focus:bg-white focus:outline-none"
                                />
                            </div>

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
                                <option value="pending_admin_validation">
                                    Menunggu Validasi Admin
                                </option>
                                <option value="validated_by_admin">
                                    Divalidasi Admin (Siap Cair)
                                </option>
                                <option value="disbursed">
                                    Diteruskan ke Pekerja
                                </option>
                                <option value="rejected">
                                    Perlu Upload Ulang
                                </option>
                            </select>
                        </div>

                        {filteredPayments.length === 0 ? (
                            <div className="py-14 text-center">
                                <div className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <Wallet className="size-6" />
                                </div>
                                <h3 className="mt-3 text-sm font-bold text-[#17233A]">
                                    Belum ada transaksi pembayaran
                                </h3>
                                <p className="mt-1 text-xs text-slate-500">
                                    Pembayaran yang diajukan UMKM akan muncul di
                                    halaman ini.
                                </p>
                            </div>
                        ) : (
                            <div className="divide-y divide-slate-100">
                                {filteredPayments.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex flex-col justify-between gap-4 py-4 transition hover:bg-slate-50/60 lg:flex-row lg:items-center lg:px-2"
                                    >
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-mono text-xs font-bold text-[#173B7A]">
                                                    {item.code}
                                                </span>
                                                <span
                                                    className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${statusBadgeClass(
                                                        item.status,
                                                    )}`}
                                                >
                                                    {item.statusLabel}
                                                </span>
                                            </div>
                                            <h3 className="text-sm font-bold text-[#17233A]">
                                                {item.taskTitle}
                                            </h3>
                                            <p className="text-xs text-slate-500">
                                                UMKM: {item.businessName} →
                                                Worker: {item.workerName}
                                            </p>
                                        </div>

                                        <div className="grid grid-cols-3 gap-3 rounded-xl border border-slate-100 bg-slate-50/80 px-3.5 py-2 text-xs">
                                            <div>
                                                <span className="block text-[10px] text-slate-400 uppercase">
                                                    Upah Worker
                                                </span>
                                                <span className="font-bold text-[#17233A]">
                                                    {formatRupiah(item.amount)}
                                                </span>
                                                {(item.latePenaltyAmount ?? 0) >
                                                    0 && (
                                                    <span className="mt-0.5 block text-[10px] font-semibold text-rose-600">
                                                        Potongan telat{' '}
                                                        {
                                                            item.latePenaltyPercent
                                                        }
                                                        % (-
                                                        {formatRupiah(
                                                            item.latePenaltyAmount ??
                                                                0,
                                                        )}
                                                        )
                                                    </span>
                                                )}
                                            </div>
                                            <div>
                                                <span className="block text-[10px] text-slate-400 uppercase">
                                                    Biaya Admin 5%
                                                </span>
                                                <span className="font-bold text-indigo-700">
                                                    {formatRupiah(
                                                        item.adminFee,
                                                    )}
                                                </span>
                                            </div>
                                            <div>
                                                <span className="block text-[10px] text-slate-400 uppercase">
                                                    Total Transfer
                                                </span>
                                                <span className="font-extrabold text-[#173B7A]">
                                                    {formatRupiah(
                                                        item.totalPaidByEmployer,
                                                    )}
                                                </span>
                                            </div>
                                        </div>

                                        <div className="flex shrink-0 flex-nowrap items-center gap-2">
                                            {item.employerTransferProofUrl && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openValidateModal(item)
                                                    }
                                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold whitespace-nowrap text-[#173B7A] transition hover:bg-slate-50"
                                                >
                                                    <Eye className="size-3.5 shrink-0" />
                                                    <span>
                                                        {item.status ===
                                                        'pending_admin_validation'
                                                            ? 'Tinjau & Validasi'
                                                            : 'Lihat Bukti'}
                                                    </span>
                                                </button>
                                            )}

                                            {item.status ===
                                                'validated_by_admin' && (
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        disburseForm.reset();
                                                        setDisburseTarget(item);
                                                    }}
                                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#173B7A] px-3.5 py-2 text-xs font-bold whitespace-nowrap text-white shadow-xs transition hover:bg-[#14356E]"
                                                >
                                                    <Send className="size-3.5 shrink-0" />
                                                    <span>Transfer Worker</span>
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            </main>

            {/* MODAL TAHAP 1: VALIDASI DANA MASUK DARI UMKM */}
            {validateTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
                    <div className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                        <div className="flex items-start justify-between gap-3 border-b border-slate-200 pb-4">
                            <div>
                                <div className="flex items-center gap-2">
                                    <span className="font-mono text-xs font-bold text-[#173B7A]">
                                        {validateTarget.code}
                                    </span>
                                    <span
                                        className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${statusBadgeClass(
                                            validateTarget.status,
                                        )}`}
                                    >
                                        {validateTarget.statusLabel}
                                    </span>
                                </div>
                                <h2 className="mt-1 text-lg font-bold text-[#17233A]">
                                    Bukti Transfer UMKM —{' '}
                                    {validateTarget.taskTitle}
                                </h2>
                            </div>

                            <button
                                type="button"
                                onClick={() => setValidateTarget(null)}
                                className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="size-5" />
                            </button>
                        </div>

                        <div className="mt-4 space-y-4">
                            <div className="grid grid-cols-3 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs">
                                <div>
                                    <p className="text-[11px] text-slate-400">
                                        Upah Worker
                                    </p>
                                    <p className="mt-0.5 font-bold text-[#17233A]">
                                        {formatRupiah(validateTarget.amount)}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] text-slate-400">
                                        Biaya Admin (5%)
                                    </p>
                                    <p className="mt-0.5 font-bold text-indigo-700">
                                        {formatRupiah(validateTarget.adminFee)}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[11px] text-slate-400">
                                        Total Transfer UMKM
                                    </p>
                                    <p className="mt-0.5 font-extrabold text-[#173B7A]">
                                        {formatRupiah(
                                            validateTarget.totalPaidByEmployer,
                                        )}
                                    </p>
                                </div>
                            </div>

                            {validateTarget.employerTransferProofUrl && (
                                <div className="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                    {isPdfUrl(
                                        validateTarget.employerTransferProofUrl,
                                    ) ? (
                                        <iframe
                                            src={
                                                validateTarget.employerTransferProofUrl
                                            }
                                            title="Bukti Transfer UMKM"
                                            className="h-72 w-full"
                                        />
                                    ) : (
                                        <img
                                            src={
                                                validateTarget.employerTransferProofUrl
                                            }
                                            alt="Bukti Transfer UMKM"
                                            className="max-h-72 w-full object-contain"
                                        />
                                    )}
                                </div>
                            )}

                            {validateTarget.adminDisbursementProofUrl && (
                                <div className="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-xs">
                                    <p className="font-bold text-emerald-800">
                                        Bukti Pencairan Admin ke Worker
                                    </p>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setDisbursementProofModal(
                                                validateTarget,
                                            )
                                        }
                                        className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-emerald-300 bg-white px-3 py-1.5 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100/60"
                                    >
                                        <Eye className="size-3.5" />
                                        <span>Lihat Bukti Pencairan</span>
                                    </button>
                                </div>
                            )}

                            {rejectMode && (
                                <div className="space-y-2 rounded-xl border border-rose-200 bg-rose-50/60 p-3.5">
                                    <label className="block text-xs font-bold text-rose-900">
                                        Alasan Penolakan Bukti Transfer *
                                    </label>
                                    <textarea
                                        rows={3}
                                        value={rejectNote}
                                        onChange={(e) => {
                                            setRejectNote(e.target.value);
                                            if (rejectError) {
                                                setRejectError(null);
                                            }
                                        }}
                                        placeholder="Jelaskan ketidaksesuaian nominal atau kejelasan bukti transfer..."
                                        className="w-full rounded-xl border border-rose-200 bg-white p-2.5 text-xs text-slate-800 focus:outline-none"
                                    />
                                    {rejectError && (
                                        <p className="text-[11px] font-medium text-rose-600">
                                            {rejectError}
                                        </p>
                                    )}
                                </div>
                            )}
                        </div>

                        <div className="mt-5 flex flex-wrap justify-end gap-2.5 border-t border-slate-200 pt-4">
                            <button
                                type="button"
                                onClick={() => setValidateTarget(null)}
                                className="cursor-pointer rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                            >
                                Tutup
                            </button>

                            {validateTarget.status ===
                                'pending_admin_validation' &&
                                (rejectMode ? (
                                    <>
                                        <button
                                            type="button"
                                            onClick={() => setRejectMode(false)}
                                            className="cursor-pointer rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                                        >
                                            Batal Tolak
                                        </button>
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={handleRejectTransfer}
                                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 disabled:opacity-50"
                                        >
                                            <XCircle className="size-4" />
                                            <span>Konfirmasi Tolak Bukti</span>
                                        </button>
                                    </>
                                ) : (
                                    <>
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={() => setRejectMode(true)}
                                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 disabled:opacity-50"
                                        >
                                            <XCircle className="size-4" />
                                            <span>Tolak Bukti</span>
                                        </button>
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={handleValidateTransfer}
                                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#173B7A] px-4 py-2 text-xs font-bold text-white hover:bg-[#14356E] disabled:opacity-50"
                                        >
                                            <CheckCircle2 className="size-4" />
                                            <span>Validasi Dana Masuk</span>
                                        </button>
                                    </>
                                ))}
                        </div>
                    </div>
                </div>
            )}

            {/* MODAL TAHAP 2: TERUSKAN DANA KE REKENING WORKER */}
            {disburseTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                        <div className="flex items-start justify-between gap-3 border-b border-slate-200 pb-4">
                            <div>
                                <span className="font-mono text-xs font-bold text-[#173B7A]">
                                    {disburseTarget.code}
                                </span>
                                <h2 className="mt-0.5 text-lg font-bold text-[#17233A]">
                                    Teruskan Dana ke Worker
                                </h2>
                                <p className="text-xs text-slate-500">
                                    {disburseTarget.taskTitle}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setDisburseTarget(null)}
                                className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X className="size-5" />
                            </button>
                        </div>

                        <form
                            onSubmit={handleDisburseSubmit}
                            className="mt-4 space-y-4"
                        >
                            {/* INFO REKENING WORKER */}
                            <div className="rounded-xl border border-sky-200 bg-sky-50/70 p-4">
                                <div className="flex items-center gap-2 text-xs font-bold text-[#173B7A]">
                                    <Landmark className="size-4" />
                                    <span>Rekening Tujuan Worker</span>
                                </div>
                                {disburseTarget.bankName &&
                                disburseTarget.accountNumber ? (
                                    <div className="mt-2.5 space-y-1 text-xs text-slate-700">
                                        <p>
                                            Bank:{' '}
                                            <strong className="text-[#17233A]">
                                                {disburseTarget.bankName}
                                            </strong>
                                        </p>
                                        <p>
                                            Nomor Rekening:{' '}
                                            <strong className="font-mono text-[#17233A]">
                                                {disburseTarget.accountNumber}
                                            </strong>
                                        </p>
                                        <p>
                                            Atas Nama:{' '}
                                            <strong className="text-[#17233A]">
                                                {disburseTarget.accountHolderName ||
                                                    disburseTarget.workerName}
                                            </strong>
                                        </p>
                                    </div>
                                ) : (
                                    <div className="mt-2 flex items-start gap-2 text-xs text-amber-800">
                                        <AlertTriangle className="mt-0.5 size-4 shrink-0" />
                                        <span>
                                            Worker belum melengkapi data
                                            rekening di profilnya. Hubungi{' '}
                                            {disburseTarget.workerName} (
                                            {disburseTarget.workerEmail})
                                            sebelum transfer.
                                        </span>
                                    </div>
                                )}

                                <div className="mt-3 border-t border-sky-200 pt-2.5 text-xs">
                                    <span className="text-slate-600">
                                        Nominal Upah Bersih Ditransfer:{' '}
                                    </span>
                                    <strong className="text-sm font-extrabold text-[#173B7A]">
                                        {formatRupiah(disburseTarget.amount)}
                                    </strong>
                                </div>
                            </div>

                            {/* UPLOAD BUKTI PENCAIRAN ADMIN */}
                            <div>
                                <label className="mb-1 block text-xs font-bold text-[#17233A]">
                                    Upload Bukti Transfer ke Worker{' '}
                                    <span className="text-rose-500">*</span>
                                </label>
                                <label className="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3.5 py-3 text-xs text-slate-600 transition hover:border-[#173B7A] hover:bg-sky-50/40">
                                    <span className="flex items-center gap-2 truncate">
                                        <FileUp className="size-4 shrink-0 text-[#173B7A]" />
                                        <span className="truncate">
                                            {disburseForm.data
                                                .disbursement_proof
                                                ? disburseForm.data
                                                      .disbursement_proof.name
                                                : 'Pilih bukti transfer (JPG, PNG, PDF, maks 5 MB)'}
                                        </span>
                                    </span>
                                    <input
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.pdf"
                                        required
                                        className="hidden"
                                        onChange={(e) =>
                                            disburseForm.setData(
                                                'disbursement_proof',
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </label>
                                {disburseForm.errors.disbursement_proof && (
                                    <p className="mt-1 text-[11px] font-medium text-rose-600">
                                        {disburseForm.errors.disbursement_proof}
                                    </p>
                                )}
                            </div>

                            <div className="flex justify-end gap-2 border-t border-slate-200 pt-3">
                                <button
                                    type="button"
                                    onClick={() => setDisburseTarget(null)}
                                    className="cursor-pointer rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={disburseForm.processing}
                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#173B7A] px-4 py-2 text-xs font-bold text-white hover:bg-[#14356E] disabled:opacity-50"
                                >
                                    <Send className="size-3.5" />
                                    <span>
                                        {disburseForm.processing
                                            ? 'Memproses...'
                                            : 'Konfirmasi & Teruskan Dana'}
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* MODAL POPUP BUKTI PENCAIRAN ADMIN KE WORKER */}
            {disbursementProofModal &&
                disbursementProofModal.adminDisbursementProofUrl && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
                        <div className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                            <div className="flex items-start justify-between gap-3 border-b border-slate-200 pb-3.5">
                                <div>
                                    <span className="font-mono text-xs font-bold text-[#173B7A]">
                                        {disbursementProofModal.code}
                                    </span>
                                    <h3 className="mt-0.5 text-base font-bold text-[#17233A]">
                                        Bukti Pencairan Admin ke Worker
                                    </h3>
                                    <p className="mt-0.5 text-xs text-slate-500">
                                        {disbursementProofModal.taskTitle} ·{' '}
                                        {disbursementProofModal.workerName}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setDisbursementProofModal(null)
                                    }
                                    className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                                >
                                    <X className="size-5" />
                                </button>
                            </div>

                            <div className="mt-4 space-y-4 text-xs">
                                <div className="grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                                    <div>
                                        <span className="block text-[10px] font-semibold text-slate-400 uppercase">
                                            Upah Bersih Diteruskan
                                        </span>
                                        <span className="mt-0.5 block text-sm font-extrabold text-emerald-700">
                                            {formatRupiah(
                                                disbursementProofModal.amount,
                                            )}
                                        </span>
                                    </div>
                                    <div>
                                        <span className="block text-[10px] font-semibold text-slate-400 uppercase">
                                            Rekening Tujuan Worker
                                        </span>
                                        <span className="mt-0.5 block font-bold text-slate-800">
                                            {disbursementProofModal.bankName ??
                                                'BCA'}{' '}
                                            ·{' '}
                                            {disbursementProofModal.accountNumber ??
                                                '-'}
                                        </span>
                                    </div>
                                </div>

                                <div className="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                    {isPdfUrl(
                                        disbursementProofModal.adminDisbursementProofUrl,
                                    ) ? (
                                        <iframe
                                            src={
                                                disbursementProofModal.adminDisbursementProofUrl
                                            }
                                            title="Bukti Pencairan Admin"
                                            className="h-72 w-full"
                                        />
                                    ) : (
                                        <img
                                            src={
                                                disbursementProofModal.adminDisbursementProofUrl
                                            }
                                            alt="Bukti Pencairan Admin"
                                            className="max-h-72 w-full object-contain"
                                        />
                                    )}
                                </div>
                            </div>

                            <div className="mt-5 flex justify-end border-t border-slate-200 pt-4">
                                <button
                                    type="button"
                                    onClick={() =>
                                        setDisbursementProofModal(null)
                                    }
                                    className="cursor-pointer rounded-xl bg-[#173B7A] px-4 py-2 text-xs font-bold text-white hover:bg-[#14356E]"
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
