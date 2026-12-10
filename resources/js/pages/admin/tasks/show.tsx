import { router } from '@inertiajs/react';
import {
    BadgeCheck,
    BriefcaseBusiness,
    CalendarClock,
    Clock3,
    Compass,
    ExternalLink,
    FileText,
    History,
    MapPin,
    Radar,
    ShieldCheck,
    Users,
    Wallet,
    X,
} from 'lucide-react';
import { useEffect } from 'react';

export type ReviewTask = {
    id: number;
    title: string;
    category?: string | null;
    status: string;
    statusLabel?: string | null;
    description?: string | null;
    requirements?: string | null;
    instructions?: string | null;
    businessName?: string | null;
    businessEmail?: string | null;
    employerName?: string | null;
    businessVerificationStatus?: string | null;
    createdAt?: string | null;
    submittedAt?: string | null;
    updatedAt?: string | null;
    applicationDeadline?: string | null;
    startsAt?: string | null;
    endsAt?: string | null;
    location?: string | null;
    latitude?: string | null;
    longitude?: string | null;
    attendanceRadiusMeters?: number | null;
    wage?: number | string | null;
    workerQuota?: number | null;
    reviewNotes?: string | null;
};

type Props = {
    task: ReviewTask;
    onClose?: () => void;
    onReviewed?: (task: ReviewTask) => void;
};

const pendingStatuses = new Set(['submitted', 'pending_review', 'pending']);

