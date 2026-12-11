import { router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import { IconCheck, IconUpload } from '../Components/Icons';

export default function SiklusMenu({ versi, paket, hariFilter }) {
    const { flash } = usePage().props;
    const uploadForm = useForm({ menuFile: null });

    const handleFilter = (val) => {
        router.get('/siklus-menu', val ? { hari: val } : {}, { preserveState: true, replace: true });
    };

    const submitUpload = (e) => {
        e.preventDefault();
        uploadForm.post('/siklus-menu/unggah', {
            forceFormData: true,
            onSuccess: () => uploadForm.reset(),
        });
    };

    return (
        <AppLayout title="Siklus Menu 10 Hari" header="Siklus Menu 10 Hari">
            <div className="space-y-5">
                {flash?.status && (
                    <div role="status" className="neu-card p-3.5 text-emerald-900 text-sm font-semibold flex items-center gap-2">
                        <IconCheck className="w-4 h-4 text-[var(--color-accent)] shrink-0" />
                        <span>{flash.status}</span>
                    </div>
                )}

                {flash?.uploadErrors?.length > 0 && (
                    <div role="alert" className="p-3.5 rounded-xl border border-red-200 bg-red-50 text-[var(--color-destructive)] text-xs space-y-1">
                        <div className="font-bold">Berkas tidak valid ditolak; data siklus aktif tidak berubah:</div>
                        <ul className="list-disc list-inside">
                            {flash.uploadErrors.map((err, i) => (
                                <li key={i}>{err}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <div className="neu-card px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
                    <div className="text-sm">
                        <strong className="text-[var(--color-foreground)]">Siklus Menu 10 Hari</strong> · Versi aktif:{' '}
                        <code className="neu-inset px-2 py-0.5 text-xs">{versi}</code>{' '}
                        <span className="text-[var(--color-muted-foreground)] tabular-nums">({paket.length} paket ditampilkan)</span>
                    </div>
                    <div className="flex flex-wrap items-center gap-2.5">
                        <label htmlFor="filter-hari-siklus" className="sr-only">Filter hari siklus</label>
                        <select
                            id="filter-hari-siklus"
                            value={hariFilter || ''}
                            onChange={(e) => handleFilter(e.target.value)}
                            className="neu-input min-h-[44px] px-3 py-1.5 text-sm"
                        >
                            <option value="">Semua Hari (1 sampai 10)</option>
                            {[1, 2, 3, 4, 5, 6, 7, 8, 9, 10].map((h) => (
                                <option key={h} value={String(h)}>Hari ke-{h}</option>
                            ))}
                        </select>

                        <form onSubmit={submitUpload} className="flex flex-wrap items-center gap-2">
                            <label htmlFor="upload-siklus-json" className="sr-only">Pilih berkas JSON siklus menu</label>
                            <input
                                id="upload-siklus-json"
                                type="file"
                                accept=".json,.txt"
                                onChange={(e) => uploadForm.setData('menuFile', e.target.files[0] || null)}
                                className="neu-input min-h-[44px] text-xs p-2"
                            />
                            <button
                                type="submit"
                                disabled={uploadForm.processing}
                                className="neu-cta-primary min-h-[44px] px-4 inline-flex items-center gap-1.5 text-xs font-semibold"
                            >
                                <IconUpload className="w-4 h-4" />
                                <span>{uploadForm.processing ? 'Memvalidasi siklus menu...' : 'Unggah berkas baru'}</span>
                            </button>
                        </form>
                    </div>
                </div>

                <div className="neu-card overflow-x-auto p-1">
                    <table className="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr className="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted-foreground)]">
                                <th className="px-4 py-3 font-semibold">ID</th>
                                <th className="px-4 py-3 font-semibold">Hari</th>
                                <th className="px-4 py-3 font-semibold">Diet</th>
                                <th className="px-4 py-3 font-semibold">Paket</th>
                                <th className="px-4 py-3 font-semibold">Energi</th>
                                <th className="px-4 py-3 font-semibold">Bahan</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[var(--color-border)]/70">
                            {paket.length > 0 ? (
                                paket.map((item) => (
                                    <tr key={item.id} className="hover:bg-zinc-50/90 transition-colors duration-150">
                                        <td className="px-4 py-2.5 font-mono text-xs tabular-nums">{item.id}</td>
                                        <td className="px-4 py-2.5 font-semibold tabular-nums">{item.hari}</td>
                                        <td className="px-4 py-2.5 font-diet text-base font-bold text-[var(--color-foreground)]">{item.kategori_diet}</td>
                                        <td className="px-4 py-2.5 font-semibold">{item.nama_paket}</td>
                                        <td className="px-4 py-2.5 tabular-nums">{item.energi_kkal} kkal</td>
                                        <td className="px-4 py-2.5 text-xs text-[var(--color-muted-foreground)]">{(item.bahan || []).join(', ')}</td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td colSpan={6} className="px-4 py-8 text-center text-sm text-[var(--color-muted-foreground)]">
                                        Tidak ada paket menu untuk hari yang dipilih. Pilih hari lain atau unggah berkas siklus menu baru.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}
