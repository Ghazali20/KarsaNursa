import { router } from '@inertiajs/react';
import { AlertTriangle, ArrowRight, ShieldCheck, X } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { toast } from 'sonner';
import LocationPinPicker from '@/components/location-pin-picker';

export type EditableTaskData = {
    id: number;
    title: string;
    category?: string | null;
    status: string;
    locationAddress?: string | null;
    latitude?: string | null;
    longitude?: string | null;
    attendanceRadiusMeters?: number | null;
    workerQuota?: number | null;
    wageAmount?: number | null;
    applicationDeadlineInput?: string | null;
    startsAtInput?: string | null;
    endsAtInput?: string | null;
    adminNote?: string | null;
    description?: string | null;
    requirements?: string | null;
    instructions?: string | null;
};

type EditTaskModalProps = {
    task: EditableTaskData | null;
    onClose: () => void;
};

const categories = ['Kuliner', 'Retail', 'Administrasi', 'Logistik', 'Lainnya'];

const inputClass =
    'mt-1.5 block h-10 w-full rounded-xl border border-[#DFE6ED] bg-white px-3.5 text-xs sm:text-sm text-[#17233A] outline-none transition placeholder:text-[#93A2B5] focus:border-[#173765] focus:ring-2 focus:ring-[#173765]/10';

const labelClass = 'block text-xs font-semibold text-[#17233A]';

function FieldError({ message }: { message?: string }) {
    if (!message) return null;
    return <p className="mt-1 text-[11px] text-red-600">{message}</p>;
}

