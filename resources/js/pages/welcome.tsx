import { KarsaLogo } from '@/components/karsa/karsa-logo';
import { LandingSections } from '@/components/karsa/landing-sections';
import { KarsaBadge } from '@/components/karsa/karsa-ui';
import { dashboard, login, register } from '@/routes';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BriefcaseBusiness,
    MapPin,
    Menu,
    ShieldCheck,
    Star,
    WalletCards,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';

// Ganti ke '/images/hero-umkm.jpg' jika sudah menyimpan foto lokal dari Pinterest ke public/images/
const heroPhoto =
    'https://images.unsplash.com/photo-1599549211246-7065b775aa7b?crop=entropy&cs=tinysrgb&fit=crop&fm=jpg&q=85&w=1200';

type SectionId = 'cara-kerja' | 'solusi' | 'dampak';

const navItems: { id: SectionId; label: string; href: `#${SectionId}` }[] = [
    { id: 'cara-kerja', label: 'Cara Kerja', href: '#cara-kerja' },
    { id: 'solusi', label: 'Solusi', href: '#solusi' },
    { id: 'dampak', label: 'Dampak', href: '#dampak' },
];

export default function Welcome() {
    const { auth } = usePage().props;
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [activeSection, setActiveSection] = useState<SectionId | null>(null);

    useEffect(() => {
        const handleScroll = () => {
            if (window.scrollY < 260) {
                setActiveSection(null);
                return;
            }

            const offset = 150;
            for (const item of navItems) {
                const element = document.getElementById(item.id);
                if (!element) continue;
                const top = element.offsetTop - offset;
                const bottom = top + element.offsetHeight;
                if (window.scrollY >= top && window.scrollY < bottom) {
                    setActiveSection(item.id);
                    break;
                }
            }
        };

        window.addEventListener('scroll', handleScroll, { passive: true });
        return () => window.removeEventListener('scroll', handleScroll);
    }, []);

    function handleSectionClick(
        event: React.MouseEvent<HTMLAnchorElement>,
        id: SectionId,
    ) {
        const target = document.getElementById(id);
        if (!target) return;

        event.preventDefault();
        setActiveSection(id);
        setMobileMenuOpen(false);

        const headerHeight = window.innerWidth >= 1024 ? 100 : 82;
        const targetTop =
            target.getBoundingClientRect().top + window.scrollY - headerHeight;

        window.scrollTo({
            top: Math.max(0, targetTop),
            behavior: 'smooth',
        });
    }

    const workerEntryHref = auth.user
        ? dashboard()
        : register({ query: { role: 'worker' } });
    const employerEntryHref = auth.user
        ? dashboard()
        : register({ query: { role: 'employer' } });

    return (
        <>
            <Head title="KarsaNusa" />

            <style>{`
                @keyframes karsaFloatSlow {
                    0%, 100% { transform: translateY(0px); }
                    50% { transform: translateY(-7px); }
                }
                .karsa-float-card {
                    animation: karsaFloatSlow 5s ease-in-out infinite;
                }
                .karsa-float-card-delayed {
                    animation: karsaFloatSlow 5.5s ease-in-out 1.2s infinite;
                }
            `}</style>

            <main className="karsa-landing min-h-screen overflow-x-clip bg-white text-[var(--karsa-slate)]">
                <header className="sticky top-0 z-40 w-full border-b border-[var(--karsa-border)]/80 bg-white/95 backdrop-blur-md">
                    <nav className="relative mx-auto flex h-[82px] w-full max-w-[1440px] items-center justify-between px-4 sm:px-7 lg:h-[100px] lg:px-6 xl:px-4">
                        <a
                            href="#"
                            onClick={(event) => {
                                event.preventDefault();
                                setActiveSection(null);
                                window.scrollTo({ top: 0, behavior: 'smooth' });
                            }}
                        >
                            <KarsaLogo imageClassName="w-[94px] sm:w-[108px] lg:w-[114px]" />
                        </a>

                        <div className="hidden items-center gap-3 text-[15px] font-semibold lg:flex xl:gap-4">
                            {navItems.map((item) => {
                                const isActive = activeSection === item.id;
                                return (
                                    <a
                                        key={item.id}
                                        href={item.href}
                                        onClick={(event) =>
                                            handleSectionClick(event, item.id)
                                        }
                                        className={
                                            isActive
                                                ? 'karsa-btn karsa-btn-primary !min-h-[42px] !rounded-xl !px-5 !text-[14px]'
                                                : 'rounded-xl px-4 py-2.5 text-[var(--karsa-muted)] transition-colors hover:bg-[var(--karsa-sky-pale)] hover:text-[var(--karsa-primary)]'
                                        }
                                    >
                                        {item.label}
                                    </a>
                                );
                            })}
                        </div>

                        <div className="flex items-center gap-2 sm:gap-3">
                            {auth.user ? (
                                <Link
                                    href={dashboard()}
                                    className="karsa-btn karsa-btn-primary hidden sm:inline-flex"
                                >
                                    Buka Dashboard
                                    <ArrowRight size={18} />
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={login()}
                                        className="karsa-btn karsa-btn-ghost hidden lg:inline-flex"
                                    >
                                        Masuk
                                    </Link>
                                    <Link
                                        href={register()}
                                        className="karsa-btn karsa-btn-primary hidden sm:inline-flex"
                                    >
                                        Daftar
                                    </Link>
                                </>
                            )}

                            <button
                                type="button"
                                className="inline-flex size-11 items-center justify-center rounded-xl border border-[var(--karsa-border)] bg-white text-[var(--karsa-primary)] lg:hidden"
                                aria-label={
                                    mobileMenuOpen
                                        ? 'Tutup menu navigasi'
                                        : 'Buka menu navigasi'
                                }
                                aria-expanded={mobileMenuOpen}
                                aria-controls="karsa-mobile-menu"
                                onClick={() =>
                                    setMobileMenuOpen((current) => !current)
                                }
                            >
                                {mobileMenuOpen ? (
                                    <X size={23} />
                                ) : (
                                    <Menu size={23} />
                                )}
                            </button>
                        </div>

                        {mobileMenuOpen && (
                            <div
                                id="karsa-mobile-menu"
                                className="absolute top-[calc(100%-4px)] right-4 left-4 z-40 flex flex-col gap-1 rounded-2xl border border-[var(--karsa-border)] bg-white p-3 text-sm font-semibold shadow-[var(--karsa-shadow-lg)] sm:right-7 sm:left-7 lg:hidden"
                            >
                                {navItems.map((item) => {
                                    const isActive = activeSection === item.id;
                                    return (
                                        <a
                                            key={item.href}
                                            href={item.href}
                                            onClick={(event) =>
                                                handleSectionClick(
                                                    event,
                                                    item.id,
                                                )
                                            }
                                            className={
                                                isActive
                                                    ? 'rounded-xl bg-[var(--karsa-primary)] px-4 py-3 text-white'
                                                    : 'rounded-xl px-4 py-3 text-[var(--karsa-slate)] hover:bg-[var(--karsa-sky-pale)]'
                                            }
                                        >
                                            {item.label}
                                        </a>
                                    );
                                })}
                                {auth.user ? (
                                    <Link
                                        href={dashboard()}
                                        onClick={() => setMobileMenuOpen(false)}
                                        className="rounded-xl px-4 py-3 text-[var(--karsa-primary)] hover:bg-[var(--karsa-sky-pale)]"
                                    >
                                        Buka Dashboard
                                    </Link>
                                ) : (
                                    <>
                                        <Link
                                            href={login()}
                                            onClick={() =>
                                                setMobileMenuOpen(false)
                                            }
                                            className="rounded-xl px-4 py-3 text-[var(--karsa-primary)] hover:bg-[var(--karsa-sky-pale)]"
                                        >
                                            Masuk
                                        </Link>
                                        <Link
                                            href={register()}
                                            onClick={() =>
                                                setMobileMenuOpen(false)
                                            }
                                            className="rounded-xl bg-[var(--karsa-primary)] px-4 py-3 text-white sm:hidden"
                                        >
                                            Daftar
                                        </Link>
                                    </>
                                )}
                            </div>
                        )}
                    </nav>
                </header>

                <section className="mx-auto grid w-full max-w-[1440px] items-center gap-10 px-4 pt-10 pb-16 sm:px-7 sm:pt-14 lg:min-h-[780px] lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-8 lg:px-6 lg:pt-16 lg:pb-20 xl:gap-12 xl:px-4">
                    <div className="min-w-0 lg:max-w-[750px]">
                        <KarsaBadge>
                            Platform kerja harian & freelance lokal
                        </KarsaBadge>

                        <h1 className="mt-7 max-w-[780px] text-[clamp(2.55rem,5.15vw,5.25rem)] leading-[1.08] font-extrabold tracking-[-0.03em] text-[var(--karsa-deep-navy)]">
                            Kerja lebih dekat.
                            <br className="hidden sm:block" />
                            <span className="text-[var(--karsa-primary)]">
                                Usaha tumbuh lebih cepat.
                            </span>
                        </h1>

                        <p className="mt-7 max-w-[690px] text-[15px] leading-[1.8] text-[var(--karsa-muted)] sm:text-[17px] lg:text-[18px]">
                            KarsaNusa mempertemukan UMKM yang butuh tenaga
                            dengan pekerja lokal yang cari penghasilan tambahan.
                            Cepat, adil, dan upahnya jelas.
                        </p>

                        <div className="mt-9 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <Link
                                href={workerEntryHref}
                                className="karsa-btn karsa-btn-primary min-h-[50px] px-5 sm:px-6"
                            >
                                Cari Kerja Harian
                                <ArrowRight size={17} />
                            </Link>

                            <Link
                                href={employerEntryHref}
                                className="karsa-btn karsa-btn-secondary min-h-[50px] px-5 sm:px-6"
                            >
                                Pasang Lowongan Kerja
                            </Link>
                        </div>

                        <div className="mt-9 flex items-center gap-4">
                            <div className="flex -space-x-2">
                                {['RS', 'BA', 'MP'].map((initials) => (
                                    <span
                                        key={initials}
                                        className="grid h-10 w-10 place-items-center rounded-full border-2 border-white bg-[var(--karsa-sky-soft)] text-[11px] font-extrabold text-[var(--karsa-primary-dark)]"
                                    >
                                        {initials}
                                    </span>
                                ))}
                            </div>

                            <div className="text-[12px] leading-relaxed text-[var(--karsa-muted)] sm:text-[13px]">
                                <strong className="block text-[var(--karsa-slate)]">
                                    1.200+ mitra lokal
                                </strong>
                                telah bergabung bersama kami
                            </div>
                        </div>
                    </div>

                    <div className="relative mx-auto mt-2 h-[410px] w-full max-w-[650px] sm:h-[540px] lg:mt-0 lg:h-[clamp(510px,42vw,640px)]">
                        {/* Bingkai berlapis offset (Layered Frame) di belakang foto */}
                        <div
                            aria-hidden="true"
                            className="absolute inset-x-5 top-3 bottom-3 rounded-[30px] border-2 border-[#dce5f1] bg-[#f4f8fe] sm:inset-x-9 sm:top-4 sm:bottom-2 sm:rounded-[36px]"
                        />

                        <div className="relative mx-auto h-[calc(100%-24px)] w-[calc(100%-24px)] overflow-hidden rounded-[28px] border border-white/80 bg-[var(--karsa-sky-pale)] shadow-[0_20px_50px_rgba(13,36,69,0.12)] sm:w-[calc(100%-48px)] sm:rounded-[34px]">
                            <img
                                src={heroPhoto}
                                alt="Pelaku UMKM lokal menyiapkan pesanan harian"
                                className="h-full w-full object-cover"
                            />
                            <div className="absolute inset-0 bg-gradient-to-t from-[rgba(13,36,69,0.22)] via-transparent to-transparent" />
                        </div>

                        <span className="absolute top-3 right-1 h-3 w-3 rounded-full bg-[var(--karsa-primary)] sm:right-3" />
                        <span className="absolute bottom-1 left-1 h-2.5 w-2.5 rounded-full bg-[var(--karsa-amber)] sm:left-3" />

                        {/* Floating Card 1: Lowongan Terverifikasi & Jarak */}
                        <div className="karsa-float-card absolute top-[38px] left-0 flex min-w-[225px] items-start gap-3 rounded-[18px] border border-[#e2eaf5] bg-white/95 p-3.5 shadow-[var(--karsa-shadow-lg)] backdrop-blur sm:top-[76px] sm:min-w-[285px] sm:gap-3.5 sm:p-4">
                            <span className="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-[12px] bg-[var(--karsa-sky-soft)] text-[var(--karsa-primary)] sm:h-11 sm:w-11">
                                <BriefcaseBusiness size={20} />
                            </span>
                            <div className="min-w-0 flex-1">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                        <ShieldCheck size={11} />
                                        Terverifikasi
                                    </span>
                                    <span className="text-[10px] font-medium text-[var(--karsa-subtle)]">
                                        850 m
                                    </span>
                                </div>
                                <strong className="mt-1.5 block truncate text-[12px] font-bold text-[var(--karsa-slate)] sm:text-[13px]">
                                    Kurir Pengantar Paket
                                </strong>
                                <span className="mt-0.5 block text-[11px] font-bold text-[var(--karsa-primary)] sm:text-[12px]">
                                    Rp 100.000{' '}
                                    <span className="font-normal text-[var(--karsa-muted)]">
                                        / tugas
                                    </span>
                                </span>
                            </div>
                        </div>

                        {/* Floating Card 2: Jaminan Dana Escrow BCA */}
                        <div className="karsa-float-card-delayed absolute right-0 bottom-[38px] flex min-w-[235px] items-center gap-3 rounded-[18px] border border-[#e2eaf5] bg-white/95 p-3.5 shadow-[var(--karsa-shadow-lg)] backdrop-blur sm:bottom-[64px] sm:min-w-[300px] sm:gap-3.5 sm:p-4">
                            <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#21477f] text-white sm:h-11 sm:w-11">
                                <ShieldCheck size={19} strokeWidth={2.2} />
                            </span>
                            <div>
                                <div className="flex items-center gap-1.5">
                                    <strong className="block text-[12px] font-bold text-[var(--karsa-slate)] sm:text-[13px]">
                                        Dana Escrow Tervalidasi
                                    </strong>
                                </div>
                                <span className="mt-0.5 block text-[10px] font-medium text-[var(--karsa-muted)] sm:text-[11px]">
                                    Pencairan aman via Mitra Resmi{' '}
                                    <strong className="font-extrabold text-[#21477f]">
                                        BCA
                                    </strong>
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <section className="border-y border-[var(--karsa-border)] bg-[var(--karsa-background)]">
                    <div className="mx-auto flex w-full max-w-[1440px] flex-col items-center justify-between gap-5 px-4 py-6 sm:px-7 lg:flex-row lg:px-6 xl:px-4">
                        <span className="text-center text-[11px] font-bold tracking-[0.16em] text-[var(--karsa-subtle)] uppercase lg:text-left">
                            Dirancang untuk ekosistem kerja yang
                        </span>

                        <div className="grid w-full grid-cols-2 gap-x-3 gap-y-5 sm:grid-cols-4 lg:w-auto lg:gap-8">
                            <TrustItem
                                icon={<ShieldCheck size={18} />}
                                label="Terverifikasi"
                            />
                            <TrustItem
                                icon={<WalletCards size={18} />}
                                label="Upah Transparan"
                            />
                            <TrustItem
                                icon={<MapPin size={18} />}
                                label="Berbasis Lokasi"
                            />
                            <TrustItem
                                icon={<Star size={18} />}
                                label="Reputasi Dua Arah"
                            />
                        </div>
                    </div>
                </section>

                <LandingSections />
            </main>
        </>
    );
}

function TrustItem({ icon, label }: { icon: React.ReactNode; label: string }) {
    return (
        <span className="flex items-center justify-center gap-2 text-[11px] font-bold text-[var(--karsa-primary-dark)] sm:text-[13px]">
            {icon}
            {label}
        </span>
    );
}