function formatTime(value?: string | null): string {
    if (!value) return 'Belum tercatat';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum tercatat';

    return date.toLocaleString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatDuration(start?: string | null, end?: string | null): string {
    if (!start || !end) return 'Belum tercatat';
    const startDate = new Date(start);
    const endDate = new Date(end);
    if (
        Number.isNaN(startDate.getTime()) ||
        Number.isNaN(endDate.getTime()) ||
        endDate.getTime() <= startDate.getTime()
    ) {
        return 'Belum tercatat';
    }

    const totalMinutes = Math.round(
        (endDate.getTime() - startDate.getTime()) / 60000,
    );
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;

    if (hours > 0 && minutes > 0) return `${hours} jam ${minutes} menit`;
    if (hours > 0) return `${hours} jam`;
    return `${minutes} menit`;
}

function formatWage(wage?: number | string | null): string {
    if (wage == null || wage === '') return 'Belum tersedia';
    const number = Number(wage);
    if (!Number.isFinite(number)) return String(wage);
    return `Rp ${number.toLocaleString('id-ID')}`;
}

function getStatusBadge(status: string, statusLabel?: string | null) {
    if (pendingStatuses.has(status)) {
        return {
            label: statusLabel || 'Menunggu Peninjauan',
            className: 'bg-[#fff0c4] text-[#b65b04]',
        };
    }
    if (
        status === 'published' ||
        status === 'approved' ||
        status === 'in_progress' ||
        status === 'completed' ||
        status === 'cancelled'
    ) {
        return {
            label:
                status === 'completed'
                    ? 'Disetujui · Selesai'
                    : status === 'in_progress'
                      ? 'Disetujui · Berlangsung'
                      : statusLabel || 'Disetujui',
            className: 'bg-[#e0f6e3] text-[#15803d]',
        };
    }
    if (status === 'rejected') {
        return {
            label: statusLabel || 'Ditolak',
            className: 'bg-[#ffe4e6] text-[#be123c]',
        };
    }
    return {
        label: statusLabel || status,
        className: 'bg-slate-100 text-slate-700',
    };
}

export default function TaskReviewModal({ task, onClose, onReviewed }: Props) {
    const close = () => {
        if (onClose) {
            onClose();
        } else {
            router.visit('/admin/tasks');
        }
    };

    useEffect(() => {
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') close();
        };
        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.body.style.overflow = previousOverflow;
            document.removeEventListener('keydown', onKeyDown);
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [task.id]);

    const taskIsPending = pendingStatuses.has(task.status);
    const statusBadge = getStatusBadge(task.status, task.statusLabel);
    const verificationLabel =
        task.businessVerificationStatus === 'approved'
            ? 'UMKM Terverifikasi'
            : task.businessVerificationStatus === 'pending'
              ? 'Menunggu Verifikasi'
              : task.businessVerificationStatus === 'rejected'
                ? 'Verifikasi Ditolak'
                : 'UMKM Terdaftar';

    const unitWage = Number(task.wage ?? 0);
    const quota = Number(task.workerQuota ?? 0);
    const hasCompensation =
        Number.isFinite(unitWage) &&
        unitWage > 0 &&
        Number.isFinite(quota) &&
        quota > 0;
    const totalWorkerWage = hasCompensation ? unitWage * quota : 0;
    const adminFeeTotal = hasCompensation
        ? Math.round(totalWorkerWage * 0.05)
        : 0;
    const totalEscrow = totalWorkerWage + adminFeeTotal;

    const hasCoordinates = Boolean(
        task.latitude &&
        task.longitude &&
        task.latitude.trim() !== '' &&
        task.longitude.trim() !== '',
    );
    const mapsUrl = hasCoordinates
        ? `https://www.google.com/maps?q=${encodeURIComponent(`${task.latitude},${task.longitude}`)}`
        : null;

    return (
        <div
            role="presentation"
            className="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-[#14233e]/55 p-4 backdrop-blur-[5px]"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) close();
            }}
        >
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="task-review-title"
                className="my-auto max-h-[92vh] w-full max-w-[780px] overflow-y-auto rounded-[22px] bg-white text-[#18263e] shadow-2xl"
            >
                {/* HEADER MODAL */}
                <div className="border-b border-[#e1e8f0] px-6 pt-6 pb-5 sm:px-8">
                    <div className="flex items-start justify-between gap-4">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex rounded-full bg-slate-100 px-2.5 py-1 font-mono text-[11px] font-bold text-[#607087]">
                                    TUGAS #{task.id}
                                </span>
                                <span
                                    className={`inline-flex rounded-full px-3 py-1 text-[11px] font-extrabold ${statusBadge.className}`}
                                >
                                    {statusBadge.label}
                                </span>
                                {task.category && (
                                    <span className="inline-flex rounded-full bg-[#e9effb] px-3 py-1 text-[11px] font-bold text-[#21477F]">
                                        Kategori: {task.category}
                                    </span>
                                )}
                            </div>
                            <h2
                                id="task-review-title"
                                className="mt-3 text-[22px] leading-tight font-semibold tracking-tight break-words sm:text-[26px]"
                            >
                                {task.title}
                            </h2>
                            <p className="mt-1.5 text-[12px] leading-relaxed text-[#788ba5]">
                                Rincian lengkap pengajuan micro-task dari UMKM
                                sebelum dipublikasikan ke pencari kerja.
                            </p>
                        </div>
                        <button
                            type="button"
                            aria-label="Tutup detail tugas"
                            onClick={close}
                            className="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-[#dce5ee] text-[#7488a1] hover:bg-slate-50"
                        >
                            <X size={21} />
                        </button>
                    </div>
                </div>

                <div className="space-y-5 px-6 py-6 sm:px-8">
                    {/* 1. IDENTITAS PENYELENGGARA (UMKM) */}
                    <div className="flex gap-4 border-b border-[#e1e8f0] pb-5">
                        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#eff7fa] text-[#21477F]">
                            <BriefcaseBusiness size={22} />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-[10px] font-extrabold tracking-wide text-[#8b9db3] uppercase">
                                Identitas Penyelenggara (UMKM)
                            </p>
                            <div className="mt-1.5 flex flex-wrap items-center gap-2">
                                <p className="text-[14px] font-semibold text-[#18263e]">
                                    {task.businessName ||
                                        'Nama UMKM belum tersedia'}
                                </p>
                                <span
                                    className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold ${
                                        task.businessVerificationStatus ===
                                        'approved'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : 'bg-slate-100 text-slate-600'
                                    }`}
                                >
                                    <ShieldCheck size={12} />
                                    {verificationLabel}
                                </span>
                            </div>
                            <p className="mt-0.5 text-xs text-[#7e91aa]">
                                {task.employerName
                                    ? `Pengaju: ${task.employerName}`
                                    : ''}
                                {task.employerName && task.businessEmail
                                    ? ' · '
                                    : ''}
                                {task.businessEmail || ''}
                            </p>
                        </div>
                    </div>

                    {/* 2. RINCIAN PEKERJAAN (DESKRIPSI, PERSYARATAN, INSTRUKSI) */}
                    <div className="space-y-3 rounded-xl border border-[#e1e8f0] bg-[#fbfcfe] p-4">
                        <div className="flex items-center gap-2 text-[11px] font-extrabold tracking-wide text-[#21477F] uppercase">
                            <FileText size={15} />
                            <span>Rincian Pekerjaan</span>
                        </div>
                        <div>
                            <p className="text-[11px] font-bold text-[#7e91aa]">
                                Deskripsi &amp; Tanggung Jawab
                            </p>
                            <p className="mt-1 text-xs leading-relaxed break-words whitespace-pre-line text-[#18263e]">
                                {task.description?.trim() ||
                                    'Deskripsi tugas belum tersedia.'}
                            </p>
                        </div>
                        <div className="grid gap-3 border-t border-[#e8eef5] pt-3 sm:grid-cols-2">
                            <div>
                                <p className="text-[11px] font-bold text-[#7e91aa]">
                                    Persyaratan Pekerja
                                </p>
                                <p className="mt-1 text-xs leading-relaxed break-words whitespace-pre-line text-[#18263e]">
                                    {task.requirements?.trim() ||
                                        'Tidak ada persyaratan khusus'}
                                </p>
                            </div>
                            <div>
                                <p className="text-[11px] font-bold text-[#7e91aa]">
                                    Instruksi Tambahan
                                </p>
                                <p className="mt-1 text-xs leading-relaxed break-words whitespace-pre-line text-[#18263e]">
                                    {task.instructions?.trim() ||
                                        'Tidak ada instruksi tambahan'}
                                </p>
                            </div>
                        </div>
                    </div>

                    {/* 3. JADWAL & DURASI PELAKSANAAN */}
                    <div className="space-y-3 rounded-xl border border-[#e1e8f0] bg-[#f6f8fb] p-4">
                        <div className="flex items-center gap-2 text-[11px] font-extrabold tracking-wide text-[#21477F] uppercase">
                            <CalendarClock size={15} />
                            <span>Jadwal &amp; Durasi Pelaksanaan</span>
                        </div>
                        <div className="grid gap-3 text-[12px] sm:grid-cols-2 lg:grid-cols-4">
                            <div className="rounded-lg border border-[#e1e8f0] bg-white p-3">
                                <p className="text-[11px] text-[#7e91aa]">
                                    Waktu Mulai
                                </p>
                                <p className="mt-0.5 font-semibold text-[#18263e]">
                                    {formatTime(task.startsAt)}
                                </p>
                            </div>
                            <div className="rounded-lg border border-[#e1e8f0] bg-white p-3">
                                <p className="text-[11px] text-[#7e91aa]">
                                    Perkiraan Selesai
                                </p>
                                <p className="mt-0.5 font-semibold text-[#18263e]">
                                    {formatTime(task.endsAt)}
                                </p>
                            </div>
                            <div className="rounded-lg border border-[#e1e8f0] bg-white p-3">
                                <p className="text-[11px] text-[#7e91aa]">
                                    Durasi Kerja
                                </p>
                                <p className="mt-0.5 font-semibold text-[#21477F]">
                                    {formatDuration(task.startsAt, task.endsAt)}
                                </p>
                            </div>
                            <div className="rounded-lg border border-[#e1e8f0] bg-white p-3">
                                <p className="text-[11px] text-[#7e91aa]">
                                    Batas Lamaran
                                </p>
                                <p className="mt-0.5 font-semibold text-[#b65b04]">
                                    {formatTime(task.applicationDeadline)}
                                </p>
                            </div>
                        </div>
                    </div>

                    {/* 4. LOKASI & PENGATURAN PRESENSI GPS */}
                    <div className="space-y-3 rounded-xl border border-[#e1e8f0] bg-[#f6f8fb] p-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2 text-[11px] font-extrabold tracking-wide text-[#21477F] uppercase">
                                <MapPin size={15} />
                                <span>Lokasi &amp; Presensi GPS</span>
                            </div>
                            {mapsUrl && (
                                <a
                                    href={mapsUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center gap-1 rounded-lg border border-[#dce5ee] bg-white px-2.5 py-1 text-[11px] font-bold text-[#21477F] transition hover:bg-[#eff7fa]"
                                >
                                    <span>Buka di Google Maps</span>
                                    <ExternalLink size={12} />
                                </a>
                            )}
                        </div>

                        <div className="rounded-lg border border-[#e1e8f0] bg-white p-3 text-[12px]">
                            <p className="text-[11px] text-[#7e91aa]">
                                Alamat Lengkap Tempat Tugas
                            </p>
                            <p className="mt-0.5 font-semibold text-[#18263e]">
                                {task.location || 'Alamat belum tersedia'}
                            </p>
                        </div>

                        <div className="grid gap-3 text-[12px] sm:grid-cols-2">
                            <div className="flex items-start gap-2.5 rounded-lg border border-[#e1e8f0] bg-white p-3">
                                <Radar
                                    size={16}
                                    className="mt-0.5 shrink-0 text-[#21477F]"
                                />
                                <div>
                                    <p className="text-[11px] text-[#7e91aa]">
                                        Radius Presensi
                                    </p>
                                    <p className="mt-0.5 font-semibold text-[#18263e]">
                                        {task.attendanceRadiusMeters != null &&
                                        task.attendanceRadiusMeters > 0
                                            ? `${task.attendanceRadiusMeters} meter`
                                            : '100 meter (Default)'}
                                    </p>
                                </div>
                            </div>
                            <div className="flex items-start gap-2.5 rounded-lg border border-[#e1e8f0] bg-white p-3">
                                <Compass
                                    size={16}
                                    className="mt-0.5 shrink-0 text-[#21477F]"
                                />
                                <div>
                                    <p className="text-[11px] text-[#7e91aa]">
                                        Koordinat Pin Lokasi
                                    </p>
                                    <p className="mt-0.5 font-mono text-[11px] font-semibold text-[#18263e]">
                                        {hasCoordinates
                                            ? `${task.latitude}, ${task.longitude}`
                                            : 'Belum disetel'}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* 5. KUOTA & KOMPENSASI UPAH */}
                    <div className="space-y-3 rounded-xl border border-[#e1e8f0] bg-[#f6f8fb] p-4">
                        <div className="flex items-center gap-2 text-[11px] font-extrabold tracking-wide text-[#21477F] uppercase">
                            <Wallet size={15} />
                            <span>Kuota &amp; Rincian Kompensasi</span>
                        </div>
                        <div className="grid gap-3 text-[12px] sm:grid-cols-2 lg:grid-cols-4">
                            <div className="rounded-lg border border-[#e1e8f0] bg-white p-3">
                                <p className="text-[11px] text-[#7e91aa]">
                                    Upah Bersih / Pekerja
                                </p>
                                <p className="mt-0.5 text-sm font-bold text-[#18263e]">
                                    {formatWage(task.wage)}
                                </p>
                            </div>
                            <div className="rounded-lg border border-[#e1e8f0] bg-white p-3">
                                <p className="text-[11px] text-[#7e91aa]">
                                    Kuota Pekerja
                                </p>
                                <p className="mt-0.5 flex items-center gap-1.5 text-sm font-bold text-[#18263e]">
                                    <Users
                                        size={14}
                                        className="text-[#21477F]"
                                    />
                                    <span>
                                        {task.workerQuota != null
                                            ? `${task.workerQuota} orang`
                                            : 'Belum tersedia'}
                                    </span>
                                </p>
                            </div>
                            <div className="rounded-lg border border-[#e1e8f0] bg-white p-3">
                                <p className="text-[11px] text-[#7e91aa]">
                                    Biaya Admin (5%)
                                </p>
                                <p className="mt-0.5 font-semibold text-[#607087]">
                                    {hasCompensation
                                        ? formatWage(adminFeeTotal)
                                        : '—'}
                                </p>
                            </div>
                            <div className="rounded-lg border border-[#d5eff6] bg-[#eff7fa] p-3">
                                <p className="text-[11px] font-semibold text-[#21477F]">
                                    Total Komitmen UMKM
                                </p>
                                <p className="mt-0.5 text-sm font-extrabold text-[#173765]">
                                    {hasCompensation
                                        ? formatWage(totalEscrow)
                                        : '—'}
                                </p>
                            </div>
                        </div>
                    </div>

                    {/* 6. RIWAYAT PENGAJUAN */}
                    <div className="flex items-start gap-4 border-b border-[#e1e8f0] pb-5">
                        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#eff7fa] text-[#21477F]">
                            <History size={22} />
                        </span>
                        <div className="grid min-w-0 flex-1 gap-2 text-xs sm:grid-cols-2">
                            <div>
                                <p className="text-[10px] font-extrabold tracking-wide text-[#8b9db3] uppercase">
                                    Dibuat Pada
                                </p>
                                <p className="mt-1 font-semibold text-[#18263e]">
                                    {formatTime(task.createdAt)}
                                </p>
                            </div>
                            <div>
                                <p className="text-[10px] font-extrabold tracking-wide text-[#8b9db3] uppercase">
                                    Pembaruan Terakhir
                                </p>
                                <p className="mt-1 font-semibold text-[#18263e]">
                                    {formatTime(
                                        task.updatedAt || task.submittedAt,
                                    )}
                                </p>
                            </div>
                        </div>
                        <Clock3 className="shrink-0 text-[#b9c7d7]" size={19} />
                    </div>

                    {task.reviewNotes && (
                        <p className="rounded-xl bg-[#fff7e9] p-3 text-xs text-[#925c19]">
                            Catatan pemeriksaan: {task.reviewNotes}
                        </p>
                    )}

                    {taskIsPending && (
                        <div className="flex items-center gap-3 rounded-xl bg-[#f5f7fa] px-4 py-4 text-[11px] text-[#8495ad]">
                            <ShieldCheck
                                className="shrink-0 text-[#21477F]"
                                size={18}
                            />
                            Tombol di bawah hanya menandai bahwa detail telah
                            dibaca pada tampilan ini. Keputusan tugas disimpan
                            melalui Setujui atau Tolak pada tabel.
                        </div>
                    )}
                </div>

                <div className="flex flex-wrap items-center justify-end gap-3 border-t border-[#e1e8f0] bg-[#f7f9fc] px-6 py-5 sm:px-8">
                    <button
                        type="button"
                        onClick={close}
                        className="cursor-pointer rounded-xl px-5 py-3 text-sm font-semibold text-[#70829c] hover:bg-[#e8eef6]"
                    >
                        Tutup
                    </button>
                    {taskIsPending && (
                        <button
                            type="button"
                            onClick={() =>
                                onReviewed ? onReviewed(task) : close()
                            }
                            className="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-[#21477F] px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-[#173760]"
                        >
                            <BadgeCheck size={18} />
                            Tandai Sudah Ditinjau
                        </button>
                    )}
                </div>
            </section>
        </div>
    );
}
