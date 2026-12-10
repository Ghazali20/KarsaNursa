import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Briefcase,
    BriefcaseBusiness,
    ChevronRight,
    Clock,
    Clock3,
    Heart,
    MapPin,
    Search,
    ShieldCheck,
    Star,
    Wallet,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';

type ApplicationStatus = 'pending' | 'accepted' | 'rejected' | null;

type RecommendedTask = {
    id: number;
    title: string;
    category: string | null;
    businessName: string;
    locationAddress: string | null;
    wageAmount: number | null;
    workerQuota: number | null;
    acceptedCount?: number;
    remainingQuota?: number;
    isFull?: boolean;
    startsAt?: string | null;
    endsAt?: string | null;
    applicationStatus?: ApplicationStatus;
};

type ActiveTaskItem = {
    id: number;
    title: string;
    businessName: string;
    locationAddress: string;
    startedAgo: string;
    checkInTime: string;
    distanceText: string;
};

type WorkHistoryItem = {
    id: number;
    title: string;
    businessName: string;
    date: string;
    duration: string;
    wageAmount: number;
    rating: number;
};

type WorkerDashboardProps = {
    recommendedTasks?: RecommendedTask[];
    pendingApplications?: number;
    activeAssignments?: number;
    pendingWages?: number;
    monthlyWages?: number;
    monthlyHours?: number;
    ratingScore?: number;
    ratingCount?: number;
    activeTask?: ActiveTaskItem | null;
    recentHistory?: WorkHistoryItem[];
};

type Category =
    | 'Semua'
    | 'Katering'
    | 'Kuliner'
    | 'Retail'
    | 'Administrasi'
    | 'Logistik'
    | 'Lainnya';

const CATEGORIES: Category[] = [
    'Semua',
    'Katering',
    'Kuliner',
    'Retail',
    'Administrasi',
    'Logistik',
    'Lainnya',
];

const FAVORITES_KEY = 'karsanursa:worker:favorites';

function categoryMatches(value: string | null, selected: Category): boolean {
    if (selected === 'Semua') return true;
    const text = (value ?? '').trim().toLowerCase();

    const aliases: Record<Exclude<Category, 'Semua' | 'Lainnya'>, string[]> = {
        Katering: ['katering', 'catering'],
        Kuliner: ['kuliner', 'makanan', 'minuman', 'dapur'],
        Retail: ['retail', 'toko', 'kelontong', 'kasir'],
        Administrasi: ['administrasi', 'admin', 'data'],
        Logistik: ['logistik', 'kurir', 'pengiriman', 'antar', 'packing'],
    };

    if (selected === 'Lainnya') {
        const matchesMainCategory = Object.values(aliases).some((keywords) =>
            keywords.some((keyword) => text.includes(keyword)),
        );
        return text === '' || text.includes('lainnya') || !matchesMainCategory;
    }

    return aliases[selected].some((name) => text.includes(name));
}

function readFavoriteIds(): number[] {
    try {
        const stored = JSON.parse(
            localStorage.getItem(FAVORITES_KEY) ?? '[]',
        ) as unknown;
        if (Array.isArray(stored)) {
            return stored.filter((id): id is number => typeof id === 'number');
        }
    } catch {
        // Abaikan jika browser membatasi akses localStorage
    }
    return [];
}

function formatFirstName(name: string): string {
    return name.trim().split(/\s+/)[0] ?? name;
}

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

function getBusinessInitials(name: string): string {
    const initials = name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0] ?? '')
        .join('')
        .toUpperCase();

    return initials || 'U';
}

function parseTaskDate(value: string | null | undefined): Date | null {
    if (!value) return null;

    const local = value.match(
        /^(\d{2})\/(\d{2})\/(\d{4})(?:\s+(\d{2}):(\d{2}))?$/,
    );
    const date = local
        ? new Date(
              Number(local[3]),
              Number(local[2]) - 1,
              Number(local[1]),
              Number(local[4] ?? 0),
              Number(local[5] ?? 0),
          )
        : new Date(value);

    return Number.isNaN(date.getTime()) ? null : date;
}

function shortSchedule(value: string | null | undefined): string {
    const date = parseTaskDate(value);
    if (!date) return 'Jadwal belum tersedia';

    const current = new Date();
    const today = new Date(
        current.getFullYear(),
        current.getMonth(),
        current.getDate(),
    );
    const taskDay = new Date(
        date.getFullYear(),
        date.getMonth(),
        date.getDate(),
    );
    const dayDifference = Math.round(
        (taskDay.getTime() - today.getTime()) / 86400000,
    );
    const time = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(date);

    if (dayDifference === 0) return `Hari ini · ${time}`;
    if (dayDifference === 1) return `Besok · ${time}`;

    return `${new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
    }).format(date)} · ${time}`;
}

