import { useEffect, useRef, useState } from 'react';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import { IconCheck, IconClose, IconPlus, IconSearch, IconUpload, StatusBadge } from '../Components/Icons';

const STATUS_TABS = [
    { key: 'all', label: 'Semua' },
    { key: 'waiting', label: 'Menunggu' },
    { key: 'approved', label: 'Disetujui' },
    { key: 'unclassified', label: 'Belum Klasifikasi' },
    { key: 'printed', label: 'Tercetak' },
];

export default function AntreanPasien({ rows, search: initialSearch, statusFilter = 'all', waitingValidationCount, readyEtiketCount }) {
    const { auth, flash } = usePage().props;
    const [search, setSearch] = useState(initialSearch || '');
    const [showPatientModal, setShowPatientModal] = useState(false);
    const [showImportModal, setShowImportModal] = useState(false);
    const [editingId, setEditingId] = useState(null);
    const noRmInputRef = useRef(null);

    const patientForm = useForm({
        no_rm: '',
        nama: '',
        usia: '',
        jenis_kelamin: 'P',
        kamar: '',
    });

    const importForm = useForm({
        csvFile: null,
    });

    useEffect(() => {
        if (showPatientModal) {
            setTimeout(() => noRmInputRef.current?.focus(), 20);
        }
    }, [showPatientModal]);

    useEffect(() => {
        const onKeyDown = (event) => {
            if (event.key === 'Escape') {
                setShowPatientModal(false);
                setShowImportModal(false);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    const handleSearchChange = (value) => {
        setSearch(value);
        router.get('/antrean', {
            ...(value ? { search: value } : {}),
            ...(statusFilter && statusFilter !== 'all' ? { status: statusFilter } : {}),
        }, {
            preserveState: true,
            replace: true,
        });
    };

    const handleStatusFilter = (nextStatus) => {
        router.get('/antrean', {
            ...(search ? { search: search } : {}),
            ...(nextStatus !== 'all' ? { status: nextStatus } : {}),
        }, {
            preserveState: true,
            replace: true,
        });
    };

    const openCreateModal = () => {
        setEditingId(null);
        patientForm.reset();
        patientForm.setData({ no_rm: '', nama: '', usia: '', jenis_kelamin: 'P', kamar: '' });
        patientForm.clearErrors();
        setShowPatientModal(true);
    };

    const openEditModal = (row) => {
        setEditingId(row.id);
        patientForm.setData({
            no_rm: row.no_rm,
            nama: row.nama,
            usia: String(row.usia),
            jenis_kelamin: row.jenis_kelamin,
            kamar: row.kamar,
        });
        patientForm.clearErrors();
        setShowPatientModal(true);
    };

    const submitPatient = (e) => {
        e.preventDefault();
        if (editingId) {
            patientForm.patch(`/antrean/pasien/${editingId}`, {
                onSuccess: () => setShowPatientModal(false),
            });
        } else {
            patientForm.post('/antrean/pasien', {
                onSuccess: () => setShowPatientModal(false),
            });
        }
    };

    const submitImport = (e) => {
        e.preventDefault();
        importForm.post('/antrean/impor', {
            forceFormData: true,
        });
    };

    return (
        <AppLayout title="Antrean Pasien" header="Antrean Pasien">
            <div className="space-y-5">
                {flash?.status && (
                    <div role="status" className="rounded-lg border border-emerald-200 bg-emerald-50/80 px-4 py-3 text-emerald-900 text-sm font-medium flex items-center gap-2">
                        <IconCheck className="w-4 h-4 text-emerald-700 shrink-0" />
                        <span>{flash.status}</span>
                    </div>
                )}

                <div className="neu-card px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
                    <div role="status" aria-atomic="true" className="flex flex-wrap items-center gap-2 text-xs font-medium">
                        <span className="inline-flex items-center rounded-md border border-amber-200 bg-amber-50/80 px-2.5 py-1 text-amber-900 tabular-nums">
                            {waitingValidationCount} menunggu validasi
                        </span>
                        <span className="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50/80 px-2.5 py-1 text-emerald-900 tabular-nums">
                            {readyEtiketCount} etiket siap cetak
                        </span>
                    </div>
                    <div className="flex flex-wrap items-center gap-2.5">
                        <label htmlFor="cari-pasien" className="sr-only">
                            Cari pasien
                        </label>
                        <div className="relative">
                            <IconSearch className="w-4 h-4 text-[var(--color-muted-foreground)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                id="cari-pasien"
                                type="search"
                                value={search}
                                onChange={(e) => handleSearchChange(e.target.value)}
                                placeholder="Cari nama, no. RM, kamar"
                                className="neu-input min-h-[44px] pl-10 pr-3.5 py-1.5 text-sm"
                            />
                        </div>
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="neu-cta-accent min-h-[44px] px-4 inline-flex items-center gap-1.5 text-sm font-semibold"
                        >
                            <IconPlus className="w-4 h-4" />
                            <span>Pasien</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                importForm.reset();
                                importForm.clearErrors();
                                setShowImportModal(true);
                            }}
                            className="neu-btn min-h-[44px] px-4 inline-flex items-center gap-1.5 text-[var(--color-foreground)] text-sm font-semibold"
                        >
                            <IconUpload className="w-4 h-4 text-[var(--color-primary)]" />
                            <span>Impor CSV</span>
                        </button>
                        <a
                            href={`/antrean/ekspor${search ? `?search=${encodeURIComponent(search)}` : ''}`}
                            className="neu-btn min-h-[44px] px-4 inline-flex items-center text-[var(--color-foreground)] text-sm font-semibold"
                        >
                            Ekspor CSV
                        </a>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status pasien">
                    {STATUS_TABS.map((tab) => {
                        const active = statusFilter === tab.key;
                        return (
                            <button
                                key={tab.key}
                                type="button"
                                aria-pressed={active}
                                onClick={() => handleStatusFilter(tab.key)}
                                className={`min-h-[38px] px-3.5 rounded-lg text-xs font-medium border transition-colors ${
                                    active
                                        ? 'bg-zinc-900 text-zinc-50 border-zinc-900'
                                        : 'bg-white text-zinc-600 border-[var(--color-border)] hover:bg-zinc-100 hover:text-zinc-950'
                                }`}
                            >
                                {tab.label}
                            </button>
                        );
                    })}
                </div>

                <div className="neu-card overflow-hidden">
                    <div className="overflow-x-auto">
                    <table className="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr className="bg-zinc-50/80 border-b border-[var(--color-border)] text-xs font-medium text-[var(--color-muted-foreground)]">
                                <th scope="col" className="px-4 py-3">Kamar</th>
                                <th scope="col" className="px-4 py-3">Pasien</th>
                                <th scope="col" className="px-4 py-3">No RM</th>
                                <th scope="col" className="px-4 py-3">Diagnosa</th>
                                <th scope="col" className="px-4 py-3">Status</th>
                                <th scope="col" className="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[var(--color-border)]">
                            {rows.length > 0 ? (
                                rows.map((row) => (
                                    <tr key={row.id} className="hover:bg-zinc-50/90 transition-colors duration-150">
                                        <td className="px-4 py-3 font-diet text-lg font-bold text-[var(--color-foreground)]">{row.kamar}</td>
                                        <td className="px-4 py-3 font-semibold text-[var(--color-foreground)]">
                                            {row.nama}{' '}
                                            <span className="text-xs font-normal text-[var(--color-muted-foreground)] tabular-nums">
                                                ({row.usia} th, {row.jenis_kelamin})
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs text-[var(--color-muted-foreground)] tabular-nums">{row.no_rm}</td>
                                        <td className="px-4 py-3 text-[var(--color-foreground)]">{row.diagnosa_medis || 'Belum dicatat'}</td>
                                        <td className="px-4 py-3">
                                            <StatusBadge code={row.status_code} label={row.status_label} />
                                        </td>
                                        <td className="px-4 py-3 text-right whitespace-nowrap">
                                            <div className="inline-flex items-center gap-2">
                                                <button
                                                    type="button"
                                                    onClick={() => openEditModal(row)}
                                                    className="neu-btn min-h-[44px] px-3.5 text-xs font-semibold text-[var(--color-foreground)]"
                                                >
                                                    Ubah
                                                </button>
                                                {auth?.user?.role === 'ahli_gizi' && (
                                                    <Link
                                                        href={`/lembar-pasien/${row.id}`}
                                                        className="neu-cta-primary min-h-[44px] inline-flex items-center px-3.5 text-xs font-semibold"
                                                    >
                                                        {row.status_code === 'approved' || row.status_code === 'printed' ? 'Lihat' : 'Proses'}
                                                    </Link>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td colSpan={6} className="px-4 py-10 text-center space-y-3">
                                        <p className="text-sm text-[var(--color-muted-foreground)]">
                                            {search
                                                ? `Tidak ada pasien yang cocok dengan pencarian "${search}".`
                                                : 'Belum ada pasien hari ini. Tambah pasien dari register untuk memulai asesmen gizi.'}
                                        </p>
                                        {!search && (
                                            <button
                                                type="button"
                                                onClick={openCreateModal}
                                                className="neu-cta-accent min-h-[44px] px-4 text-xs font-semibold"
                                            >
                                                + Tambah Pasien Pertama
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                    </div>
                </div>

                {showPatientModal && (
                    <div className="fixed inset-0 z-50 bg-zinc-950/40 backdrop-blur-[2px] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-pasien-title">
                        <div className="w-full max-w-md neu-card p-6 space-y-4 surface-focal">
                            <div className="flex items-center justify-between border-b border-[var(--color-border)] pb-3">
                                <h2 id="modal-pasien-title" className="font-heading text-lg font-bold">
                                    {editingId ? 'Ubah Pasien' : 'Tambah Pasien'}
                                </h2>
                                <button
                                    type="button"
                                    onClick={() => setShowPatientModal(false)}
                                    aria-label="Tutup dialog"
                                    className="neu-btn min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-[var(--color-foreground)]"
                                >
                                    <IconClose className="w-4 h-4" />
                                </button>
                            </div>

                            <form onSubmit={submitPatient} className="space-y-3">
                                <div>
                                    <label htmlFor="input-no-rm" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">No. RM</label>
                                    <input
                                        ref={noRmInputRef}
                                        id="input-no-rm"
                                        type="text"
                                        value={patientForm.data.no_rm}
                                        onChange={(e) => patientForm.setData('no_rm', e.target.value)}
                                        placeholder="Contoh: RM-2026-001"
                                        className="neu-input w-full min-h-[44px] px-3.5 py-2 text-sm"
                                    />
                                    {patientForm.errors.no_rm && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{patientForm.errors.no_rm}</p>}
                                </div>
                                <div>
                                    <label htmlFor="input-nama" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Nama Lengkap</label>
                                    <input
                                        id="input-nama"
                                        type="text"
                                        value={patientForm.data.nama}
                                        onChange={(e) => patientForm.setData('nama', e.target.value)}
                                        placeholder="Nama lengkap pasien"
                                        className="neu-input w-full min-h-[44px] px-3.5 py-2 text-sm"
                                    />
                                    {patientForm.errors.nama && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{patientForm.errors.nama}</p>}
                                </div>
                                <div className="grid grid-cols-2 gap-3">
                                    <div>
                                        <label htmlFor="input-usia" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Usia (tahun)</label>
                                        <input
                                            id="input-usia"
                                            type="number"
                                            min="0"
                                            max="130"
                                            value={patientForm.data.usia}
                                            onChange={(e) => patientForm.setData('usia', e.target.value)}
                                            className="neu-input w-full min-h-[44px] px-3.5 py-2 text-sm"
                                        />
                                        {patientForm.errors.usia && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{patientForm.errors.usia}</p>}
                                    </div>
                                    <div>
                                        <label htmlFor="input-jk" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Jenis Kelamin</label>
                                        <select
                                            id="input-jk"
                                            value={patientForm.data.jenis_kelamin}
                                            onChange={(e) => patientForm.setData('jenis_kelamin', e.target.value)}
                                            className="neu-input w-full min-h-[44px] px-3.5 py-2 text-sm"
                                        >
                                            <option value="P">P (Perempuan)</option>
                                            <option value="L">L (Laki-laki)</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label htmlFor="input-kamar" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Kamar / Bangsal</label>
                                    <input
                                        id="input-kamar"
                                        type="text"
                                        value={patientForm.data.kamar}
                                        onChange={(e) => patientForm.setData('kamar', e.target.value)}
                                        placeholder="Contoh: Melati 3A"
                                        className="neu-input w-full min-h-[44px] px-3.5 py-2 text-sm"
                                    />
                                    {patientForm.errors.kamar && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{patientForm.errors.kamar}</p>}
                                </div>
                                <div className="flex justify-end gap-2.5 pt-2">
                                    <button type="button" onClick={() => setShowPatientModal(false)} className="neu-btn min-h-[44px] px-4 text-sm font-semibold">
                                        Batal
                                    </button>
                                    <button type="submit" disabled={patientForm.processing} className="neu-cta-accent min-h-[44px] px-4 text-sm font-semibold">
                                        {patientForm.processing ? 'Menyimpan...' : 'Simpan Pasien'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                )}

                {showImportModal && (
                    <div className="fixed inset-0 z-50 bg-zinc-950/40 backdrop-blur-[2px] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-impor-title">
                        <div className="w-full max-w-lg neu-card p-6 space-y-4 surface-focal">
                            <div className="flex items-center justify-between border-b border-[var(--color-border)] pb-3">
                                <h2 id="modal-impor-title" className="font-heading text-lg font-bold">Impor CSV Register Gizi (SIMPUS/RME)</h2>
                                <button
                                    type="button"
                                    onClick={() => setShowImportModal(false)}
                                    aria-label="Tutup dialog impor"
                                    className="neu-btn min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-[var(--color-foreground)]"
                                >
                                    <IconClose className="w-4 h-4" />
                                </button>
                            </div>
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <p className="text-xs text-[var(--color-muted-foreground)]">
                                    Kolom wajib CSV: <code className="text-[var(--color-foreground)]">no_rm, nama, usia, jenis_kelamin, kamar, diagnosa_medis, tanggal</code>.
                                </p>
                                <a
                                    href="/antrean/template-csv"
                                    className="text-xs font-semibold underline text-[var(--color-primary)]"
                                >
                                    Unduh Template CSV
                                </a>
                            </div>
                            <form onSubmit={submitImport} className="space-y-3">
                                <div>
                                    <label htmlFor="input-csv-file" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Berkas CSV</label>
                                    <input
                                        id="input-csv-file"
                                        type="file"
                                        accept=".csv,.txt"
                                        onChange={(e) => importForm.setData('csvFile', e.target.files[0] || null)}
                                        className="neu-input w-full min-h-[44px] text-sm p-2"
                                    />
                                    {importForm.errors.csvFile && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{importForm.errors.csvFile}</p>}
                                </div>
                                <div className="flex justify-end gap-2.5">
                                    <button type="button" onClick={() => setShowImportModal(false)} className="neu-btn min-h-[44px] px-4 text-sm font-semibold">
                                        Tutup
                                    </button>
                                    <button type="submit" disabled={importForm.processing} className="neu-cta-accent min-h-[44px] px-4 text-sm font-semibold">
                                        {importForm.processing ? 'Mengimpor berkas CSV...' : 'Unggah dan Impor'}
                                    </button>
                                </div>
                            </form>

                            {flash?.importSummary && (
                                <div className="neu-inset p-3.5 text-xs space-y-2">
                                    <div className="font-semibold">
                                        Berhasil diimpor: {flash.importSummary.imported_count} baris · Ditolak: {flash.importSummary.rejected_count} baris
                                    </div>
                                    {flash.importSummary.rejected_rows?.length > 0 && (
                                        <ul className="list-disc list-inside text-[var(--color-destructive)] space-y-0.5">
                                            {flash.importSummary.rejected_rows.map((err, idx) => (
                                                <li key={idx}>Baris {err.baris}: {err.alasan}</li>
                                            ))}
                                        </ul>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