export default function EditTaskModal({ task, onClose }: EditTaskModalProps) {
    const [form, setForm] = useState({
        title: '',
        category: 'Retail',
        description: '',
        requirements: '',
        instructions: '',
        location_address: '',
        latitude: '-6.2088',
        longitude: '106.8456',
        attendance_radius_meters: '100',
        application_deadline: '',
        starts_at: '',
        ends_at: '',
        worker_quota: '1',
        wage_amount: '',
    });
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [submittingAction, setSubmittingAction] = useState<
        'draft' | 'submit' | null
    >(null);

    useEffect(() => {
        if (!task) return;
        setForm({
            title: task.title ?? '',
            category: task.category || 'Retail',
            description: task.description ?? '',
            requirements: task.requirements ?? '',
            instructions: task.instructions ?? '',
            location_address: task.locationAddress ?? '',
            latitude: task.latitude ?? '-6.2088',
            longitude: task.longitude ?? '106.8456',
            attendance_radius_meters: String(
                task.attendanceRadiusMeters ?? 100,
            ),
            application_deadline: task.applicationDeadlineInput ?? '',
            starts_at: task.startsAtInput ?? '',
            ends_at: task.endsAtInput ?? '',
            worker_quota: String(task.workerQuota ?? 1),
            wage_amount: task.wageAmount != null ? String(task.wageAmount) : '',
        });
        setErrors({});
        setSubmittingAction(null);
    }, [task]);

    if (!task) return null;

    const updateField = (key: keyof typeof form, value: string) => {
        setForm((prev) => ({ ...prev, [key]: value }));
        if (errors[key]) {
            setErrors((prev) => {
                const copy = { ...prev };
                delete copy[key];
                return copy;
            });
        }
    };

    const submitEdit = (action: 'draft' | 'submit') => {
        if (submittingAction !== null) return;
        setSubmittingAction(action);
        setErrors({});

        router.patch(
            `/employer/tasks/${task.id}`,
            {
                ...form,
                action,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(
                        action === 'submit'
                            ? 'Tugas berhasil diperbarui dan diajukan ulang ke Admin.'
                            : 'Perubahan tugas berhasil disimpan sebagai draft.',
                    );
                    onClose();
                },
                onError: (errs) => {
                    setErrors(errs as Record<string, string>);
                    toast.error(
                        Object.values(errs)[0] ??
                            'Periksa kembali isian formulir tugas.',
                    );
                },
                onFinish: () => {
                    setSubmittingAction(null);
                },
            },
        );
    };

    const handleFormSubmit = (e: FormEvent) => {
        e.preventDefault();
        submitEdit('submit');
    };

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/40 p-4 backdrop-blur-sm sm:p-6"
            onMouseDown={(e) => {
                if (e.target === e.currentTarget && submittingAction === null) {
                    onClose();
                }
            }}
        >
            <div className="my-auto max-h-[92vh] w-full max-w-[680px] overflow-y-auto rounded-2xl border border-[#DFE6ED] bg-white shadow-2xl">
                {/* HEADER */}
                <div className="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-[#DFE6ED] bg-white px-6 py-4">
                    <div>
                        <span className="inline-flex rounded-full bg-[#E8EFFB] px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-[#173765] uppercase">
                            Edit Micro-Task
                        </span>
                        <h2 className="mt-1.5 text-lg font-bold text-[#17233A]">
                            Perbarui &amp; Ajukan Tugas
                        </h2>
                        <p className="mt-0.5 text-xs text-[#607087]">
                            Sesuaikan detail tugas sebelum menyimpan draft atau
                            mengajukan ulang ke Admin.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        disabled={submittingAction !== null}
                        className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup modal edit tugas"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <form onSubmit={handleFormSubmit} className="space-y-4 p-6">
                    {/* BANNER CATATAN PENOLAKAN ADMIN */}
                    {task.status === 'rejected' && task.adminNote && (
                        <div className="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800">
                            <AlertTriangle className="mt-0.5 size-4 shrink-0 text-rose-600" />
                            <div>
                                <p className="font-bold">
                                    Catatan Penolakan Admin:
                                </p>
                                <p className="mt-0.5 leading-relaxed">
                                    {task.adminNote} — silakan perbaiki
                                    deskripsi/detail tugas sebelum mengajukan
                                    ulang.
                                </p>
                            </div>
                        </div>
                    )}

                    {/* JUDUL & KATEGORI */}
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div className="sm:col-span-2">
                            <label htmlFor="edit-title" className={labelClass}>
                                Judul tugas *
                            </label>
                            <input
                                id="edit-title"
                                value={form.title}
                                onChange={(e) =>
                                    updateField('title', e.target.value)
                                }
                                className={inputClass}
                                placeholder="Contoh: Packing 100 Paket Hampers"
                            />
                            <FieldError message={errors.title} />
                        </div>

                        <div>
                            <label
                                htmlFor="edit-category"
                                className={labelClass}
                            >
                                Kategori *
                            </label>
                            <select
                                id="edit-category"
                                value={form.category}
                                onChange={(e) =>
                                    updateField('category', e.target.value)
                                }
                                className={inputClass}
                            >
                                {categories.map((cat) => (
                                    <option key={cat} value={cat}>
                                        {cat}
                                    </option>
                                ))}
                            </select>
                            <FieldError message={errors.category} />
                        </div>
                    </div>

                    {/* DESKRIPSI, PERSYARATAN, INSTRUKSI */}
                    <div>
                        <label
                            htmlFor="edit-description"
                            className={labelClass}
                        >
                            Deskripsi &amp; tanggung jawab *
                        </label>
                        <textarea
                            id="edit-description"
                            rows={3}
                            value={form.description}
                            onChange={(e) =>
                                updateField('description', e.target.value)
                            }
                            className={`${inputClass} h-auto resize-y py-2.5 leading-relaxed`}
                            placeholder="Jelaskan aktivitas, kebutuhan, dan hasil yang diharapkan..."
                        />
                        <FieldError message={errors.description} />
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="edit-requirements"
                                className={labelClass}
                            >
                                Persyaratan pekerja
                            </label>
                            <textarea
                                id="edit-requirements"
                                rows={2}
                                value={form.requirements}
                                onChange={(e) =>
                                    updateField('requirements', e.target.value)
                                }
                                className={`${inputClass} h-auto resize-y py-2`}
                                placeholder="Opsional: syarat usia, alat kerja, dll."
                            />
                            <FieldError message={errors.requirements} />
                        </div>

                        <div>
                            <label
                                htmlFor="edit-instructions"
                                className={labelClass}
                            >
                                Instruksi tambahan
                            </label>
                            <textarea
                                id="edit-instructions"
                                rows={2}
                                value={form.instructions}
                                onChange={(e) =>
                                    updateField('instructions', e.target.value)
                                }
                                className={`${inputClass} h-auto resize-y py-2`}
                                placeholder="Opsional: arahan kedatangan atau briefing."
                            />
                            <FieldError message={errors.instructions} />
                        </div>
                    </div>

                    {/* ALAMAT & PETA */}
                    <div>
                        <label htmlFor="edit-address" className={labelClass}>
                            Alamat pekerjaan *
                        </label>
                        <input
                            id="edit-address"
                            value={form.location_address}
                            onChange={(e) =>
                                updateField('location_address', e.target.value)
                            }
                            className={inputClass}
                            placeholder="Alamat lengkap lokasi kerja"
                        />
                        <FieldError message={errors.location_address} />
                    </div>

                    <LocationPinPicker
                        latitude={form.latitude}
                        longitude={form.longitude}
                        addressQuery={form.location_address}
                        onAddressResolved={(resolved) => {
                            if (!form.location_address.trim()) {
                                updateField('location_address', resolved);
                            }
                        }}
                        onChange={(lat, lng) => {
                            updateField('latitude', lat);
                            updateField('longitude', lng);
                        }}
                    />

                    {/* JADWAL & RADIUS */}
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="edit-deadline"
                                className={labelClass}
                            >
                                Batas akhir lamaran *
                            </label>
                            <input
                                id="edit-deadline"
                                type="datetime-local"
                                value={form.application_deadline}
                                onChange={(e) =>
                                    updateField(
                                        'application_deadline',
                                        e.target.value,
                                    )
                                }
                                className={inputClass}
                            />
                            <FieldError message={errors.application_deadline} />
                        </div>

                        <div>
                            <label htmlFor="edit-radius" className={labelClass}>
                                Radius presensi (meter)
                            </label>
                            <input
                                id="edit-radius"
                                type="number"
                                min="25"
                                max="5000"
                                value={form.attendance_radius_meters}
                                onChange={(e) =>
                                    updateField(
                                        'attendance_radius_meters',
                                        e.target.value,
                                    )
                                }
                                className={inputClass}
                            />
                            <FieldError
                                message={errors.attendance_radius_meters}
                            />
                        </div>

                        <div>
                            <label htmlFor="edit-starts" className={labelClass}>
                                Waktu mulai pekerjaan *
                            </label>
                            <input
                                id="edit-starts"
                                type="datetime-local"
                                value={form.starts_at}
                                onChange={(e) =>
                                    updateField('starts_at', e.target.value)
                                }
                                className={inputClass}
                            />
                            <FieldError message={errors.starts_at} />
                        </div>

                        <div>
                            <label htmlFor="edit-ends" className={labelClass}>
                                Waktu selesai pekerjaan *
                            </label>
                            <input
                                id="edit-ends"
                                type="datetime-local"
                                value={form.ends_at}
                                onChange={(e) =>
                                    updateField('ends_at', e.target.value)
                                }
                                className={inputClass}
                            />
                            <FieldError message={errors.ends_at} />
                        </div>
                    </div>

                    {/* KUOTA & UPAH */}
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label htmlFor="edit-quota" className={labelClass}>
                                Jumlah pekerja (kuota) *
                            </label>
                            <input
                                id="edit-quota"
                                type="number"
                                min="1"
                                max="100"
                                value={form.worker_quota}
                                onChange={(e) =>
                                    updateField('worker_quota', e.target.value)
                                }
                                className={inputClass}
                            />
                            <FieldError message={errors.worker_quota} />
                        </div>

                        <div>
                            <label htmlFor="edit-wage" className={labelClass}>
                                Upah bersih / pekerja *
                            </label>
                            <input
                                id="edit-wage"
                                type="text"
                                inputMode="numeric"
                                value={
                                    form.wage_amount
                                        ? `Rp ${Number(form.wage_amount).toLocaleString('id-ID')}`
                                        : ''
                                }
                                onChange={(e) =>
                                    updateField(
                                        'wage_amount',
                                        e.target.value.replace(/\D/g, ''),
                                    )
                                }
                                className={inputClass}
                                placeholder="Rp 75.000"
                            />
                            <FieldError message={errors.wage_amount} />
                        </div>
                    </div>

                    <div className="flex items-center gap-2 rounded-xl bg-[#F0F8FB] px-3.5 py-2.5 text-[11px] text-[#173765]">
                        <ShieldCheck className="size-4 shrink-0" />
                        <span>
                            Tugas yang diajukan ulang akan ditinjau Admin
                            terlebih dahulu sebelum tampil ke pencari kerja.
                        </span>
                    </div>

                    {/* FOOTER */}
                    <div className="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#DFE6ED] pt-4">
                        <button
                            type="button"
                            onClick={onClose}
                            disabled={submittingAction !== null}
                            className="cursor-pointer rounded-xl px-4 py-2.5 text-xs font-semibold text-[#607087] hover:bg-[#F7F9FB]"
                        >
                            Batal
                        </button>

                        <button
                            type="button"
                            disabled={submittingAction !== null}
                            onClick={() => submitEdit('draft')}
                            className="cursor-pointer rounded-xl border border-[#DFE6ED] bg-white px-4 py-2.5 text-xs font-bold text-[#17233A] transition hover:bg-[#F7F9FB] disabled:opacity-50"
                        >
                            {submittingAction === 'draft'
                                ? 'Menyimpan...'
                                : 'Simpan Draft'}
                        </button>

                        <button
                            type="submit"
                            disabled={submittingAction !== null}
                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#173765] px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#21477F] disabled:opacity-50"
                        >
                            <span>
                                {submittingAction === 'submit'
                                    ? 'Mengajukan...'
                                    : 'Simpan & Ajukan Ulang ke Admin'}
                            </span>
                            <ArrowRight className="size-3.5" />
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
