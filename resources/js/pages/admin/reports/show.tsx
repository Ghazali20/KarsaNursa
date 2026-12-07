import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarDays,
    CheckCircle2,
    Clock3,
    FileText,
    Image as ImageIcon,
    UserRound,
    Users,
    Wallet,
} from 'lucide-react';

type UserSummary = {
    id: number;
    name: string;
    role?: string;
};

type ReportEvidence = {
    id: number;
    uploader_name_snapshot: string;
    original_name: string;
    mime_type: string;
    file_size: number;
    caption: string | null;
    created_at: string;
};

type ReportAction = {
    id: number;
    admin_name_snapshot: string;
    action: string;
    old_status: string | null;
    new_status: string | null;
    note: string | null;
    created_at: string;
    admin?: UserSummary | null;
};

type ReportDetail = {
    id: number;
    type: string;
    reporter_name_snapshot: string;
    reporter_role_snapshot: string;
    reported_user_name_snapshot: string | null;
    task_application_id: number | null;
    task_title_snapshot: string | null;
    worker_name_snapshot: string | null;
    employer_name_snapshot: string | null;
    payment_amount_snapshot: number | null;
    category: string;
    subject: string;
    description: string;
    status: string;
    admin_resolution_note: string | null;
    resolved_at: string | null;
    created_at: string;
    reporter?: UserSummary | null;
    reported_user?: UserSummary | null;
    assigned_admin?: UserSummary | null;
    evidences: ReportEvidence[];
    actions: ReportAction[];
};

type Props = {
    report: ReportDetail;
};

const statusLabels: Record<string, string> = {
    pending: 'Menunggu',
    in_progress: 'Sedang Diproses',
    resolved: 'Selesai',
    rejected: 'Ditolak',
};

const statusStyles: Record<string, string> = {
    pending: 'bg-amber-50 text-amber-700 border-amber-200',
    in_progress: 'bg-blue-50 text-blue-700 border-blue-200',
    resolved: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    rejected: 'bg-red-50 text-red-700 border-red-200',
};

