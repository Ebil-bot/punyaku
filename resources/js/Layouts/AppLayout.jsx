import { useEffect, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    IconCalendar,
    IconChart,
    IconClipboard,
    IconClose,
    IconLogout,
    IconLotusPulse,
    IconMenu,
    IconQueue,
    IconTray,
    IconUsers,
} from '../Components/Icons';

export default function AppLayout({ title, header, children }) {
    const { auth, url } = usePage();
    const user = auth?.user;
    const [navOpen, setNavOpen] = useState(false);

    useEffect(() => {
        const onKeyDown = (event) => {
            if (event.key === 'Escape') {
                setNavOpen(false);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    const isActive = (prefix) => url === prefix || url.startsWith(`${prefix}/`) || url.startsWith(`${prefix}?`);

    const navLinkClass = (active) =>
        `min-h-[44px] flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-150 ${
            active
                ? 'bg-zinc-900 text-zinc-50 shadow-xs'
                : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950'
        }`;

    const handleLogout = (e) => {
        e.preventDefault();
        router.post('/logout');
    };

    const renderNavGroups = (onNavigate) => (
        <div className="space-y-5">
            <div className="space-y-1.5">
                <div className="px-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-muted-foreground)]">
                    Pelayanan Harian
                </div>
                <Link href="/antrean" onClick={onNavigate} aria-current={isActive('/antrean') ? 'page' : undefined} className={navLinkClass(isActive('/antrean'))}>
                    <IconQueue className="w-4 h-4 shrink-0" />
                    <span>Antrean Pasien</span>
                </Link>
                {user?.role === 'ahli_gizi' && (
                    <>
                        <Link href="/lembar-pasien" onClick={onNavigate} aria-current={isActive('/lembar-pasien') ? 'page' : undefined} className={navLinkClass(isActive('/lembar-pasien'))}>
                            <IconClipboard className="w-4 h-4 shrink-0" />
                            <span>Lembar Pasien</span>
                        </Link>
                        <Link href="/baki" onClick={onNavigate} aria-current={isActive('/baki') ? 'page' : undefined} className={navLinkClass(isActive('/baki'))}>
                            <IconTray className="w-4 h-4 shrink-0" />
                            <span>Daftar Baki</span>
                        </Link>
                    </>
                )}
            </div>

            <div className="space-y-1.5">
                <div className="px-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-muted-foreground)]">
                    Dapur dan Mutu
                </div>
                <Link href="/siklus-menu" onClick={onNavigate} aria-current={isActive('/siklus-menu') ? 'page' : undefined} className={navLinkClass(isActive('/siklus-menu'))}>
                    <IconCalendar className="w-4 h-4 shrink-0" />
                    <span>Siklus Menu</span>
                </Link>
                <Link href="/evaluasi" onClick={onNavigate} aria-current={isActive('/evaluasi') ? 'page' : undefined} className={navLinkClass(isActive('/evaluasi'))}>
                    <IconChart className="w-4 h-4 shrink-0" />
                    <span>Evaluasi dan Laporan</span>
                </Link>
            </div>

            {user?.role === 'admin' && (
                <div className="space-y-1.5">
                    <div className="px-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-muted-foreground)]">
                        Administrasi
                    </div>
                    <Link href="/pengguna" onClick={onNavigate} aria-current={isActive('/pengguna') ? 'page' : undefined} className={navLinkClass(isActive('/pengguna'))}>
                        <IconUsers className="w-4 h-4 shrink-0" />
                        <span>Kelola Pengguna</span>
                    </Link>
                </div>
            )}
        </div>
    );

    return (
        <>
            <Head title={title || header || 'NutriCare'} />
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-[var(--color-primary)] focus:text-white focus:font-bold"
            >
                Langsung ke konten utama
            </a>

            <div className="min-h-dvh flex flex-col lg:flex-row bg-[var(--color-background)] p-0 lg:p-4 lg:gap-5">
                <aside className="no-print hidden lg:flex lg:w-64 neu-card flex-col justify-between shrink-0 overflow-hidden">
                    <div>
                        <div className="px-5 py-5 border-b border-[var(--color-border)]/70">
                            <div className="flex items-center gap-3">
                                <div className="w-9 h-9 rounded-lg bg-zinc-900 text-zinc-50 flex items-center justify-center shrink-0" aria-hidden="true">
                                    <IconLotusPulse className="w-5 h-5" />
                                </div>
                                <div>
                                    <div className="font-heading text-xl font-bold text-[var(--color-foreground)] leading-none">
                                        NutriCare
                                    </div>
                                    <div className="text-xs text-[var(--color-muted-foreground)] mt-1">
                                        Puskesmas Pragaan
                                    </div>
                                </div>
                            </div>
                        </div>
                        <nav aria-label="Navigasi utama" className="p-3.5">
                            {renderNavGroups(undefined)}
                        </nav>
                    </div>
                    <div className="m-3.5 neu-inset px-4 py-3 text-xs text-[var(--color-muted-foreground)]">
                        <div className="font-bold text-[var(--color-foreground)] truncate">{user?.username}</div>
                        <div className="mt-0.5">Peran: {user?.role_label}</div>
                    </div>
                </aside>

                {navOpen && (
                    <div className="no-print fixed inset-0 z-50 lg:hidden flex" role="dialog" aria-modal="true" aria-label="Menu navigasi">
                        <div className="fixed inset-0 bg-zinc-950/40 backdrop-blur-[2px]" onClick={() => setNavOpen(false)} />
                        <div className="relative w-72 max-w-[85vw] bg-[var(--color-card)] border-r border-[var(--color-border)] flex flex-col justify-between p-4 z-10 surface-focal">
                            <div className="space-y-4">
                                <div className="flex items-center justify-between border-b border-[var(--color-border)] pb-3">
                                    <div className="flex items-center gap-2.5">
                                        <span className="w-8 h-8 rounded-lg bg-zinc-900 text-zinc-50 inline-flex items-center justify-center" aria-hidden="true">
                                            <IconLotusPulse className="w-4 h-4" />
                                        </span>
                                        <span className="font-heading text-lg font-bold text-[var(--color-foreground)]">NutriCare</span>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setNavOpen(false)}
                                        aria-label="Tutup menu navigasi"
                                        className="neu-btn min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-[var(--color-foreground)]"
                                    >
                                        <IconClose className="w-4 h-4" />
                                    </button>
                                </div>
                                <nav aria-label="Navigasi seluler">{renderNavGroups(() => setNavOpen(false))}</nav>
                            </div>
                            <div className="neu-inset px-3.5 py-2.5 text-xs text-[var(--color-muted-foreground)]">
                                <span className="font-semibold text-[var(--color-foreground)]">{user?.username}</span> ({user?.role_label})
                            </div>
                        </div>
                    </div>
                )}

                <div className="flex-1 flex flex-col min-w-0 gap-4 lg:gap-5 p-3 sm:p-4 lg:p-0">
                    <header className="no-print neu-card px-4 md:px-6 py-3 flex items-center justify-between gap-4">
                        <div className="flex items-center gap-3 min-w-0">
                            <button
                                type="button"
                                onClick={() => setNavOpen((prev) => !prev)}
                                aria-expanded={navOpen}
                                aria-label="Buka menu navigasi"
                                className="lg:hidden neu-btn min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-[var(--color-foreground)]"
                            >
                                <IconMenu className="w-5 h-5" />
                            </button>
                            <h1 className="font-heading text-xl font-bold text-[var(--color-foreground)] truncate">
                                {header || 'NutriCare'}
                            </h1>
                            <span className="hidden sm:inline-flex items-center rounded-md border border-[var(--color-border)] bg-[var(--color-muted)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-muted-foreground)] whitespace-nowrap">
                                Puskesmas Pragaan
                            </span>
                        </div>
                        <div className="flex items-center gap-3 text-sm shrink-0">
                            <span className="text-[var(--color-muted-foreground)] hidden md:inline font-medium">
                                {user?.username} ({user?.role_label})
                            </span>
                            <button
                                type="button"
                                onClick={handleLogout}
                                className="neu-btn min-h-[44px] px-4 inline-flex items-center gap-2 font-semibold text-[var(--color-foreground)]"
                            >
                                <IconLogout className="w-4 h-4 text-[var(--color-primary)]" />
                                <span>Keluar</span>
                            </button>
                        </div>
                    </header>

                    <main id="main-content" className="flex-1 max-w-[1440px] w-full mx-auto">
                        {children}
                    </main>
                </div>
            </div>
        </>
    );
}