function durationLabel(task: RecommendedTask): string {
    const start = parseTaskDate(task.startsAt);
    const end = parseTaskDate(task.endsAt);
    if (!start || !end || end.getTime() <= start.getTime()) {
        return 'Durasi belum ada';
    }

    const hours = (end.getTime() - start.getTime()) / 3600000;
    return `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(hours)} jam`;
}

function getGreeting(): string {
    const hour = new Date().getHours();
    if (hour < 11) return 'Selamat pagi';
    if (hour < 15) return 'Selamat siang';
    if (hour < 18) return 'Selamat sore';
    return 'Selamat malam';
}

function getCategoryHeaderColor(category: string | null): string {
    const text = (category ?? '').toLowerCase();
    if (text.includes('katering') || text.includes('catering'))
        return 'bg-[#fff6d5]';
    if (text.includes('kuliner') || text.includes('makanan'))
        return 'bg-[#ffe8d9]';
    if (text.includes('retail') || text.includes('toko')) return 'bg-[#eeedff]';
    if (text.includes('administrasi') || text.includes('admin'))
        return 'bg-[#e3efff]';
    if (
        text.includes('logistik') ||
        text.includes('kurir') ||
        text.includes('packing')
    )
        return 'bg-[#e5f4ed]';
    return 'bg-[#eff3fc]';
}

function getTaskAction(task: RecommendedTask): {
    label: string;
    href: string;
    className: string;
} {
    if (task.applicationStatus === 'accepted') {
        return {
            label: 'Lihat Tugas',
            href: '/worker/applications',
            className: 'bg-[#1E4479] text-white hover:bg-[#163561]',
        };
    }

    if (task.applicationStatus === 'pending') {
        return {
            label: 'Menunggu Seleksi',
            href: '/worker/applications',
            className:
                'border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100',
        };
    }

    if (task.applicationStatus === 'rejected') {
        return {
            label: 'Lihat Detail',
            href: `/worker/tasks/${task.id}`,
            className:
                'border border-slate-200 bg-slate-100 text-slate-700 hover:bg-slate-200',
        };
    }

    return {
        label: 'Lamar Tugas',
        href: `/worker/tasks/${task.id}`,
        className: 'bg-[#21477F] text-white hover:bg-[#163561]',
    };
}