const formatDate = (date: string | null) => {
    if (!date) return '-';

    return new Date(date).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatRole = (role: string) => {
    const roles: Record<string, string> = {
        admin: 'Admin',
        employer: 'Employer',
        worker: 'Worker',
    };

    return roles[role] ?? role;
};

const formatFileSize = (bytes: number) => {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const InfoItem = ({
    label,
    value,
}: {
    label: string;
    value: string | number | null | undefined;
}) => (
    <div>
        <p className="text-xs font-medium text-slate-400">{label}</p>
        <p className="mt-1 text-sm font-semibold text-slate-700">
            {value ?? '-'}
        </p>
    </div>
);

export default function Show({ report }: Props) {
    const statusLabel = statusLabels[report.status] ?? report.status;

    const form = useForm({
        status: report.status === 'pending' ? 'in_progress' : report.status,
        admin_resolution_note: '',
    });

    return (
        <>
            <Head title={`Detail Laporan #${report.id}`} />

            <main className="min-h-screen bg-[#21477F] px-4 py-8 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-6xl">
                    {/* HEADER */}
                    <div className="mb-6">
                        <Link
                            href="/admin/reports"
                            className="mb-5 inline-flex items-center gap-2 text-sm font-medium text-blue-100 transition hover:text-white"
                        >
                            <ArrowLeft size={17} />
                            Kembali ke Daftar Laporan
                        </Link>

                        <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div>
                                <p className="text-sm text-blue-200">
                                    Sengketa & Laporan / Detail
                                </p>
                                <h1 className="mt-1 text-2xl font-bold text-white sm:text-3xl">
                                    Laporan #{report.id}
                                </h1>
                                <p className="mt-2 text-sm text-blue-100">
                                    Ditambahkan pada{' '}
                                    {formatDate(report.created_at)}
                                </p>
                            </div>

                            <span
                                className={`inline-flex w-fit items-center rounded-full border px-4 py-2 text-sm font-semibold ${
                                    statusStyles[report.status] ??
                                    'border-slate-200 bg-slate-50 text-slate-600'
                                }`}
                            >
                                {statusLabel}
                            </span>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        {/* KOLOM UTAMA */}
                        <div className="space-y-6 lg:col-span-2">
                            {/* INFORMASI LAPORAN */}
                            <section className="rounded-2xl bg-white p-6 shadow-sm">
                                <div className="mb-5 flex items-center gap-3">
                                    <div className="rounded-xl bg-blue-50 p-3 text-blue-600">
                                        <FileText size={21} />
                                    </div>
                                    <div>
                                        <h2 className="font-bold text-slate-800">
                                            Informasi Laporan
                                        </h2>
                                        <p className="text-xs text-slate-400">
                                            Informasi utama yang disampaikan
                                            pelapor
                                        </p>
                                    </div>
                                </div>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <InfoItem
                                        label="Jenis Laporan"
                                        value={
                                            report.type === 'work_dispute'
                                                ? 'Sengketa Pekerjaan'
                                                : 'Laporan Pengguna'
                                        }
                                    />
                                    <InfoItem
                                        label="Kategori"
                                        value={report.category}
                                    />
                                    <InfoItem
                                        label="Subjek"
                                        value={report.subject}
                                    />
                                    <InfoItem
                                        label="ID Laporan"
                                        value={`#${report.id}`}
                                    />
                                </div>

                                <div className="mt-6 border-t border-slate-100 pt-5">
                                    <p className="mb-2 text-xs font-medium text-slate-400">
                                        Deskripsi Laporan
                                    </p>
                                    <div className="rounded-xl bg-slate-50 p-4 text-sm leading-7 whitespace-pre-wrap text-slate-700">
                                        {report.description}
                                    </div>
                                </div>
                            </section>

                            {/* INFORMASI PEKERJAAN */}
                            {report.type === 'work_dispute' && (
                                <section className="rounded-2xl bg-white p-6 shadow-sm">
                                    <div className="mb-5 flex items-center gap-3">
                                        <div className="rounded-xl bg-violet-50 p-3 text-violet-600">
                                            <Wallet size={21} />
                                        </div>
                                        <div>
                                            <h2 className="font-bold text-slate-800">
                                                Informasi Sengketa Pekerjaan
                                            </h2>
                                            <p className="text-xs text-slate-400">
                                                Data pekerjaan yang berkaitan
                                                dengan laporan
                                            </p>
                                        </div>
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <InfoItem
                                            label="ID Lamaran"
                                            value={
                                                report.task_application_id
                                                    ? `#${report.task_application_id}`
                                                    : '-'
                                            }
                                        />
                                        <InfoItem
                                            label="Nama Pekerjaan"
                                            value={report.task_title_snapshot}
                                        />
                                        <InfoItem
                                            label="Worker"
                                            value={report.worker_name_snapshot}
                                        />
                                        <InfoItem
                                            label="Employer"
                                            value={
                                                report.employer_name_snapshot
                                            }
                                        />
                                        <InfoItem
                                            label="Nominal Pembayaran"
                                            value={
                                                report.payment_amount_snapshot !==
                                                null
                                                    ? `Rp ${report.payment_amount_snapshot.toLocaleString('id-ID')}`
                                                    : '-'
                                            }
                                        />
                                    </div>
                                </section>
                            )}

                            {/* BUKTI LAPORAN */}
                            <section className="rounded-2xl bg-white p-6 shadow-sm">
                                <div className="mb-5 flex items-center gap-3">
                                    <div className="rounded-xl bg-amber-50 p-3 text-amber-600">
                                        <ImageIcon size={21} />
                                    </div>
                                    <div>
                                        <h2 className="font-bold text-slate-800">
                                            Bukti Pendukung
                                        </h2>
                                        <p className="text-xs text-slate-400">
                                            {report.evidences.length} berkas
                                            dilampirkan
                                        </p>
                                    </div>
                                </div>

                                {report.evidences.length > 0 ? (
                                    <div className="space-y-3">
                                        {report.evidences.map((evidence) => (
                                            <div
                                                key={evidence.id}
                                                className="flex flex-col gap-3 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <div className="flex min-w-0 items-center gap-3">
                                                    <div className="rounded-lg bg-slate-100 p-3 text-slate-500">
                                                        <FileText size={20} />
                                                    </div>
                                                    <div className="min-w-0">
                                                        <p className="truncate text-sm font-semibold text-slate-700">
                                                            {
                                                                evidence.original_name
                                                            }
                                                        </p>
                                                        <p className="mt-1 text-xs text-slate-400">
                                                            {formatFileSize(
                                                                evidence.file_size,
                                                            )}
                                                            {' · '}
                                                            {evidence.mime_type}
                                                        </p>
                                                        <p className="mt-1 text-xs text-slate-400">
                                                            Diunggah oleh{' '}
                                                            {
                                                                evidence.uploader_name_snapshot
                                                            }
                                                        </p>
                                                        {evidence.caption && (
                                                            <p className="mt-2 text-sm text-slate-500">
                                                                {
                                                                    evidence.caption
                                                                }
                                                            </p>
                                                        )}
                                                    </div>
                                                </div>
                                                <span className="text-xs text-slate-400">
                                                    {formatDate(
                                                        evidence.created_at,
                                                    )}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <div className="rounded-xl bg-slate-50 px-4 py-8 text-center">
                                        <ImageIcon
                                            className="mx-auto mb-2 text-slate-300"
                                            size={28}
                                        />
                                        <p className="text-sm text-slate-500">
                                            Belum ada bukti pendukung.
                                        </p>
                                    </div>
                                )}
                            </section>

                            {/* RIWAYAT PENANGANAN */}
                            <section className="rounded-2xl bg-white p-6 shadow-sm">
                                <div className="mb-5 flex items-center gap-3">
                                    <div className="rounded-xl bg-emerald-50 p-3 text-emerald-600">
                                        <Clock3 size={21} />
                                    </div>
                                    <div>
                                        <h2 className="font-bold text-slate-800">
                                            Riwayat Penanganan
                                        </h2>
                                        <p className="text-xs text-slate-400">
                                            Catatan tindakan Admin terhadap
                                            laporan
                                        </p>
                                    </div>
                                </div>

                                {report.actions.length > 0 ? (
                                    <div className="space-y-5">
                                        {report.actions.map((action) => (
                                            <div
                                                key={action.id}
                                                className="relative border-l-2 border-slate-200 pb-1 pl-5 last:border-transparent"
                                            >
                                                <div className="absolute top-0 -left-[7px] h-3 w-3 rounded-full border-2 border-white bg-blue-500" />
                                                <p className="text-sm font-semibold text-slate-700">
                                                    {action.action.replaceAll(
                                                        '_',
                                                        ' ',
                                                    )}
                                                </p>
                                                <p className="mt-1 text-xs text-slate-400">
                                                    {action.admin_name_snapshot}
                                                    {' · '}
                                                    {formatDate(
                                                        action.created_at,
                                                    )}
                                                </p>
                                                {(action.old_status ||
                                                    action.new_status) && (
                                                    <p className="mt-2 text-xs text-slate-500">
                                                        Status:{' '}
                                                        {action.old_status ??
                                                            '-'}
                                                        {' → '}
                                                        {action.new_status ??
                                                            '-'}
                                                    </p>
                                                )}
                                                {action.note && (
                                                    <p className="mt-2 rounded-lg bg-slate-50 p-3 text-sm leading-6 text-slate-600">
                                                        {action.note}
                                                    </p>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                                        Belum ada riwayat penanganan Admin.
                                    </p>
                                )}
                            </section>
                        </div>

                        {/* SIDEBAR */}
                        <aside className="space-y-6">
                            {/* PELAPOR */}
                            <section className="rounded-2xl bg-white p-6 shadow-sm">
                                <div className="mb-5 flex items-center gap-3">
                                    <div className="rounded-xl bg-blue-50 p-3 text-blue-600">
                                        <UserRound size={21} />
                                    </div>
                                    <h2 className="font-bold text-slate-800">
                                        Informasi Pelapor
                                    </h2>
                                </div>

                                <div className="space-y-4">
                                    <InfoItem
                                        label="Nama"
                                        value={report.reporter_name_snapshot}
                                    />
                                    <InfoItem
                                        label="Peran"
                                        value={formatRole(
                                            report.reporter_role_snapshot,
                                        )}
                                    />
                                    <InfoItem
                                        label="ID Pengguna"
                                        value={report.reporter?.id ?? '-'}
                                    />
                                </div>
                            </section>

                            {/* PENGGUNA TERLAPOR */}
                            <section className="rounded-2xl bg-white p-6 shadow-sm">
                                <div className="mb-5 flex items-center gap-3">
                                    <div className="rounded-xl bg-red-50 p-3 text-red-500">
                                        <Users size={21} />
                                    </div>
                                    <h2 className="font-bold text-slate-800">
                                        Pengguna Terlapor
                                    </h2>
                                </div>

                                {report.reported_user_name_snapshot ? (
                                    <div className="space-y-4">
                                        <InfoItem
                                            label="Nama"
                                            value={
                                                report.reported_user_name_snapshot
                                            }
                                        />
                                        <InfoItem
                                            label="ID Pengguna"
                                            value={
                                                report.reported_user?.id ?? '-'
                                            }
                                        />
                                        <InfoItem
                                            label="Peran"
                                            value={
                                                report.reported_user?.role
                                                    ? formatRole(
                                                          report.reported_user
                                                              .role,
                                                      )
                                                    : '-'
                                            }
                                        />
                                    </div>
                                ) : (
                                    <p className="text-sm text-slate-500">
                                        Tidak ada pengguna tertentu yang
                                        dilaporkan.
                                    </p>
                                )}
                            </section>

                            {/* STATUS PENANGANAN */}
                            <section className="rounded-2xl bg-white p-6 shadow-sm">
                                <div className="mb-5 flex items-center gap-3">
                                    <div className="rounded-xl bg-emerald-50 p-3 text-emerald-600">
                                        <CheckCircle2 size={21} />
                                    </div>
                                    <h2 className="font-bold text-slate-800">
                                        Penanganan Admin
                                    </h2>
                                </div>

                                <div className="space-y-4">
                                    <InfoItem
                                        label="Status Saat Ini"
                                        value={statusLabel}
                                    />
                                    <InfoItem
                                        label="Admin Penanggung Jawab"
                                        value={
                                            report.assigned_admin?.name ??
                                            'Belum ditugaskan'
                                        }
                                    />
                                    <InfoItem
                                        label="Waktu Selesai"
                                        value={formatDate(report.resolved_at)}
                                    />
                                </div>

                                {report.admin_resolution_note && (
                                    <div className="mt-5 border-t border-slate-100 pt-4">
                                        <p className="mb-2 text-xs font-medium text-slate-400">
                                            Catatan Penyelesaian
                                        </p>
                                        <p className="rounded-xl bg-slate-50 p-3 text-sm leading-6 whitespace-pre-wrap text-slate-600">
                                            {report.admin_resolution_note}
                                        </p>
                                    </div>
                                )}

                                {['resolved', 'rejected'].includes(
                                    report.status,
                                ) ? (
                                    <div className="mt-5 rounded-xl bg-slate-50 p-4">
                                        <p className="text-sm font-medium text-slate-600">
                                            Laporan ini sudah selesai ditangani
                                            dan tidak dapat diubah kembali.
                                        </p>
                                    </div>
                                ) : (
                                    <form
                                        onSubmit={(event) => {
                                            event.preventDefault();

                                            form.patch(
                                                `/admin/reports/${report.id}/status`,
                                                {
                                                    preserveScroll: true,
                                                },
                                            );
                                        }}
                                        className="mt-5 space-y-4 border-t border-slate-100 pt-5"
                                    >
                                        <div>
                                            <label className="mb-2 block text-xs font-semibold text-slate-600">
                                                Ubah Status Laporan
                                            </label>

                                            <select
                                                value={form.data.status}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'status',
                                                        event.target.value,
                                                    )
                                                }
                                                className="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                            >
                                                <option value="in_progress">
                                                    Sedang Diproses
                                                </option>
                                                <option value="resolved">
                                                    Selesai
                                                </option>
                                                <option value="rejected">
                                                    Ditolak
                                                </option>
                                            </select>

                                            {form.errors.status && (
                                                <p className="mt-1 text-xs text-red-500">
                                                    {form.errors.status}
                                                </p>
                                            )}
                                        </div>

                                        <div>
                                            <label className="mb-2 block text-xs font-semibold text-slate-600">
                                                Catatan Penanganan Admin
                                            </label>

                                            <textarea
                                                value={
                                                    form.data
                                                        .admin_resolution_note
                                                }
                                                onChange={(event) =>
                                                    form.setData(
                                                        'admin_resolution_note',
                                                        event.target.value,
                                                    )
                                                }
                                                rows={4}
                                                placeholder="Tuliskan hasil pemeriksaan atau alasan perubahan status..."
                                                className="w-full resize-y rounded-xl border border-slate-200 px-3 py-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                            />

                                            {form.errors
                                                .admin_resolution_note && (
                                                <p className="mt-1 text-xs text-red-500">
                                                    {
                                                        form.errors
                                                            .admin_resolution_note
                                                    }
                                                </p>
                                            )}
                                        </div>

                                        <button
                                            type="submit"
                                            disabled={form.processing}
                                            className="w-full rounded-xl bg-[#21477F] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#18365F] disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {form.processing
                                                ? 'Menyimpan...'
                                                : 'Simpan Penanganan'}
                                        </button>
                                    </form>
                                )}
                            </section>

                            <div className="flex items-center gap-2 px-1 text-xs text-blue-100">
                                <CalendarDays size={14} />
                                <span>
                                    Laporan dibuat{' '}
                                    {formatDate(report.created_at)}
                                </span>
                            </div>
                        </aside>
                    </div>
                </div>
            </main>
        </>
    );
}
