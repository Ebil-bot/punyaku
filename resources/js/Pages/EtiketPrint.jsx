import { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { IconAlert, IconPrinter } from '../Components/Icons';

export default function EtiketPrint({ etiket, alergen, monokrom: initialMonokrom }) {
    const [monokrom, setMonokrom] = useState(Boolean(initialMonokrom));

    return (
        <>
            <Head title={`Etiket Baki Saji | ${etiket.pasien_nama}`} />
            <div className={`min-h-dvh bg-[var(--color-background)] text-[var(--color-foreground)] p-4 md:p-8 ${monokrom ? 'print-monochrome' : ''}`}>
                <header className="no-print max-w-md mx-auto mb-5 flex flex-wrap items-center justify-between gap-2.5">
                    <Link
                        href="/baki"
                        className="neu-btn min-h-[44px] inline-flex items-center px-4 text-sm font-semibold text-[var(--color-foreground)]"
                    >
                        Kembali ke Daftar Baki
                    </Link>
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => setMonokrom((prev) => !prev)}
                            className="neu-btn min-h-[44px] px-3.5 text-sm font-semibold text-[var(--color-foreground)]"
                        >
                            {monokrom ? 'Mode Warna' : 'Mode Monokrom'}
                        </button>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="neu-cta-accent min-h-[44px] px-4 inline-flex items-center gap-2 text-sm font-semibold"
                        >
                            <IconPrinter className="w-4 h-4" />
                            <span>Cetak Etiket</span>
                        </button>
                    </div>
                </header>

                <main>
                    <article className="ticket-cut max-w-md mx-auto bg-white border-2 border-slate-900 overflow-hidden surface-focal rounded-sm">
                        <div className={`h-5 w-full ${etiket.pattern}`} aria-label={`Pita diet ${etiket.jenis_diet}`} />
                        <div className="p-5 space-y-3">
                            <div className="flex items-baseline justify-between gap-2 border-b border-slate-300 pb-2.5">
                                <h1 className="font-diet text-3xl font-bold uppercase tracking-wide text-slate-900">
                                    {etiket.jenis_diet}
                                </h1>
                                <span className="text-xs px-2 py-0.5 rounded-sm border border-slate-400 font-bold text-slate-900">
                                    {etiket.status_cetak.toUpperCase()}
                                </span>
                            </div>

                            <div>
                                <div className="text-lg font-bold text-slate-900">{etiket.pasien_nama}</div>
                                <div className="text-sm flex justify-between text-slate-600 mt-1">
                                    <span>
                                        No. RM: <strong className="text-slate-900">{etiket.pasien_no_rm}</strong>
                                    </span>
                                    <span className="font-diet text-lg font-bold text-slate-900">Kamar {etiket.nomor_kamar}</span>
                                </div>
                            </div>

                            <div className="border-t border-slate-300 pt-2.5">
                                <div className="text-xs uppercase font-bold text-slate-600 mb-1">Menu:</div>
                                <ul className="list-disc list-inside text-sm space-y-0.5 text-slate-900">
                                    {etiket.daftar_menu.map((item, idx) => (
                                        <li key={idx}>{item}</li>
                                    ))}
                                </ul>
                            </div>

                            {alergen.length > 0 && (
                                <div className="border-2 border-[var(--color-destructive)] bg-red-50 text-[var(--color-destructive)] px-3 py-2 rounded-sm text-sm font-bold uppercase flex items-center gap-2">
                                    <IconAlert className="w-4 h-4 shrink-0" />
                                    <span>PERINGATAN ALERGI: {alergen.join(', ')}</span>
                                </div>
                            )}
                        </div>
                    </article>
                </main>
            </div>
        </>
    );
}
