import { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { IconPrinter } from '../Components/Icons';

export default function EtiketBatchPrint({ etikets, tanggal, monokrom: initialMonokrom }) {
    const [monokrom, setMonokrom] = useState(Boolean(initialMonokrom));

    return (
        <>
            <Head title="Cetak Semua Etiket" />
            <div className="min-h-dvh bg-[var(--color-background)] p-4 sm:p-6 space-y-5">
                <div className="no-print max-w-4xl mx-auto neu-card px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <Link
                            href="/baki"
                            className="neu-btn min-h-[44px] px-4 inline-flex items-center text-sm font-semibold text-[var(--color-foreground)]"
                        >
                            Kembali ke Daftar Baki
                        </Link>
                        <span className="text-xs font-medium text-[var(--color-muted-foreground)] tabular-nums">
                            {etikets.length} etiket{tanggal ? ` (${tanggal})` : ''}
                        </span>
                    </div>
                    <div className="flex flex-wrap items-center gap-2.5">
                        <label className="neu-btn min-h-[44px] inline-flex items-center gap-2 px-3.5 text-sm font-medium text-[var(--color-foreground)] cursor-pointer">
                            <input
                                type="checkbox"
                                checked={monokrom}
                                onChange={(e) => setMonokrom(e.target.checked)}
                                className="w-4 h-4 accent-[var(--color-primary)]"
                            />
                            <span>Mode printer monokrom</span>
                        </label>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            disabled={etikets.length === 0}
                            className="neu-cta-accent min-h-[44px] px-5 inline-flex items-center gap-2 text-sm font-semibold"
                        >
                            <IconPrinter className="w-4 h-4" />
                            <span>Cetak Semua ({etikets.length})</span>
                        </button>
                    </div>
                </div>

                {etikets.length > 0 ? (
                    <div className={`max-w-4xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-4 ${monokrom ? 'print-monochrome' : ''}`}>
                        {etikets.map((etiket) => (
                            <article key={etiket.id} className="bg-white border-2 border-slate-900 rounded-xl overflow-hidden break-inside-avoid">
                                <div className={`h-4 w-full ${etiket.pattern}`} aria-hidden="true" />
                                <div className="p-4 space-y-3">
                                    <div className="flex items-start justify-between gap-2 border-b border-slate-900 pb-2">
                                        <div>
                                            <div className="text-[11px] uppercase tracking-wider text-slate-600 font-semibold">
                                                NutriCare · Puskesmas Pragaan
                                            </div>
                                            <h2 className="font-diet text-2xl font-bold uppercase text-slate-900">
                                                {etiket.jenis_diet}
                                            </h2>
                                        </div>
                                        <span className="font-mono text-xs border border-slate-900 rounded-md px-2 py-0.5 text-slate-900">
                                            #{etiket.id}
                                        </span>
                                    </div>
                                    <div className="flex items-baseline justify-between gap-2">
                                        <div>
                                            <div className="font-bold text-base text-slate-900">{etiket.pasien_nama}</div>
                                            <div className="font-mono text-xs text-slate-600">No. RM: {etiket.pasien_no_rm}</div>
                                        </div>
                                        <span className="font-diet text-base font-bold text-slate-900">
                                            Kamar {etiket.nomor_kamar}
                                        </span>
                                    </div>
                                    <ul className="space-y-1 text-xs text-slate-900 border-t border-slate-300 pt-2">
                                        {etiket.daftar_menu.map((item, idx) => (
                                            <li key={idx}>• {item}</li>
                                        ))}
                                    </ul>
                                </div>
                            </article>
                        ))}
                    </div>
                ) : (
                    <div className="max-w-md mx-auto neu-card p-6 text-center text-sm text-[var(--color-muted-foreground)]">
                        Tidak ada etiket untuk dicetak pada filter tanggal ini.
                    </div>
                )}
            </div>
        </>
    );
}
