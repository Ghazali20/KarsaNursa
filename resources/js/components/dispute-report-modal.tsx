import { useForm } from '@inertiajs/react';
import { AlertTriangle, FileUp, X } from 'lucide-react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';

type DisputeReportModalProps = {
    open: boolean;
    onClose: () => void;
    submitUrl: string;
    contextTitle: string;
    subtitle?: string;
    categories?: string[];
};

const DISPUTE_CATEGORIES = [
    'Ketidaksesuaian durasi kerja',
    'Bukti kerja ditolak',
    'Nominal upah',
    'Keterlambatan / ketidakhadiran',
    'Lainnya',
];

export default function DisputeReportModal({
    open,
    onClose,
    submitUrl,
    contextTitle,
    subtitle,
    categories,
}: DisputeReportModalProps) {
    const categoryOptions =
        categories && categories.length > 0 ? categories : DISPUTE_CATEGORIES;

    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm<{
            title: string;
            priority: 'low' | 'medium' | 'high';
            description: string;
            evidence: File | null;
        }>({
            title: categoryOptions[0],
            priority: 'medium',
            description: '',
            evidence: null,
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
                toast.success('Laporan sengketa berhasil dikirim.', {
                    description:
                        'Tim Admin KarsaNursa akan meninjau laporan Anda.',
                });
                reset();
                onClose();
            },
            onError: () => {
                toast.error('Gagal mengirim laporan sengketa.', {
                    description: 'Periksa kembali isian formulir Anda.',
                });
            },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <div className="flex items-start justify-between gap-3 border-b border-slate-200 pb-3.5">
                    <div className="flex items-center gap-2.5">
                        <div className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <AlertTriangle className="size-5" />
                        </div>
                        <div>
                            <h3 className="text-base font-bold text-[#17233A]">
                                Laporkan Masalah / Sengketa
                            </h3>
                            <p className="text-xs text-[#607087]">
                                {contextTitle}
                                {subtitle ? ` • ${subtitle}` : ''}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={handleClose}
                        className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="mt-4 space-y-4">
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label className="mb-1 block text-xs font-semibold text-[#17233A]">
                                Kategori Masalah{' '}
                                <span className="text-red-500">*</span>
                            </label>
                            <select
                                value={data.title}
                                onChange={(e) =>
                                    setData('title', e.target.value)
                                }
                                className="w-full rounded-xl border border-[#DFE6ED] bg-white px-3 py-2 text-xs text-[#17233A] focus:border-[#173765] focus:outline-none"
                            >
                                {categoryOptions.map((category) => (
                                    <option key={category} value={category}>
                                        {category}
                                    </option>
                                ))}
                            </select>
                            {errors.title && (
                                <p className="mt-1 text-[11px] font-medium text-red-600">
                                    {errors.title}
                                </p>
                            )}
                        </div>

                        <div>
                            <label className="mb-1 block text-xs font-semibold text-[#17233A]">
                                Tingkat Prioritas
                            </label>
                            <select
                                value={data.priority}
                                onChange={(e) =>
                                    setData(
                                        'priority',
                                        e.target.value as
                                            | 'low'
                                            | 'medium'
                                            | 'high',
                                    )
                                }
                                className="w-full rounded-xl border border-[#DFE6ED] bg-white px-3 py-2 text-xs text-[#17233A] focus:border-[#173765] focus:outline-none"
                            >
                                <option value="low">Rendah</option>
                                <option value="medium">Sedang</option>
                                <option value="high">Tinggi</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-semibold text-[#17233A]">
                            Kronologi Masalah{' '}
                            <span className="text-red-500">*</span>
                        </label>
                        <textarea
                            rows={4}
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                            placeholder="Jelaskan kronologi ketidaksesuaian secara jelas (minimal 15 karakter)..."
                            className="w-full rounded-xl border border-[#DFE6ED] p-3 text-xs text-[#17233A] focus:border-[#173765] focus:outline-none"
                        />
                        {errors.description && (
                            <p className="mt-1 text-[11px] font-medium text-red-600">
                                {errors.description}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-semibold text-[#17233A]">
                            Bukti Pendukung (Opsional)
                        </label>
                        <label className="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2.5 text-xs text-[#607087] transition hover:border-[#173765] hover:bg-[#F0F8FB]">
                            <span className="flex items-center gap-2 truncate">
                                <FileUp className="size-4 shrink-0 text-[#173765]" />
                                <span className="truncate">
                                    {data.evidence
                                        ? data.evidence.name
                                        : 'Unggah screenshot / dokumen (JPG, PNG, PDF, maks 5 MB)'}
                                </span>
                            </span>
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.pdf"
                                className="hidden"
                                onChange={(e) =>
                                    setData(
                                        'evidence',
                                        e.target.files?.[0] ?? null,
                                    )
                                }
                            />
                        </label>
                        {errors.evidence && (
                            <p className="mt-1 text-[11px] font-medium text-red-600">
                                {errors.evidence}
                            </p>
                        )}
                    </div>

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-3">
                        <button
                            type="button"
                            onClick={handleClose}
                            className="rounded-xl border border-[#DFE6ED] px-4 py-2 text-xs font-semibold text-[#607087] transition hover:bg-[#F7F9FB]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-xl bg-[#173765] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#21477F] disabled:opacity-50"
                        >
                            {processing ? 'Mengirim...' : 'Kirim Laporan'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
