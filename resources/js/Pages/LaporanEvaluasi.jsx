import { useState } from 'react';
import { useForm, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import { IconCheck } from '../Components/Icons';

const TABS = [
    { key: '5-fold', label: '5-fold' },
    { key: '10-fold', label: '10-fold' },
    { key: 'blind-test', label: 'Blind test' },
    { key: 'black-box', label: 'Black-box' },
];

export default function LaporanEvaluasi({ summary, dietOptions, mlHealth }) {
    const { flash } = usePage().props;
    const [activeTab, setActiveTab] = useState('5-fold');

    const form = useForm({
        sample_id: '',
        system_diet: dietOptions[0] || 'DM + R. Garam',
        expert_diet: dietOptions[0] || 'DM + R. Garam',
        note: '',
    });

    const submitBlindTest = (e) => {
        e.preventDefault();
        form.post('/evaluasi/blind-test', {
            preserveScroll: true,
            onSuccess: () => form.reset('sample_id', 'note'),
        });
    };

    const foldData = activeTab === '10-fold' ? summary?.cv_10_fold : summary?.cv_5_fold;

    return (
        <AppLayout title="Evaluasi dan Laporan" header="Evaluasi dan Laporan">
            <div className="space-y-5">
                <div className="neu-card px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div className="font-heading text-sm font-bold text-[var(--color-foreground)]">
                            Evaluasi Model C4.5 dan Validasi Sistem
                        </div>
                        <div className="text-xs text-[var(--color-muted-foreground)] mt-0.5 flex flex-wrap items-center gap-2">
                            <span>{summary?.baseline_note || 'Hasil latih awal CV: 98,3% (bukan akurasi final)'}</span>
                            {mlHealth && (
                                <span className={`inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-[11px] font-medium ${
                                    mlHealth.online
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                        : 'border-amber-200 bg-amber-50 text-amber-800'
                                }`}>
                                    <span className={`w-1.5 h-1.5 rounded-full ${mlHealth.online ? 'bg-emerald-600' : 'bg-amber-600'}`} aria-hidden="true" />
                                    {mlHealth.online ? `ML Online (${mlHealth.latency_ms} ms)` : 'ML Offline'}
                                </span>
                            )}
                        </div>
                    </div>
                    <div role="tablist" aria-label="Tab evaluasi model" className="flex flex-wrap gap-2">
                        {TABS.map((t) => (
                            <button
                                key={t.key}
                                type="button"
                                role="tab"
                                aria-selected={activeTab === t.key}
                                aria-pressed={activeTab === t.key}
                                onClick={() => setActiveTab(t.key)}
                                className={`neu-btn min-h-[44px] px-4 text-xs font-semibold ${
                                    activeTab === t.key
                                        ? 'text-[var(--color-primary)] font-bold'
                                        : 'text-[var(--color-foreground)]'
                                }`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </div>
                </div>

                {flash?.status && (
                    <div role="status" className="neu-card p-3.5 text-emerald-900 text-sm font-semibold flex items-center gap-2">
                        <IconCheck className="w-4 h-4 text-[var(--color-accent)] shrink-0" />
                        <span>{flash.status}</span>
                    </div>
                )}

                {(activeTab === '5-fold' || activeTab === '10-fold') &&
                    (foldData ? (
                        <div className="neu-card p-5 space-y-5">
                            <div className="flex flex-wrap gap-3 text-sm">
                                <span className="neu-inset px-3.5 py-1.5 tabular-nums">
                                    <strong>Fold:</strong> {foldData.folds}-fold stratified
                                </span>
                                <span className="neu-inset px-3.5 py-1.5 text-[var(--color-accent)] tabular-nums">
                                    <strong>Akurasi CV:</strong> {foldData.accuracy_percent}% ({foldData.correct_predictions}/{foldData.total_samples})
                                </span>
                                <span className="neu-inset px-3.5 py-1.5 tabular-nums">
                                    <strong>Sampel latih (18 sampai 60 th):</strong> {foldData.train_subset_rows} / {foldData.total_dataset_rows}
                                </span>
                                <span className="neu-inset px-3.5 py-1.5 tabular-nums">
                                    <strong>Seed:</strong> {foldData.seed}
                                </span>
                            </div>

                            <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                                <div>
                                    <h2 className="text-xs font-bold uppercase text-[var(--color-muted-foreground)] mb-2">Metrik Per Kelas</h2>
                                    <div className="overflow-x-auto neu-inset p-1">
                                        <table className="w-full text-xs text-left border-collapse">
                                            <thead className="border-b border-[var(--color-border)]">
                                                <tr>
                                                    <th className="px-3 py-2 font-semibold">Kelas Diet</th>
                                                    <th className="px-3 py-2 font-semibold">Support</th>
                                                    <th className="px-3 py-2 font-semibold">Precision</th>
                                                    <th className="px-3 py-2 font-semibold">Recall</th>
                                                    <th className="px-3 py-2 font-semibold">F1</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-[var(--color-border)]/70">
                                                {Object.entries(foldData.per_class || {}).map(([cls, m]) => (
                                                    <tr key={cls}>
                                                        <td className="px-3 py-2 font-semibold">{cls}</td>
                                                        <td className="px-3 py-2 tabular-nums">{m.support}</td>
                                                        <td className="px-3 py-2 tabular-nums">{m.precision}</td>
                                                        <td className="px-3 py-2 tabular-nums">{m.recall}</td>
                                                        <td className="px-3 py-2">
                                                            <div className="flex items-center gap-2">
                                                                <div className="w-16 h-2.5 rounded-full neu-inset overflow-hidden shrink-0" aria-hidden="true">
                                                                    <div
                                                                        className="h-full bg-[var(--color-accent)] rounded-full"
                                                                        style={{ width: `${Math.round((Number(m.f1_score) || 0) * 100)}%` }}
                                                                    />
                                                                </div>
                                                                <span className="font-semibold tabular-nums">{m.f1_score}</span>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div>
                                    <h2 className="text-xs font-bold uppercase text-[var(--color-muted-foreground)] mb-2">Confusion Matrix</h2>
                                    <div className="overflow-x-auto neu-inset p-1">
                                        <table className="w-full text-[11px] text-center border-collapse">
                                            <thead className="border-b border-[var(--color-border)]">
                                                <tr>
                                                    <th className="px-2 py-1.5 text-left">Aktual / Pred</th>
                                                    {(foldData.labels || []).map((lbl) => (
                                                        <th key={lbl} className="px-2 py-1.5">{lbl}</th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-[var(--color-border)]/70">
                                                {(foldData.confusion_matrix || []).map((row, rIdx) => (
                                                    <tr key={rIdx}>
                                                        <td className="px-2 py-1.5 text-left font-semibold">{foldData.labels?.[rIdx]}</td>
                                                        {row.map((val, cIdx) => (
                                                            <td
                                                                key={cIdx}
                                                                className={`px-2 py-1.5 tabular-nums ${
                                                                    val > 0 && rIdx === cIdx
                                                                        ? 'bg-emerald-100/80 text-emerald-950 font-bold'
                                                                        : val > 0
                                                                        ? 'bg-red-100/80 text-red-900 font-bold'
                                                                        : ''
                                                                }`}
                                                            >
                                                                {val}
                                                            </td>
                                                        ))}
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    ) : (
                        <div className="neu-card p-6 text-sm text-[var(--color-muted-foreground)]">
                            Data evaluasi cross-validation belum tersedia.
                        </div>
                    ))}

                {activeTab === 'blind-test' && (
                    <div className="neu-card p-5 space-y-4">
                        <div className="text-sm font-semibold tabular-nums">
                            Blind Test Ahli Gizi (30 sampai 50 sampel baru): {summary?.blind_test?.total || 0} sampel tercatat
                            {summary?.blind_test?.agreement_percent !== null && summary?.blind_test?.agreement_percent !== undefined && (
                                <> · Kesesuaian: {summary.blind_test.agreement_percent}%</>
                            )}
                        </div>

                        <form onSubmit={submitBlindTest} className="grid grid-cols-1 sm:grid-cols-5 gap-2.5 items-end text-xs">
                            <div>
                                <label htmlFor="bt-sample-id" className="block font-semibold text-[var(--color-foreground)] mb-1">ID Sampel</label>
                                <input
                                    id="bt-sample-id"
                                    type="text"
                                    value={form.data.sample_id}
                                    onChange={(e) => form.setData('sample_id', e.target.value)}
                                    placeholder="Contoh: BT-001"
                                    className="neu-input w-full min-h-[44px] px-3 py-1.5"
                                />
                                {form.errors.sample_id && <p className="text-[var(--color-destructive)] font-semibold mt-0.5">{form.errors.sample_id}</p>}
                            </div>
                            <div>
                                <label htmlFor="bt-system-diet" className="block font-semibold text-[var(--color-foreground)] mb-1">Hasil Sistem</label>
                                <select
                                    id="bt-system-diet"
                                    value={form.data.system_diet}
                                    onChange={(e) => form.setData('system_diet', e.target.value)}
                                    className="neu-input w-full min-h-[44px] px-3 py-1.5"
                                >
                                    {dietOptions.map((opt) => (
                                        <option key={opt} value={opt}>{opt}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="bt-expert-diet" className="block font-semibold text-[var(--color-foreground)] mb-1">Keputusan Ahli Gizi</label>
                                <select
                                    id="bt-expert-diet"
                                    value={form.data.expert_diet}
                                    onChange={(e) => form.setData('expert_diet', e.target.value)}
                                    className="neu-input w-full min-h-[44px] px-3 py-1.5"
                                >
                                    {dietOptions.map((opt) => (
                                        <option key={opt} value={opt}>{opt}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="bt-note" className="block font-semibold text-[var(--color-foreground)] mb-1">Catatan</label>
                                <input
                                    id="bt-note"
                                    type="text"
                                    value={form.data.note}
                                    onChange={(e) => form.setData('note', e.target.value)}
                                    placeholder="Opsional"
                                    className="neu-input w-full min-h-[44px] px-3 py-1.5"
                                />
                            </div>
                            <button type="submit" disabled={form.processing} className="neu-cta-accent min-h-[44px] px-3 font-semibold">
                                {form.processing ? 'Menyimpan...' : 'Catat Sampel'}
                            </button>
                        </form>

                        <div className="overflow-x-auto neu-inset p-1">
                            <table className="w-full text-xs text-left border-collapse">
                                <thead className="border-b border-[var(--color-border)]">
                                    <tr>
                                        <th className="px-3 py-2 font-semibold">Sampel</th>
                                        <th className="px-3 py-2 font-semibold">Hasil Sistem</th>
                                        <th className="px-3 py-2 font-semibold">Keputusan Ahli Gizi</th>
                                        <th className="px-3 py-2 font-semibold">Sesuai</th>
                                        <th className="px-3 py-2 font-semibold">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[var(--color-border)]/70">
                                    {(summary?.blind_test?.samples || []).length > 0 ? (
                                        summary.blind_test.samples.map((s, idx) => (
                                            <tr key={idx}>
                                                <td className="px-3 py-2 font-mono">{s.sample_id}</td>
                                                <td className="px-3 py-2">{s.system_diet}</td>
                                                <td className="px-3 py-2">{s.expert_diet}</td>
                                                <td className={`px-3 py-2 font-semibold ${s.agreed ? 'text-[var(--color-accent)]' : 'text-[var(--color-destructive)]'}`}>
                                                    {s.agreed ? 'Sesuai' : 'Berbeda'}
                                                </td>
                                                <td className="px-3 py-2">{s.note || '-'}</td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td colSpan={5} className="px-3 py-5 text-center text-[var(--color-muted-foreground)]">
                                                Belum ada sampel blind test. Gunakan formulir di atas untuk mencatat sampel uji baru.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {activeTab === 'black-box' && (
                    <div className="neu-card p-5">
                        <h2 className="text-sm font-bold mb-3">Rekap Pengujian Black-Box 7 Modul</h2>
                        <div className="overflow-x-auto neu-inset p-1">
                            <table className="w-full text-xs text-left border-collapse">
                                <thead className="border-b border-[var(--color-border)]">
                                    <tr>
                                        <th className="px-3 py-2 font-semibold">Modul</th>
                                        <th className="px-3 py-2 font-semibold">Nama Modul</th>
                                        <th className="px-3 py-2 font-semibold">Total Uji</th>
                                        <th className="px-3 py-2 font-semibold">Lulus</th>
                                        <th className="px-3 py-2 font-semibold">Gagal</th>
                                        <th className="px-3 py-2 font-semibold">Tanggal Uji</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[var(--color-border)]/70">
                                    {(summary?.blackbox_rekap || []).length > 0 ? (
                                        summary.blackbox_rekap.map((bb) => (
                                            <tr key={bb.modul_no}>
                                                <td className="px-3 py-2 font-semibold">Modul {bb.modul_no}</td>
                                                <td className="px-3 py-2">{bb.nama_modul}</td>
                                                <td className="px-3 py-2 tabular-nums">{bb.total_uji}</td>
                                                <td className="px-3 py-2 font-semibold text-[var(--color-accent)] tabular-nums">{bb.lulus}</td>
                                                <td className={`px-3 py-2 font-semibold tabular-nums ${bb.gagal > 0 ? 'text-[var(--color-destructive)]' : ''}`}>{bb.gagal}</td>
                                                <td className="px-3 py-2 tabular-nums">{bb.tanggal_uji}</td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td colSpan={6} className="px-3 py-5 text-center text-[var(--color-muted-foreground)]">Belum ada rekap black-box.</td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
