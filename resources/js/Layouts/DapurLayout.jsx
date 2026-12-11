import { Head, router } from '@inertiajs/react';
import { IconLogout, IconTray } from '../Components/Icons';

export default function DapurLayout({ title, children }) {
    return (
        <>
            <Head title={title || 'Baki Hari Ini'} />
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-[var(--color-primary)] focus:text-white focus:font-bold"
            >
                Langsung ke daftar baki
            </a>
            <div className="min-h-dvh bg-[var(--color-background)] p-3 sm:p-5 space-y-5">
                <header className="no-print max-w-5xl mx-auto neu-card px-4 md:px-6 py-3.5 flex items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <div className="w-10 h-10 rounded-lg bg-zinc-900 text-zinc-50 flex items-center justify-center shrink-0" aria-hidden="true">
                            <IconTray className="w-5 h-5" />
                        </div>
                        <div>
                            <h1 className="font-heading text-xl font-bold text-[var(--color-foreground)] leading-none">
                                Baki hari ini
                            </h1>
                            <div className="text-xs text-[var(--color-muted-foreground)] mt-1">
                                Dapur Bangsal, Puskesmas Pragaan
                            </div>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => router.post('/logout')}
                        className="neu-btn min-h-[48px] px-5 inline-flex items-center gap-2 font-semibold text-[var(--color-foreground)]"
                    >
                        <IconLogout className="w-4 h-4 text-[var(--color-primary)]" />
                        <span>Keluar</span>
                    </button>
                </header>
                <main id="main-content" className="max-w-5xl mx-auto">
                    {children}
                </main>
            </div>
        </>
    );
}
