import { router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    Bell,
    Briefcase,
    CheckCircle2,
    Clock,
    FileCheck2,
    ShieldCheck,
    Users,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

export type PlatformNotificationItem = {
    id: string;
    type: string;
    title: string;
    description: string;
    timeLabel: string;
    href: string;
    readAt: string | null;
};

type NotificationBellProps = {
    role: 'admin' | 'employer';
};

function NotificationTypeIcon({ type }: { type: string }) {
    if (type === 'verification') {
        return (
            <div className="flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                <ShieldCheck className="size-4" />
            </div>
        );
    }
    if (type === 'moderation') {
        return (
            <div className="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-[#1E4479]">
                <Briefcase className="size-4" />
            </div>
        );
    }
    if (type === 'application') {
        return (
            <div className="flex size-8 shrink-0 items-center justify-center rounded-full bg-sky-100 text-sky-700">
                <Users className="size-4" />
            </div>
        );
    }
    if (type === 'proof') {
        return (
            <div className="flex size-8 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                <FileCheck2 className="size-4" />
            </div>
        );
    }
    if (type === 'dispute') {
        return (
            <div className="flex size-8 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                <AlertTriangle className="size-4" />
            </div>
        );
    }
    return (
        <div className="flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600">
            <Clock className="size-4" />
        </div>
    );
}

export default function NotificationBell({ role }: NotificationBellProps) {
    const pageProps = usePage().props as unknown as {
        auth?: {
            notifications?: PlatformNotificationItem[];
            unreadNotificationsCount?: number;
        };
    };

    const notifications = pageProps.auth?.notifications ?? [];
    const unreadCount = pageProps.auth?.unreadNotificationsCount ?? 0;

    const [open, setOpen] = useState(false);
    const containerRef = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        if (!open) return;

        const handleOutsideClick = (event: MouseEvent) => {
            if (
                containerRef.current &&
                !containerRef.current.contains(event.target as Node)
            ) {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', handleOutsideClick);
        return () =>
            document.removeEventListener('mousedown', handleOutsideClick);
    }, [open]);

    const emptySubtitle =
        role === 'admin'
            ? 'Update verifikasi akun, moderasi tugas, dan laporan sengketa akan muncul di sini.'
            : 'Update pelamar, bukti kerja, dan status tugas akan muncul di sini.';

    const handleMarkAllAsRead = () => {
        router.post(
            `/${role}/notifications/read-all`,
            {},
            { preserveScroll: true },
        );
    };

    const handleClickItem = (notif: PlatformNotificationItem) => {
        setOpen(false);

        if (!notif.readAt) {
            router.post(
                `/${role}/notifications/${notif.id}/read`,
                {},
                {
                    preserveScroll: true,
                    onSuccess: () => router.visit(notif.href),
                },
            );
            return;
        }

        router.visit(notif.href);
    };

    return (
        <div ref={containerRef} className="relative">
            <button
                type="button"
                onClick={() => setOpen((prev) => !prev)}
                className="relative flex size-10 cursor-pointer items-center justify-center rounded-full border border-slate-200/80 bg-white text-slate-600 transition hover:bg-slate-50"
                aria-label="Notifikasi"
            >
                <Bell className="size-4.5" />
                {unreadCount > 0 && (
                    <span className="absolute top-2 right-2 size-2.5 rounded-full bg-rose-500 ring-2 ring-white" />
                )}
            </button>

            {open && (
                <div className="absolute right-0 z-50 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl sm:w-96">
                    <div className="flex items-center justify-between border-b border-slate-100 px-3 py-2">
                        <div className="flex items-center gap-2">
                            <span className="text-sm font-extrabold text-slate-900">
                                Notifikasi
                            </span>
                            {unreadCount > 0 && (
                                <span className="rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-600">
                                    {unreadCount} baru
                                </span>
                            )}
                        </div>
                        {unreadCount > 0 && (
                            <button
                                type="button"
                                onClick={handleMarkAllAsRead}
                                className="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-[#1E4479] hover:underline"
                            >
                                <CheckCircle2 className="size-3.5" />
                                <span>Tandai semua dibaca</span>
                            </button>
                        )}
                    </div>

                    <div className="max-h-80 divide-y divide-slate-100 overflow-y-auto py-1">
                        {notifications.length === 0 ? (
                            <div className="px-4 py-8 text-center">
                                <p className="text-xs font-bold text-slate-700">
                                    Belum ada notifikasi
                                </p>
                                <p className="mt-1 text-[11px] text-slate-400">
                                    {emptySubtitle}
                                </p>
                            </div>
                        ) : (
                            notifications.map((notif) => {
                                const isUnread = !notif.readAt;
                                return (
                                    <button
                                        key={notif.id}
                                        type="button"
                                        onClick={() => handleClickItem(notif)}
                                        className={`flex w-full cursor-pointer items-start gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-slate-50 ${
                                            isUnread ? 'bg-blue-50/40' : ''
                                        }`}
                                    >
                                        <NotificationTypeIcon
                                            type={notif.type}
                                        />
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-center justify-between gap-2">
                                                <p className="truncate text-xs font-bold text-slate-900">
                                                    {notif.title}
                                                </p>
                                                {isUnread && (
                                                    <span className="size-2 shrink-0 rounded-full bg-rose-500" />
                                                )}
                                            </div>
                                            <p className="mt-0.5 line-clamp-2 text-[11px] text-slate-500">
                                                {notif.description}
                                            </p>
                                            <p className="mt-1 text-[10px] font-medium text-slate-400">
                                                {notif.timeLabel}
                                            </p>
                                        </div>
                                    </button>
                                );
                            })
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
