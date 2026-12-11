import { useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import DapurLayout from '../Layouts/DapurLayout';
import { IconCheck, IconPrinter } from '../Components/Icons';

export default function DaftarBaki({ groups, tanggal: initialTanggal, readyCount, isJuruMasak }) {
    const { flash, errors } = usePage().props;
    const [tanggal, setTanggal] = useState(initialTanggal || '');
    const [printingId, setPrintingId] = useState(null);
    const [printingAll, setPrintingAll] = useState(false);

    const Layout = isJuruMasak ? DapurLayout : AppLayout;

    const handleDateChange = (val) => {
        setTanggal(val);
        router.get('/baki', val ? { tanggal: val } : {}, { preserveState: true, replace: true });
    };

    const printOne = (id) => {
        setPrintingId(id);
        router.post(`/baki/${id}/cetak`, {}, {
            preserveScroll: true,
            onFinish: () => setPrintingId(null),
        });
    };

    const printAll = () => {
        setPrintingAll(true);
        router.post('/baki/cetak-semua', { tanggal }, {
            preserveScroll: true,
            onFinish: () => setPrintingAll(false),
        });
    };

    return (
        <Layout title="Daftar Baki Hari Ini" header="Daftar Baki Hari Ini">
            <div className="space-y-5">
                {flash?.status && (
                    <div role="status" className="neu-card p-3.5 text-emerald-900 text-sm font-semibold flex items-center gap-2">
                        <IconCheck className="w-4 h-4 text-[var(--color-accent)] shrink-0" />
                        <span>{flash.status}</span>
                    </div>
                )}

                {errors?.print && (
                    <div role="alert" className="p-3.5 rounded-xl border border-red-200 bg-red-50 text-[var(--color-destructive)] text-sm font-semibold">
                        {errors.print}
                    </div>
                )}

                <div className="neu-card px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap items-center gap-3">
                        <span className="neu-inset px-3 py-1.5 text-[var(--color-primary)] text-sm font-semibold tabular-nums">
                            {readyCount} baki siap cetak
                        </span>
                        <label htmlFor="filter-tanggal-baki" className="sr-only">Filter tanggal</label>
                        <input
                            id="filter-tanggal-baki"
                            type="date"
                            value={tanggal}
                            onChange={(e) => handleDateChange(e.target.value)}
                            className="neu-input min-h-[48px] px-3 py-2 text-sm"
                        />
                        <button
                            type="button"
                            onClick={() => handleDateChange(new Date().toISOString().slice(0, 10))}
                            className="neu-btn min-h-[44px] px-3 text-xs font-semibold text-[var(--color-foreground)]"
                        >
                            Hari ini
                        </button>
                        {tanggal && (
                            <button type="button" onClick={() => handleDateChange('')} className="min-h-[44px] px-2 text-xs font-semibold underline text-[var(--color-primary)]">
                                Tampilkan semua tanggal
                            </button>
                        )}
                    </div>
                    <div className="flex flex-wrap items-center gap-2.5">
                        {groups.length > 0 && (
                            <a
                                href={`/etiket/cetak-semua${tanggal ? `?tanggal=${encodeURIComponent(tanggal)}` : ''}`}
                                target="_blank"
                                rel="noreferrer"
                                className="neu-btn min-h-[48px] px-4 inline-flex items-center gap-2 font-semibold text-sm text-[var(--color-foreground)]"
                            >
                                <IconPrinter className="w-4 h-4" />
                                <span>Pratinjau cetak semua</span>
                            </a>
                        )}
                        {isJuruMasak && readyCount > 0 && (
                            <button
                                type="button"
                                onClick={printAll}
                                disabled={printingAll}
                                className="neu-cta-accent min-h-[48px] px-5 inline-flex items-center gap-2 font-semibold text-sm"
                            >
                                <IconPrinter className="w-4 h-4" />
                                <span>{printingAll ? 'Memproses cetak semua...' : 'Cetak semua'}</span>
                            </button>
                        )}
                    </div>
                </div>

                {groups.length > 0 ? (
                    groups.map((group) => (
                        <section key={group.kamar} className="space-y-3">
                            <h2 className="font-diet text-2xl font-bold text-[var(--color-foreground)] border-b border-[var(--color-border)] pb-1">
                                {group.kamar}
                            </h2>
                            <div className="space-y-3">
                                {group.items.map((e) => {
                                    const isReady = e.status_cetak === 'ready';
                                    return (
                                        <div
                                            key={e.id}
                                            className={`ticket-cut neu-card flex flex-col sm:flex-row items-stretch justify-between overflow-hidden ${
                                                isReady ? '' : 'opacity-65'
                                            }`}
                                        >
                                            <div className="flex items-stretch flex-1">
                                                <div className={`w-4 shrink-0 ${e.pattern}`} aria-hidden="true" />
                                                <div className="p-4 flex-1 space-y-1">
                                                    <div className="flex flex-wrap items-baseline gap-3">
                                                        <span className="font-diet text-2xl font-bold uppercase text-[var(--color-foreground)]">
                                                            {e.jenis_diet}
                                                        </span>
                                                        <span className="font-semibold text-[var(--color-foreground)]">{e.pasien_nama}</span>
                                                        <span className="font-mono text-xs text-[var(--color-muted-foreground)]">{e.pasien_no_rm}</span>
                                                    </div>
                                                    <div className="text-sm text-[var(--color-foreground)]">{e.daftar_menu.join(', ')}</div>
                                                    {!isReady && (
                                                        <div className="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--color-muted-foreground)]">
                                                            <IconCheck className="w-3.5 h-3.5 text-[var(--color-accent)]" />
                                                            <span>Tercetak{e.printed_at ? ` · ${e.printed_at}` : ''}</span>
                                                        </div>
                                                    )}
                                                </div>
                                            </div>

                                            <div className="p-3.5 flex items-center gap-2.5 border-t sm:border-t-0 sm:border-l border-[var(--color-border)]/70">
                                                <a
                                                    href={`/etiket/${e.id}/cetak`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="neu-btn min-h-[48px] px-4 inline-flex items-center text-sm font-semibold text-[var(--color-foreground)]"
                                                >
                                                    Pratinjau
                                                </a>
                                                {isJuruMasak && isReady && (
                                                    <button
                                                        type="button"
                                                        onClick={() => printOne(e.id)}
                                                        disabled={printingId === e.id}
                                                        className="neu-cta-accent min-h-[48px] px-5 inline-flex items-center gap-2 text-sm font-semibold"
                                                    >
                                                        <IconPrinter className="w-4 h-4" />
                                                        <span>{printingId === e.id ? 'Mencetak...' : 'Cetak'}</span>
                                                    </button>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </section>
                    ))
                ) : (
                    <div className="neu-card p-8 text-center text-sm text-[var(--color-muted-foreground)]">
                        Belum ada etiket baki saji yang siap dicetak. Etiket muncul otomatis setelah Ahli Gizi menyetujui resep menu pasien.
                    </div>
                )}
            </div>
        </Layout>
    );
}
