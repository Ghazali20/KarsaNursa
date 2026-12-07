import { useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Clock3,
    FileUp,
    Landmark,
    ShieldCheck,
    Star,
    X,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';

type EscrowTransferModalProps = {
    open: boolean;
    onClose: () => void;
    submitUrl: string;
    taskTitle: string;
    workerName: string;
    baseWage?: number;
    lateMinutes?: number;
    latePenaltyPercent?: number;
    latePenaltyAmount?: number;
    lateDurationLabel?: string;
    amount: number;
    adminFee: number;
    totalPaidByEmployer: number;
    validationNote?: string | null;
    requireRating?: boolean;
};

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

export default function EscrowTransferModal({
    open,
    onClose,
    submitUrl,
    taskTitle,
    workerName,
    baseWage,
    lateMinutes = 0,
    latePenaltyPercent = 0,
    latePenaltyAmount = 0,
    lateDurationLabel,
    amount,
    adminFee,
    totalPaidByEmployer,
    validationNote,
    requireRating = false,
}: EscrowTransferModalProps) {
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm<{
            transfer_proof: File | null;
            rating: number;
            review_comment: string;
        }>({
            transfer_proof: null,
            rating: 5,
            review_comment: '',
        });

    if (!open) return null;

    const handleClose = () => {
        clearErrors();
        reset();
        onClose();
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post(submitUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Bukti transfer berhasil dikirim.', {
                    description:
                        'Pembayaran sedang menunggu validasi Admin KarsaNursa.',
                });
                reset();
                onClose();
            },
            onError: (errs) => {
                toast.error(
                    Object.values(errs)[0] ??
                        'Gagal mengunggah bukti transfer.',
                );
            },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <div className="flex items-start justify-between gap-3 border-b border-slate-200 pb-3.5">
                    <div>
                        <h3 className="text-base font-bold text-[#17233A]">
                            Pembayaran Dana Rekening Bersama
                        </h3>
                        <p className="mt-0.5 text-xs text-[#607087]">
                            {taskTitle} · Pekerja: {workerName}
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={handleClose}
                        className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="mt-4 space-y-4">
                    {validationNote && (
                        <div className="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800">
                            <AlertTriangle className="mt-0.5 size-4 shrink-0 text-rose-600" />
                            <div>
                                <p className="font-bold">
                                    Catatan Penolakan Admin:
                                </p>
                                <p className="mt-0.5">{validationNote}</p>
                            </div>
                        </div>
                    )}

                    {/* RINCIAN BIAYA */}
                    <div className="space-y-2 rounded-xl border border-[#DFE6ED] bg-[#F7F9FB] p-4 text-xs">
                        <div className="flex items-center justify-between pb-1">
                            <span className="flex items-center gap-1.5 font-semibold text-[#607087]">
                                <Clock3 className="size-3.5" />
                                Status Ketepatan Waktu
                            </span>
                            {lateMinutes > 0 ? (
                                <span className="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                                    Terlambat{' '}
                                    {lateDurationLabel ??
                                        `${lateMinutes} menit`}{' '}
                                    (-{latePenaltyPercent}%)
                                </span>
                            ) : (
                                <span className="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                    Tepat Waktu (0% Potongan)
                                </span>
                            )}
                        </div>
                        <div className="flex items-center justify-between text-[#607087]">
                            <span>Upah Awal</span>
                            <span className="font-semibold text-[#17233A]">
                                {formatRupiah(baseWage ?? amount)}
                            </span>
                        </div>
                        {latePenaltyAmount > 0 && (
                            <div className="flex items-center justify-between text-rose-600">
                                <span>
                                    Potongan Keterlambatan ({latePenaltyPercent}
                                    %)
                                </span>
                                <span className="font-bold">
                                    -{formatRupiah(latePenaltyAmount)}
                                </span>
                            </div>
                        )}
                        <div className="flex items-center justify-between text-[#607087]">
                            <span>Upah Bersih Pekerja</span>
                            <span className="font-semibold text-[#17233A]">
                                {formatRupiah(amount)}
                            </span>
                        </div>
                        <div className="flex items-center justify-between text-[#607087]">
                            <span>Biaya Admin Platform (5%)</span>
                            <span className="font-semibold text-[#17233A]">
                                {formatRupiah(adminFee)}
                            </span>
                        </div>
                        <div className="flex items-center justify-between border-t border-[#DFE6ED] pt-2 text-sm font-extrabold text-[#173765]">
                            <span>Total Transfer ke Admin</span>
                            <span>{formatRupiah(totalPaidByEmployer)}</span>
                        </div>
                    </div>

                    {/* RATING & ULASAN PEKERJA */}
                    {requireRating && (
                        <div className="space-y-2.5 rounded-xl border border-amber-200/80 bg-amber-50/40 p-4 text-xs">
                            <div className="flex items-center justify-between">
                                <label className="font-bold text-[#17233A]">
                                    Beri Rating Kinerja Pekerja{' '}
                                    <span className="text-rose-500">*</span>
                                </label>
                                <span className="font-bold text-amber-600">
                                    {data.rating}/5 Bintang
                                </span>
                            </div>
                            <div className="flex items-center gap-1.5">
                                {[1, 2, 3, 4, 5].map((star) => (
                                    <button
                                        key={star}
                                        type="button"
                                        onClick={() => setData('rating', star)}
                                        className="cursor-pointer rounded-lg p-1 transition hover:scale-110"
                                        aria-label={`Beri ${star} bintang`}
                                    >
                                        <Star
                                            className={`size-6 ${
                                                star <= data.rating
                                                    ? 'fill-amber-400 text-amber-400'
                                                    : 'text-slate-300'
                                            }`}
                                        />
                                    </button>
                                ))}
                            </div>
                            {errors.rating && (
                                <p className="text-[11px] font-medium text-rose-600">
                                    {errors.rating}
                                </p>
                            )}
                            <div>
                                <label className="mb-1 block font-semibold text-[#17233A]">
                                    Ulasan Singkat (Opsional)
                                </label>
                                <textarea
                                    rows={2}
                                    value={data.review_comment}
                                    onChange={(e) =>
                                        setData(
                                            'review_comment',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Contoh: Pekerjaan rapi, komunikatif, dan sesuai arahan."
                                    className="w-full rounded-xl border border-[#DFE6ED] bg-white px-3 py-2 text-xs text-[#17233A] focus:border-[#173765] focus:outline-none"
                                />
                            </div>
                        </div>
                    )}

                    {/* REKENING TUJUAN ADMIN */}
                    <div className="rounded-xl border border-[#D8F1F6] bg-[#F0F8FB] p-4 text-xs">
                        <div className="flex items-center gap-2 font-bold text-[#173765]">
                            <Landmark className="size-4" />
                            <span>Rekening Tujuan Platform KarsaNursa</span>
                        </div>
                        <div className="mt-2 space-y-1 text-[#21477F]">
                            <p>
                                • <strong>BCA:</strong>{' '}
                                <span className="font-mono font-bold">
                                    5220304411
                                </span>{' '}
                                a.n. KarsaNusa
                            </p>
                            <p>
                                • <strong>Mandiri:</strong>{' '}
                                <span className="font-mono font-bold">
                                    1370019283741
                                </span>{' '}
                                a.n. KarsaNusa
                            </p>
                        </div>
                        <p className="mt-2 flex items-center gap-1.5 text-[11px] text-[#607087]">
                            <ShieldCheck className="size-3.5 text-[#173765]" />
                            <span>
                                Dana akan diteruskan Admin ke rekening Worker
                                setelah bukti divalidasi.
                            </span>
                        </p>
                    </div>

                    {/* UPLOAD BUKTI TRANSFER */}
                    <div>
                        <label className="mb-1 block text-xs font-bold text-[#17233A]">
                            Upload Bukti Transfer UMKM{' '}
                            <span className="text-rose-500">*</span>
                        </label>
                        <label className="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-dashed border-[#CBD5E1] bg-slate-50 px-3.5 py-3 text-xs text-[#607087] transition hover:border-[#173765] hover:bg-[#F0F8FB]">
                            <span className="flex items-center gap-2 truncate">
                                <FileUp className="size-4 shrink-0 text-[#173765]" />
                                <span className="truncate">
                                    {data.transfer_proof
                                        ? data.transfer_proof.name
                                        : 'Pilih bukti transfer (JPG, PNG, PDF, maks 5 MB)'}
                                </span>
                            </span>
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.pdf"
                                required
                                className="hidden"
                                onChange={(e) =>
                                    setData(
                                        'transfer_proof',
                                        e.target.files?.[0] ?? null,
                                    )
                                }
                            />
                        </label>
                        {errors.transfer_proof && (
                            <p className="mt-1 text-[11px] font-medium text-rose-600">
                                {errors.transfer_proof}
                            </p>
                        )}
                    </div>

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-3">
                        <button
                            type="button"
                            onClick={handleClose}
                            className="cursor-pointer rounded-xl border border-[#DFE6ED] px-4 py-2 text-xs font-semibold text-[#607087] hover:bg-[#F7F9FB]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="cursor-pointer rounded-xl bg-[#173765] px-4 py-2 text-xs font-bold text-white hover:bg-[#21477F] disabled:opacity-50"
                        >
                            {processing
                                ? 'Mengirim...'
                                : 'Kirim Bukti Transfer'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