export default function WorkerDashboard({
    recommendedTasks = [],
    activeAssignments = 0,
    monthlyWages = 0,
    monthlyHours = 0,
    ratingScore = 0,
    ratingCount = 0,
    activeTask = null,
    recentHistory = [],
}: WorkerDashboardProps) {
    const { auth } = usePage().props as {
        auth: { user: { name: string } };
    };
    const user = auth.user;

    const [searchQuery, setSearchQuery] = useState('');
    const [selectedCategory, setSelectedCategory] = useState<Category>('Semua');
    const [savedTaskIds, setSavedTaskIds] = useState<number[]>(readFavoriteIds);
    const [pinnedFavoriteIds, setPinnedFavoriteIds] =
        useState<number[]>(readFavoriteIds);

    useEffect(() => {
        const syncFavorites = () => {
            const ids = readFavoriteIds();
            setSavedTaskIds(ids);
            setPinnedFavoriteIds(ids);
        };

        syncFavorites();
        window.addEventListener('storage', syncFavorites);
        return () => window.removeEventListener('storage', syncFavorites);
    }, []);

    const toggleSaveTask = (id: number) => {
        setSavedTaskIds((prev) => {
            const next = prev.includes(id)
                ? prev.filter((item) => item !== id)
                : [...prev, id];
            try {
                localStorage.setItem(FAVORITES_KEY, JSON.stringify(next));
            } catch {
                // Abaikan jika storage tidak tersedia
            }
            if (!next.includes(id)) {
                setPinnedFavoriteIds((pinned) =>
                    pinned.filter((item) => item !== id),
                );
            }
            return next;
        });
    };

    const availableTasks = useMemo(() => {
        return recommendedTasks.filter((task) => {
            const quota = Number(task.workerQuota ?? 0);
            const accepted = Number(task.acceptedCount ?? 0);
            const remaining = Number(task.remainingQuota ?? quota - accepted);
            return task.isFull !== true && quota > 0 && remaining > 0;
        });
    }, [recommendedTasks]);

    const filteredTasks = useMemo(() => {
        const matched = availableTasks.filter((task) => {
            const matchesCategory = categoryMatches(
                task.category,
                selectedCategory,
            );

            const q = searchQuery.trim().toLowerCase();
            const matchesSearch =
                q === '' ||
                task.title.toLowerCase().includes(q) ||
                task.businessName.toLowerCase().includes(q) ||
                (task.category ?? '').toLowerCase().includes(q);

            return matchesCategory && matchesSearch;
        });

        return [...matched].sort((a, b) => {
            const aPinned = pinnedFavoriteIds.includes(a.id) ? 1 : 0;
            const bPinned = pinnedFavoriteIds.includes(b.id) ? 1 : 0;
            return bPinned - aPinned;
        });
    }, [availableTasks, selectedCategory, searchQuery, pinnedFavoriteIds]);

    const displayedTasks = useMemo(
        () => filteredTasks.slice(0, 8),
        [filteredTasks],
    );

    return (
        <>
            <Head title="Dashboard Pekerja" />

            <main className="mx-auto w-full max-w-[1440px] space-y-6 px-4 py-6 sm:px-6 lg:px-8">
                {/* 1. GREETING HEADER & AVAILABILITY TOGGLE */}
                <section className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <div className="mb-3 inline-flex items-center gap-1.5 rounded-full bg-[#DDF3F6] px-3.5 py-1 text-xs font-semibold text-[#175B75]">
                            <ShieldCheck className="size-3.5" />
                            <span>Pekerja Terverifikasi</span>
                        </div>

                        <h1 className="text-2xl font-medium tracking-tight text-[#13294D] sm:text-[28px]">
                            {getGreeting()}, {formatFirstName(user.name)}!
                        </h1>

                        <p className="mt-1.5 text-[13px] text-[#6E829F]">
                            Ada{' '}
                            <span className="font-bold text-slate-900">
                                {availableTasks.length} tugas baru
                            </span>{' '}
                            di sekitar Anda hari ini.
                        </p>
                    </div>
                </section>

                {/* 2. TIGA KARTU STATISTIK UTAMA */}
                <section className="grid gap-3.5 md:grid-cols-3">
                    {/* KARTU 1: JAM KERJA */}
                    <div className="flex min-h-[116px] items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-[#EAF1FA] text-[#1E4479]">
                            <Clock className="size-6" />
                        </div>
                        <div>
                            <p className="text-xs font-medium text-slate-500">
                                Jam kerja bulan ini
                            </p>
                            <p className="mt-1 text-[22px] font-bold tracking-tight text-slate-900">
                                {monthlyHours.toLocaleString('id-ID')} Jam
                            </p>
                            <p className="mt-1 text-[11px] text-slate-400">
                                {activeAssignments > 0
                                    ? `${activeAssignments} tugas sedang berjalan`
                                    : 'Akumulasi jam kerja terverifikasi'}
                            </p>
                        </div>
                    </div>

                    {/* KARTU 2: TOTAL PENDAPATAN (HIGHLIGHT NAVY) */}
                    <div className="flex min-h-[116px] items-center gap-4 rounded-2xl bg-[#102A52] p-5 text-white shadow-sm">
                        <div className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-teal-300">
                            <Wallet className="size-6" />
                        </div>
                        <div>
                            <p className="text-xs font-medium text-slate-300">
                                Total pendapatan
                            </p>
                            <p className="mt-1 text-[22px] font-bold tracking-tight text-white">
                                {formatRupiah(monthlyWages)}
                            </p>
                            <p className="mt-1 text-[11px] text-slate-300/80">
                                100% milik Anda
                            </p>
                        </div>
                    </div>

                    {/* KARTU 3: RATING PERFORMA */}
                    <div className="flex min-h-[116px] items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-[#EAF1FA] text-[#1E4479]">
                            <Star className="size-6" />
                        </div>
                        <div>
                            <p className="text-xs font-medium text-slate-500">
                                Rating performa
                            </p>
                            <p className="mt-1 text-[22px] font-bold tracking-tight text-slate-900">
                                {ratingScore.toLocaleString('id-ID', {
                                    minimumFractionDigits: 1,
                                    maximumFractionDigits: 1,
                                })}{' '}
                                / 5
                            </p>
                            <p className="mt-1 text-[11px] text-slate-400">
                                {ratingCount > 0
                                    ? `dari ${ratingCount} ulasan UMKM`
                                    : 'Performa mitra lokal KarsaNusa'}
                            </p>
                        </div>
                    </div>
                </section>

                {/* 3. BANNER TUGAS AKTIF (MUNCUL JIKA ADA TUGAS AKTIF) */}
                {activeTask && (
                    <section className="overflow-hidden rounded-2xl border border-[#BBD4F5] bg-[#F5FAFD] shadow-sm">
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[#DCE8F8] px-6 py-3">
                            <div className="flex items-center gap-3">
                                <span className="rounded-full bg-[#DCE9FA] px-3 py-0.5 text-xs font-bold text-[#1E4479]">
                                    Sedang Berlangsung
                                </span>
                                <span className="text-xs text-slate-500">
                                    {activeTask.startedAgo}
                                </span>
                            </div>

                            <Link
                                href={`/worker/tasks/${activeTask.id}`}
                                className="inline-flex items-center gap-1 text-xs font-bold text-[#1E4479] hover:underline"
                            >
                                <span>Detail tugas</span>
                                <ChevronRight className="size-3.5" />
                            </Link>
                        </div>

                        <div className="flex flex-col justify-between gap-4 bg-white px-5 py-5 md:flex-row md:items-center">
                            <div className="flex items-start gap-4">
                                <div className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-[#DCE9FA] text-[#1E4479]">
                                    <Briefcase className="size-6" />
                                </div>
                                <div>
                                    <p className="text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                        TUGAS AKTIF
                                    </p>
                                    <h2 className="mt-0.5 text-base font-bold text-[#21477F]">
                                        {activeTask.title}
                                    </h2>
                                    <p className="mt-1 text-xs text-slate-500">
                                        <span className="font-semibold text-slate-700">
                                            {activeTask.businessName}
                                        </span>{' '}
                                        - {activeTask.locationAddress}
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-center justify-between gap-5 border-t border-[#DCE8F8] pt-4 md:justify-end md:border-t-0 md:pt-0">
                                <div>
                                    <div className="mb-1.5 h-1.5 w-20 overflow-hidden rounded-full bg-slate-200">
                                        <div className="h-full w-2/3 rounded-full bg-[#1E4479]" />
                                    </div>
                                    <p className="text-[11px] text-slate-400">
                                        Check-in
                                    </p>
                                    <p className="text-sm font-extrabold text-slate-900">
                                        {activeTask.checkInTime}
                                    </p>
                                </div>

                                <Link
                                    href={`/worker/tasks/${activeTask.id}`}
                                    className="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-bold text-slate-800 shadow-2xs transition hover:bg-slate-50"
                                >
                                    Check-out
                                </Link>
                            </div>
                        </div>

                        <div className="flex items-center gap-2 border-t border-[#DCE8F8] bg-[#F5FAFD] px-5 py-2.5 text-xs">
                            <span className="inline-flex items-center gap-1.5 font-semibold text-[#1E4479]">
                                <MapPin className="size-3.5" />
                                Lokasi terverifikasi
                            </span>
                            <span className="text-slate-400">
                                {activeTask.distanceText}
                            </span>
                        </div>
                    </section>
                )}

                {/* 4. TUGAS DI SEKITAR ANDA */}
                <section className="space-y-4 pt-1">
                    <div className="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 className="text-lg font-medium text-[#13294D]">
                                Tugas di sekitar Anda
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Temukan pekerjaan harian yang sesuai dengan
                                waktu dan keahlianmu.
                            </p>
                        </div>

                        <Link
                            href="/worker/tasks"
                            className="inline-flex items-center gap-1.5 text-sm font-bold text-[#1E4479] hover:underline"
                        >
                            <span>Lihat semua tugas</span>
                            <ArrowRight className="size-4" />
                        </Link>
                    </div>

                    {/* SEARCH & FILTER PILLS */}
                    <div className="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                            <input
                                type="text"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Cari tugas atau nama UMKM..."
                                className="h-10 w-full rounded-xl border border-slate-200 bg-white pr-4 pl-10 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#1E4479] focus:ring-2 focus:ring-[#1E4479]/15 focus:outline-none"
                            />
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {CATEGORIES.map((category) => {
                                const active = selectedCategory === category;
                                return (
                                    <button
                                        key={category}
                                        type="button"
                                        onClick={() =>
                                            setSelectedCategory(category)
                                        }
                                        className={`rounded-xl px-3 py-2 text-[11px] font-semibold transition ${
                                            active
                                                ? 'bg-[#0D254C] text-white shadow-2xs'
                                                : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                        }`}
                                    >
                                        {category}
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    {/* GRID KARTU LOWONGAN (4 KOLOM SAMA SEPERTI CARI TUGAS & LAMAR) */}
                    {displayedTasks.length === 0 ? (
                        <div className="flex min-h-56 flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                            <div className="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                                <Search className="size-5" />
                            </div>
                            <h3 className="mt-4 text-sm font-bold text-slate-900">
                                Tidak ada tugas yang cocok
                            </h3>
                            <p className="mt-1 max-w-md text-xs leading-5 text-slate-500">
                                Coba ubah kata kunci pencarian atau pilih
                                kategori lain untuk melihat tugas harian dari
                                UMKM.
                            </p>
                        </div>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            {displayedTasks.map((task) => {
                                const isSaved = savedTaskIds.includes(task.id);
                                const initials = getBusinessInitials(
                                    task.businessName,
                                );
                                const action = getTaskAction(task);
                                const accepted = Math.max(
                                    0,
                                    Number(task.acceptedCount ?? 0),
                                );
                                const quota = Math.max(
                                    0,
                                    Number(task.workerQuota ?? 0),
                                );
                                const remaining = Math.max(
                                    0,
                                    Number(
                                        task.remainingQuota ?? quota - accepted,
                                    ),
                                );

                                return (
                                    <article
                                        key={task.id}
                                        className="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-[#dce5f1] bg-white shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition hover:-translate-y-0.5 hover:shadow-md"
                                    >
                                        {/* HEADER WARNA KATEGORI */}
                                        <div
                                            className={`flex h-[70px] items-start justify-between px-3 py-3 ${getCategoryHeaderColor(
                                                task.category,
                                            )}`}
                                        >
                                            <span className="rounded-lg bg-white/90 px-2.5 py-1 text-[10px] font-semibold text-[#263852]">
                                                {task.category || 'Lainnya'}
                                            </span>

                                            <button
                                                type="button"
                                                onClick={() =>
                                                    toggleSaveTask(task.id)
                                                }
                                                aria-label={
                                                    isSaved
                                                        ? 'Hapus dari favorit'
                                                        : 'Simpan tugas ke favorit'
                                                }
                                                aria-pressed={isSaved}
                                                className="rounded-full border border-white/80 bg-white/90 p-1.5 text-[#7890b2] transition hover:text-[#21477f]"
                                            >
                                                <Heart
                                                    className={`size-[18px] ${
                                                        isSaved
                                                            ? 'fill-rose-500 text-rose-500'
                                                            : ''
                                                    }`}
                                                />
                                            </button>
                                        </div>

                                        {/* BODY KARTU */}
                                        <div className="flex flex-1 flex-col px-4 pt-4 pb-3">
                                            {/* IDENTITAS UMKM (2 HURUF INISIAL) */}
                                            <div className="flex items-center gap-2.5">
                                                <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#102747] text-[11px] font-bold text-white">
                                                    {initials}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="line-clamp-2 text-xs font-bold text-[#172c4b]">
                                                        {task.businessName}
                                                    </p>
                                                    <p className="mt-0.5 flex items-center gap-1 text-[10px] text-[#21477f]">
                                                        <ShieldCheck className="size-3" />
                                                        Terverifikasi
                                                    </p>
                                                </div>
                                            </div>

                                            {/* JUDUL TUGAS */}
                                            <h3 className="mt-4 line-clamp-2 min-h-[46px] text-[15px] leading-snug font-medium text-[#152943]">
                                                {task.title}
                                            </h3>

                                            {/* META LOKASI, JADWAL & DURASI KERJA */}
                                            <div className="mt-3 flex flex-wrap gap-x-3 gap-y-2 text-[11px] text-[#8294af]">
                                                <span
                                                    className="inline-flex items-center gap-1"
                                                    title={
                                                        task.locationAddress ??
                                                        undefined
                                                    }
                                                >
                                                    <MapPin className="size-3.5 shrink-0" />
                                                    {task.locationAddress
                                                        ? task.locationAddress
                                                              .length > 22
                                                            ? `${task.locationAddress.slice(0, 20)}…`
                                                            : task.locationAddress
                                                        : 'Alamat belum ada'}
                                                </span>
                                                <span className="inline-flex items-center gap-1">
                                                    <Clock3 className="size-3.5 shrink-0" />
                                                    {shortSchedule(
                                                        task.startsAt,
                                                    )}
                                                </span>
                                                <span className="inline-flex items-center gap-1">
                                                    <BriefcaseBusiness className="size-3.5 shrink-0" />
                                                    {durationLabel(task)}
                                                </span>
                                            </div>

                                            {/* UPAH & TOMBOL AKSI */}
                                            <div className="mt-4 border-t border-[#e6ebf2] pt-3">
                                                <p className="text-[10px] tracking-wide text-[#97a6bd]">
                                                    UPAH BERSIH
                                                </p>
                                                <div className="mt-1 flex flex-wrap items-end justify-between gap-2">
                                                    <p className="text-[18px] font-bold tracking-tight text-[#21477f]">
                                                        {task.wageAmount ===
                                                        null
                                                            ? 'Belum ditentukan'
                                                            : formatRupiah(
                                                                  task.wageAmount,
                                                              )}
                                                    </p>
                                                    <p className="text-[10px] text-[#7f90aa]">
                                                        {remaining} dari {quota}{' '}
                                                        slot
                                                    </p>
                                                </div>
                                            </div>

                                            <Link
                                                href={action.href}
                                                className={`mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl px-3 text-sm font-semibold transition ${action.className}`}
                                            >
                                                {action.label}
                                            </Link>
                                        </div>
                                    </article>
                                );
                            })}
                        </div>
                    )}
                </section>

                {/* 5. RIWAYAT KERJA TERBARU */}
                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 className="text-base font-medium text-[#13294D]">
                                Riwayat kerja terbaru
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-400">
                                Rekam jejak yang telah disetujui UMKM.
                            </p>
                        </div>

                        <Link
                            href="/worker/applications"
                            className="text-xs font-semibold text-[#21477F] hover:underline"
                        >
                            Lihat riwayat lengkap
                        </Link>
                    </div>

                    {recentHistory.length === 0 ? (
                        <div className="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center">
                            <p className="text-sm font-semibold text-slate-700">
                                Belum ada riwayat pekerjaan selesai
                            </p>
                            <p className="mt-1 text-xs text-slate-400">
                                Tugas harian yang telah kamu selesaikan dan
                                disetujui UMKM akan tercatat di sini.
                            </p>
                        </div>
                    ) : (
                        <div className="mt-5 overflow-x-auto">
                            <table className="w-full min-w-[600px] text-left text-sm">
                                <thead>
                                    <tr className="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                        <th className="rounded-l-lg px-4 py-3">
                                            TUGAS & UMKM
                                        </th>
                                        <th className="px-4 py-3">TANGGAL</th>
                                        <th className="px-4 py-3">DURASI</th>
                                        <th className="px-4 py-3">UPAH</th>
                                        <th className="rounded-r-lg px-4 py-3">
                                            PENILAIAN
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {recentHistory.map((item) => (
                                        <tr
                                            key={item.id}
                                            className="transition hover:bg-slate-50/60"
                                        >
                                            <td className="px-4 py-3.5">
                                                <p className="font-bold text-slate-900">
                                                    {item.title}
                                                </p>
                                                <p className="mt-0.5 text-xs text-slate-400">
                                                    {item.businessName}
                                                </p>
                                            </td>
                                            <td className="px-4 py-3.5 text-xs text-slate-600">
                                                {item.date}
                                            </td>
                                            <td className="px-4 py-3.5 text-xs text-slate-600">
                                                {item.duration}
                                            </td>
                                            <td className="px-4 py-3.5 text-xs font-bold text-slate-900">
                                                {formatRupiah(item.wageAmount)}
                                            </td>
                                            <td className="px-4 py-3.5">
                                                <span className="inline-flex items-center gap-1 text-xs font-bold text-amber-500">
                                                    <Star className="size-3.5 fill-amber-400 text-amber-400" />
                                                    {item.rating.toFixed(1)}
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>

                {/* TOMBOL FLOATING KANAN BAWAH */}
                <div className="flex justify-end pb-2">
                    <Link
                        href="/worker/applications"
                        className="inline-flex items-center gap-2 rounded-xl border border-[#BBD4F5] bg-[#E8F1FD] px-4 py-2.5 text-xs font-bold text-[#1E4479] shadow-2xs transition hover:bg-[#DCE9FA]"
                    >
                        <Star className="size-4" />
                        <span>Beri ulasan tugas terakhir</span>
                    </Link>
                </div>
            </main>
        </>
    );
}
