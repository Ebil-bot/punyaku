import { useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import { IconAlert, IconCheck, IconClose, IconPlus, IconPrinter } from '../Components/Icons';

export default function LembarPasien({ patients, activePasien, patientHistory = [], mlHealth, dietOptions, diagnosaBaku, today }) {
    const { flash, errors } = usePage().props;
    const latest = activePasien?.latest_record;

    const [recordId, setRecordId] = useState(latest?.id || null);
    const [tanggal, setTanggal] = useState(latest?.tanggal || today);
    const [kelompokUmur, setKelompokUmur] = useState(latest?.kelompok_umur || activePasien?.default_kelompok_umur || '35–55');
    const [jenisKelamin, setJenisKelamin] = useState(latest?.jenis_kelamin || activePasien?.jenis_kelamin || 'P');
    const [diagnosaMedis, setDiagnosaMedis] = useState(latest?.diagnosa_medis || '');

    const [predictedDiet, setPredictedDiet] = useState(latest?.hasil_klasifikasi_diet || null);
    const [rulePath, setRulePath] = useState([]);
    const [processingMs, setProcessingMs] = useState(null);
    const [mlError, setMlError] = useState(null);
    const [dietFinal, setDietFinal] = useState(latest?.hasil_klasifikasi_diet || '');
    const [showOverrideBox, setShowOverrideBox] = useState(false);
    const [alasanPerubahan, setAlasanPerubahan] = useState('');

    // Transient Stage 2 inputs: never persisted to the 5 ERD tables.
    const [beratKg, setBeratKg] = useState('58');
    const [tinggiCm, setTinggiCm] = useState('160');
    const [af, setAf] = useState('1.2');
    const [sf, setSf] = useState('1.0');
    const [alergenInput, setAlergenInput] = useState('');
    const [alergenList, setAlergenList] = useState([]);

    const [stage2, setStage2] = useState(null);
    const [selectedMenuId, setSelectedMenuId] = useState(0);
    const [customMenuName, setCustomMenuName] = useState('');
    const [createdEtiketId, setCreatedEtiketId] = useState(null);
    const [busyAction, setBusyAction] = useState(null);

    useEffect(() => {
        const rec = activePasien?.latest_record;
        setRecordId(rec?.id || null);
        setTanggal(rec?.tanggal || today);
        setKelompokUmur(rec?.kelompok_umur || activePasien?.default_kelompok_umur || '35–55');
        setJenisKelamin(rec?.jenis_kelamin || activePasien?.jenis_kelamin || 'P');
        setDiagnosaMedis(rec?.diagnosa_medis || '');
        setPredictedDiet(rec?.hasil_klasifikasi_diet || null);
        setDietFinal(rec?.hasil_klasifikasi_diet || '');
        setRulePath([]);
        setProcessingMs(null);
        setMlError(null);
        setShowOverrideBox(false);
        setAlasanPerubahan('');
        setStage2(null);
        setSelectedMenuId(0);
        setCustomMenuName('');
        setCreatedEtiketId(null);
    }, [activePasien?.id]);

    useEffect(() => {
        if (flash?.classificationResult) {
            const c = flash.classificationResult;
            setRecordId(c.record_id);
            setPredictedDiet(c.predicted_diet_class);
            setDietFinal(c.predicted_diet_class);
            setRulePath(c.rule_path || []);
            setProcessingMs(c.processing_ms);
            setMlError(null);
            setShowOverrideBox(false);
        }
        if (flash?.mlError) {
            setMlError(flash.mlError);
            setShowOverrideBox(true);
        }
        if (flash?.stage2Result) {
            const s2 = flash.stage2Result;
            setStage2(s2);
            if (s2.recommended_menus?.length > 0) {
                setSelectedMenuId(s2.recommended_menus[0].menu_id);
            } else {
                setSelectedMenuId(0);
            }
        }
        if (flash?.createdEtiketId) {
            setCreatedEtiketId(flash.createdEtiketId);
        }
    }, [flash]);

    const addAllergen = () => {
        const cleaned = alergenInput.trim().toLowerCase();
        if (cleaned && !alergenList.includes(cleaned)) {
            setAlergenList([...alergenList, cleaned]);
        }
        setAlergenInput('');
    };

    const removeAllergen = (idx) => {
        setAlergenList(alergenList.filter((_, i) => i !== idx));
    };

    const postAction = (actionKey, url, payload) => {
        setBusyAction(actionKey);
        router.post(url, payload, {
            preserveScroll: true,
            onFinish: () => setBusyAction(null),
        });
    };

    const saveRegister = () => {
        if (!activePasien) return;
        postAction('register', `/lembar-pasien/${activePasien.id}/register`, {
            record_id: recordId,
            tanggal,
            kelompok_umur: kelompokUmur,
            jenis_kelamin: jenisKelamin,
            diagnosa_medis: diagnosaMedis,
        });
    };

    const runClassification = () => {
        if (!activePasien) return;
        postAction('classify', `/lembar-pasien/${activePasien.id}/klasifikasi`, {
            record_id: recordId,
            tanggal,
            kelompok_umur: kelompokUmur,
            jenis_kelamin: jenisKelamin,
            diagnosa_medis: diagnosaMedis,
            berat_badan_kg: beratKg,
            tinggi_badan_cm: tinggiCm,
            faktor_aktivitas: af,
            faktor_stres: sf,
            alergen: alergenList,
        });
    };

    const runStage2 = (overrideDiet) => {
        if (!activePasien) return;
        const targetDiet = overrideDiet || dietFinal;
        if (!targetDiet) return;
        postAction('stage2', `/lembar-pasien/${activePasien.id}/saring-menu`, {
            diet_final: targetDiet,
            tanggal,
            berat_badan_kg: beratKg,
            tinggi_badan_cm: tinggiCm,
            faktor_aktivitas: af,
            faktor_stres: sf,
            alergen: alergenList,
        });
    };

    const savePrescription = () => {
        if (!activePasien) return;
        postAction('validate', `/lembar-pasien/${activePasien.id}/validasi`, {
            record_id: recordId,
            tanggal,
            kelompok_umur: kelompokUmur,
            jenis_kelamin: jenisKelamin,
            diagnosa_medis: diagnosaMedis,
            diet_final: dietFinal,
            menu_id: selectedMenuId,
            alasan_perubahan: alasanPerubahan,
            custom_menu_name: customMenuName,
        });
    };

    const selectedMenu = stage2?.recommended_menus?.find((m) => Number(m.menu_id) === Number(selectedMenuId)) || null;
    const activeDietOption = dietOptions.find((d) => d.value === dietFinal);
    const ribbonClass = activeDietOption ? activeDietOption.tokens.pattern : 'bg-[var(--color-border)]';

    return (
        <AppLayout title="Lembar Pasien" header="Lembar Pasien">
            <div className="grid grid-cols-1 xl:grid-cols-12 gap-5">
                <aside className="xl:col-span-3 neu-card p-3.5 space-y-2 self-start">
                    <div className="text-xs font-bold uppercase tracking-wide text-[var(--color-muted-foreground)] px-2 pt-1">
                        Antrean Pasien
                    </div>
                    <div className="space-y-1.5 max-h-[65vh] overflow-y-auto pr-1">
                        {patients.length > 0 ? (
                            patients.map((p) => (
                                <Link
                                    key={p.id}
                                    href={`/lembar-pasien/${p.id}`}
                                    className={`block min-h-[48px] px-3.5 py-2.5 rounded-[14px] transition-all duration-150 ${
                                        activePasien?.id === p.id
                                            ? 'neu-inset font-bold border-l-4 border-[var(--color-primary)]'
                                            : 'hover:bg-zinc-100/80'
                                    }`}
                                >
                                    <div className="font-diet text-sm text-[var(--color-muted-foreground)]">{p.kamar}</div>
                                    <div className="text-sm flex items-center justify-between gap-2 text-[var(--color-foreground)]">
                                        <span className="truncate">{p.nama}</span>
                                        <span
                                            className={`w-2 h-2 rounded-full shrink-0 ${p.has_diet ? 'bg-amber-600' : 'bg-slate-400'}`}
                                            aria-label={p.has_diet ? 'Sudah diklasifikasi' : 'Belum diklasifikasi'}
                                        />
                                    </div>
                                </Link>
                            ))
                        ) : (
                            <div className="p-3 text-xs text-[var(--color-muted-foreground)]">Belum ada pasien di antrean.</div>
                        )}
                    </div>
                </aside>

                <section className="xl:col-span-6 space-y-5">
                    {!activePasien ? (
                        <div className="neu-card p-8 text-center space-y-3">
                            <p className="text-sm text-[var(--color-muted-foreground)]">Belum ada pasien yang dipilih untuk asesmen gizi.</p>
                            <Link href="/antrean" className="neu-cta-primary min-h-[44px] inline-flex items-center px-4 text-sm font-semibold">
                                Buka Antrean Pasien
                            </Link>
                        </div>
                    ) : (
                        <>
                            <div className="neu-card px-5 py-3.5 flex flex-wrap items-baseline justify-between gap-2">
                                <div className="font-heading font-bold text-base text-[var(--color-foreground)]">
                                    {activePasien.nama} · <span className="font-mono text-sm text-[var(--color-muted-foreground)]">{activePasien.no_rm}</span>
                                </div>
                                <div className="flex flex-col items-end gap-1">
                                    <div className="font-diet text-lg font-bold text-[var(--color-primary)]">{activePasien.kamar}</div>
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

                            {flash?.status && (
                                <div role="status" className="neu-card p-3.5 text-emerald-900 text-sm font-semibold flex items-center gap-2">
                                    <IconCheck className="w-4 h-4 text-[var(--color-accent)] shrink-0" />
                                    <span>{flash.status}</span>
                                </div>
                            )}

                            <div className="neu-card p-5 space-y-4">
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                                        <span className="w-7 h-7 neu-inset text-[var(--color-primary)] text-xs font-bold inline-flex items-center justify-center">1</span>
                                        <span>Register Gizi</span>
                                    </h2>
                                    <button
                                        type="button"
                                        onClick={saveRegister}
                                        disabled={busyAction === 'register'}
                                        className="neu-btn min-h-[44px] px-4 text-xs font-semibold text-[var(--color-foreground)]"
                                    >
                                        {busyAction === 'register' ? 'Menyimpan...' : 'Simpan Register'}
                                    </button>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                                    <div>
                                        <label htmlFor="reg-tanggal" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Tanggal</label>
                                        <input id="reg-tanggal" type="date" value={tanggal} onChange={(e) => setTanggal(e.target.value)} className="neu-input w-full min-h-[44px] px-3 py-1.5" />
                                    </div>
                                    <div>
                                        <label htmlFor="reg-kelompok-umur" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Kelompok umur</label>
                                        <select id="reg-kelompok-umur" value={kelompokUmur} onChange={(e) => setKelompokUmur(e.target.value)} className="neu-input w-full min-h-[44px] px-3 py-1.5">
                                            <option value="<35">&lt;35</option>
                                            <option value="35–55">35–55</option>
                                            <option value=">55">&gt;55</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label htmlFor="reg-jk" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Jenis kelamin</label>
                                        <select id="reg-jk" value={jenisKelamin} onChange={(e) => setJenisKelamin(e.target.value)} className="neu-input w-full min-h-[44px] px-3 py-1.5">
                                            <option value="P">P (Perempuan)</option>
                                            <option value="L">L (Laki-laki)</option>
                                        </select>
                                    </div>
                                </div>

                                <div className="text-sm">
                                    <label htmlFor="reg-diagnosa" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Diagnosa Medis (baku atau kombinasi)</label>
                                    <input
                                        id="reg-diagnosa"
                                        type="text"
                                        list="diagnosa-baku-list"
                                        value={diagnosaMedis}
                                        onChange={(e) => setDiagnosaMedis(e.target.value)}
                                        placeholder="Contoh: DM + HT, Gastritis, GEA, Obs. Febris"
                                        className="neu-input w-full min-h-[44px] px-3.5 py-1.5"
                                    />
                                    <datalist id="diagnosa-baku-list">
                                        {diagnosaBaku.map((d) => (
                                            <option key={d} value={d} />
                                        ))}
                                    </datalist>
                                    {errors?.diagnosa_medis && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{errors.diagnosa_medis}</p>}
                                </div>
                            </div>

                            <div className="neu-card p-5 space-y-4">
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                                        <span className="w-7 h-7 neu-inset text-[var(--color-primary)] text-xs font-bold inline-flex items-center justify-center">2</span>
                                        <span>Diet (C4.5)</span>
                                    </h2>
                                    <button
                                        type="button"
                                        onClick={runClassification}
                                        disabled={busyAction === 'classify'}
                                        className="neu-cta-primary min-h-[44px] px-4 text-xs font-semibold"
                                    >
                                        {busyAction === 'classify' ? 'Menjalankan C4.5...' : 'Tentukan diet'}
                                    </button>
                                </div>

                                {mlError && (
                                    <div role="alert" className="p-3.5 rounded-xl border border-red-200 bg-red-50 text-[var(--color-destructive)] text-xs font-semibold flex items-start gap-2">
                                        <IconAlert className="w-4 h-4 shrink-0 mt-0.5" />
                                        <span>{mlError}</span>
                                    </div>
                                )}

                                {predictedDiet && (
                                    <div className="neu-inset p-4 space-y-2.5">
                                        <div className="flex flex-wrap items-baseline justify-between gap-2">
                                            <div>
                                                <span className="font-diet text-2xl font-bold text-[var(--color-foreground)]">{predictedDiet.toUpperCase()}</span>{' '}
                                                <span className="text-xs text-[var(--color-muted-foreground)]">(rekomendasi sistem)</span>
                                            </div>
                                            {processingMs !== null && (
                                                <span className="text-xs font-semibold text-[var(--color-accent)] tabular-nums">
                                                    Selesai {(processingMs / 1000).toFixed(2).replace('.', ',')} dtk ({processingMs} ms)
                                                </span>
                                            )}
                                        </div>
                                        {rulePath.length > 0 && (
                                            <div className="text-xs text-[var(--color-foreground)]">
                                                Jalur aturan: {rulePath.join(' lalu ')}, maka <strong>{predictedDiet}</strong>
                                            </div>
                                        )}
                                        <div className="flex flex-wrap gap-2.5 pt-1">
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setDietFinal(predictedDiet);
                                                    setShowOverrideBox(false);
                                                    setAlasanPerubahan('');
                                                    runStage2(predictedDiet);
                                                }}
                                                className="neu-cta-accent min-h-[44px] px-4 text-xs font-semibold"
                                            >
                                                Setujui diet
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setShowOverrideBox((prev) => !prev)}
                                                className="neu-btn min-h-[44px] px-4 text-xs font-semibold text-[var(--color-foreground)]"
                                            >
                                                Ubah diet
                                            </button>
                                        </div>
                                    </div>
                                )}

                                {(showOverrideBox || (dietFinal && predictedDiet && dietFinal !== predictedDiet)) && (
                                    <div className="neu-inset p-4 space-y-3 text-sm">
                                        <div>
                                            <label htmlFor="diet-final-select" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Pilih Diet Final (Daftar Sah)</label>
                                            <select
                                                id="diet-final-select"
                                                value={dietFinal}
                                                onChange={(e) => setDietFinal(e.target.value)}
                                                className="neu-input w-full min-h-[44px] px-3 py-1.5"
                                            >
                                                <option value="">Pilih Kelas Diet</option>
                                                {dietOptions.map((opt) => (
                                                    <option key={opt.value} value={opt.value}>{opt.value}</option>
                                                ))}
                                            </select>
                                            {errors?.diet_final && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{errors.diet_final}</p>}
                                        </div>
                                        <div>
                                            <label htmlFor="alasan-perubahan" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Catatan / Alasan Perubahan Pakar</label>
                                            <input
                                                id="alasan-perubahan"
                                                type="text"
                                                value={alasanPerubahan}
                                                onChange={(e) => setAlasanPerubahan(e.target.value)}
                                                placeholder="Wajib diisi bila mengubah rekomendasi model"
                                                className="neu-input w-full min-h-[44px] px-3.5 py-1.5"
                                            />
                                            {errors?.alasan_perubahan && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{errors.alasan_perubahan}</p>}
                                        </div>
                                    </div>
                                )}
                            </div>

                            <div className="neu-card p-5 space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                                            <span className="w-7 h-7 neu-inset text-[var(--color-primary)] text-xs font-bold inline-flex items-center justify-center">3</span>
                                            <span>Menu (Lapis 2)</span>
                                        </h2>
                                        <p className="text-xs text-[var(--color-muted-foreground)] mt-1">Parameter sementara (BB, TB, AF, SF, alergen tidak disimpan ke tabel).</p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => runStage2()}
                                        disabled={busyAction === 'stage2' || !dietFinal}
                                        className="neu-btn min-h-[44px] px-4 text-[var(--color-primary)] text-xs font-semibold"
                                    >
                                        {busyAction === 'stage2' ? 'Menyaring siklus menu...' : 'Saring Menu'}
                                    </button>
                                </div>

                                <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                    <div>
                                        <label htmlFor="l2-bb" className="block font-semibold text-[var(--color-foreground)] mb-1">BB (kg)</label>
                                        <input id="l2-bb" type="number" step="0.1" value={beratKg} onChange={(e) => setBeratKg(e.target.value)} className="neu-input w-full min-h-[44px] px-3 py-1.5 tabular-nums" />
                                    </div>
                                    <div>
                                        <label htmlFor="l2-tb" className="block font-semibold text-[var(--color-foreground)] mb-1">TB (cm)</label>
                                        <input id="l2-tb" type="number" step="0.1" value={tinggiCm} onChange={(e) => setTinggiCm(e.target.value)} className="neu-input w-full min-h-[44px] px-3 py-1.5 tabular-nums" />
                                    </div>
                                    <div>
                                        <label htmlFor="l2-af" className="block font-semibold text-[var(--color-foreground)] mb-1">AF (Aktivitas)</label>
                                        <select id="l2-af" value={af} onChange={(e) => setAf(e.target.value)} className="neu-input w-full min-h-[44px] px-3 py-1.5">
                                            <option value="1.2">1,2 (Tirah baring)</option>
                                            <option value="1.3">1,3 (Ringan)</option>
                                            <option value="1.4">1,4 (Sedang)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label htmlFor="l2-sf" className="block font-semibold text-[var(--color-foreground)] mb-1">SF (Stres)</label>
                                        <select id="l2-sf" value={sf} onChange={(e) => setSf(e.target.value)} className="neu-input w-full min-h-[44px] px-3 py-1.5">
                                            <option value="1.0">1,0 (Default)</option>
                                            <option value="1.1">1,1 (Ringan)</option>
                                            <option value="1.2">1,2 (Sedang)</option>
                                            <option value="1.3">1,3 (Berat)</option>
                                        </select>
                                    </div>
                                </div>

                                <div className="text-xs space-y-2">
                                    <div className="flex gap-2 items-end">
                                        <div className="flex-1">
                                            <label htmlFor="l2-alergen" className="block font-semibold text-[var(--color-foreground)] mb-1">Alergen Pasien</label>
                                            <input
                                                id="l2-alergen"
                                                type="text"
                                                value={alergenInput}
                                                onChange={(e) => setAlergenInput(e.target.value)}
                                                onKeyDown={(e) => {
                                                    if (e.key === 'Enter') {
                                                        e.preventDefault();
                                                        addAllergen();
                                                    }
                                                }}
                                                placeholder="Contoh: kacang, udang"
                                                className="neu-input w-full min-h-[44px] px-3.5 py-1.5 text-sm"
                                            />
                                        </div>
                                        <button
                                            type="button"
                                            onClick={addAllergen}
                                            aria-label="Tambah alergen"
                                            className="neu-btn min-h-[44px] min-w-[44px] inline-flex items-center justify-center font-semibold text-[var(--color-primary)]"
                                        >
                                            <IconPlus className="w-4 h-4" />
                                        </button>
                                    </div>
                                    {alergenList.length > 0 && (
                                        <div className="flex flex-wrap gap-2">
                                            {alergenList.map((alg, idx) => (
                                                <span key={alg} className="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl border border-red-200 bg-red-50 text-[var(--color-destructive)] font-semibold">
                                                    <span>{alg}</span>
                                                    <button type="button" onClick={() => removeAllergen(idx)} aria-label={`Hapus alergen ${alg}`}>
                                                        <IconClose className="w-3.5 h-3.5" />
                                                    </button>
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                {stage2 && (
                                    <>
                                        <div className="neu-inset text-xs font-semibold text-[var(--color-foreground)] px-3.5 py-2.5 tabular-nums">
                                            BMR: {Math.round(stage2.bmr_kcal)} kkal · Kebutuhan energi (TEE): {Math.round(stage2.energy_target_kcal)} kkal · Siklus hari ke-{stage2.cycle_day}
                                        </div>

                                        {stage2.warnings?.map((warn, idx) => (
                                            <div key={idx} role="alert" className="p-3 rounded-xl border border-red-200 bg-red-50 text-[var(--color-destructive)] text-xs font-semibold">
                                                {warn}
                                            </div>
                                        ))}

                                        {stage2.recommended_menus?.length > 0 ? (
                                            <div className="space-y-2.5 text-sm">
                                                {stage2.recommended_menus.map((menu) => (
                                                    <label key={menu.menu_id} className="neu-btn flex items-start gap-3 p-3.5">
                                                        <input
                                                            type="radio"
                                                            name="selected_menu_id"
                                                            checked={Number(selectedMenuId) === Number(menu.menu_id)}
                                                            onChange={() => setSelectedMenuId(menu.menu_id)}
                                                            className="mt-1 accent-[var(--color-accent)]"
                                                        />
                                                        <div className="flex-1">
                                                            <div className="font-semibold text-[var(--color-accent)]">{menu.menu_name}</div>
                                                            <div className="text-xs text-[var(--color-muted-foreground)] mt-0.5 tabular-nums">
                                                                {menu.komponen.join(', ')} · {menu.energi_kkal} kkal (selisih {menu.selisih_kkal} kkal)
                                                            </div>
                                                        </div>
                                                    </label>
                                                ))}
                                            </div>
                                        ) : (
                                            <div className="text-xs space-y-1">
                                                <label htmlFor="menu-manual" className="block font-semibold text-[var(--color-foreground)]">
                                                    Nama Menu Manual (tidak ada paket siklus yang cocok)
                                                </label>
                                                <input
                                                    id="menu-manual"
                                                    type="text"
                                                    value={customMenuName}
                                                    onChange={(e) => setCustomMenuName(e.target.value)}
                                                    placeholder="Masukkan nama paket menu manual"
                                                    className="neu-input w-full min-h-[44px] px-3.5 py-1.5"
                                                />
                                            </div>
                                        )}

                                        {stage2.eliminated_menus?.length > 0 && (
                                            <div className="space-y-1 text-xs border-t border-[var(--color-border)] pt-2.5">
                                                <div className="font-semibold text-[var(--color-foreground)]">Menu dieliminasi:</div>
                                                {stage2.eliminated_menus.map((elim) => (
                                                    <div key={elim.menu_id} className="text-[var(--color-destructive)]">
                                                        {elim.menu_name}: {elim.reason}
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </>
                                )}
                            </div>

                            <div className="neu-card p-5 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                                        <span className="w-7 h-7 neu-inset text-[var(--color-accent)] text-xs font-bold inline-flex items-center justify-center">4</span>
                                        <span>Validasi Pakar</span>
                                    </h2>
                                    <p className="text-xs text-[var(--color-muted-foreground)] mt-1">
                                        Diet final: <strong className="text-[var(--color-foreground)]">{dietFinal || 'Belum dipilih'}</strong>{' '}
                                        {dietFinal && predictedDiet && dietFinal !== predictedDiet && (
                                            <span className="text-[var(--color-destructive)] font-semibold">(diubah ahli gizi)</span>
                                        )}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={savePrescription}
                                    disabled={busyAction === 'validate' || !dietFinal}
                                    className="neu-cta-accent min-h-[44px] px-5 text-sm font-semibold"
                                >
                                    {busyAction === 'validate' ? 'Menyimpan resep...' : 'Simpan dan buat etiket'}
                                </button>
                            </div>
                        </>
                    )}
                </section>

                <aside className="xl:col-span-3 space-y-3.5 self-start xl:sticky xl:top-6">
                    <div className="ticket-cut neu-card overflow-hidden surface-focal">
                        <div className={`h-4 w-full diet-ribbon ${ribbonClass}`} />
                        <div className="p-5 space-y-2.5 text-sm">
                            <div className="text-xs uppercase font-bold text-[var(--color-muted-foreground)]">
                                Pratinjau Etiket Langsung
                            </div>
                            <div className="font-diet text-2xl font-bold uppercase text-[var(--color-foreground)]">
                                {dietFinal || 'BELUM DITENTUKAN'}
                            </div>
                            {activePasien && (
                                <div className="border-t border-[var(--color-border)] pt-2.5">
                                    <div className="font-semibold">{activePasien.nama}</div>
                                    <div className="text-xs text-[var(--color-muted-foreground)]">
                                        {activePasien.no_rm} · {activePasien.kamar}
                                    </div>
                                </div>
                            )}
                            <div className="border-t border-[var(--color-border)] pt-2.5 text-xs">
                                {selectedMenu ? (
                                    <ul className="list-disc list-inside space-y-0.5">
                                        {selectedMenu.komponen.map((k, i) => (
                                            <li key={i}>{k}</li>
                                        ))}
                                    </ul>
                                ) : customMenuName ? (
                                    <div>{customMenuName}</div>
                                ) : (
                                    <div className="text-[var(--color-muted-foreground)]">Menu belum dipilih.</div>
                                )}
                            </div>
                            {alergenList.length > 0 && (
                                <div className="border border-red-200 bg-red-50 text-[var(--color-destructive)] p-2.5 rounded-xl text-xs font-bold uppercase flex items-center gap-1.5">
                                    <IconAlert className="w-4 h-4 shrink-0" />
                                    <span>ALERGI: {alergenList.join(', ')}</span>
                                </div>
                            )}
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={savePrescription}
                        disabled={busyAction === 'validate' || !dietFinal}
                        className="neu-cta-accent w-full min-h-[48px] px-4 inline-flex items-center justify-center gap-2 text-sm font-semibold"
                    >
                        <IconCheck className="w-4 h-4" />
                        <span>{busyAction === 'validate' ? 'Menyimpan resep dan membuat etiket...' : 'Simpan dan buat etiket'}</span>
                    </button>

                    {createdEtiketId && (
                        <a
                            href={`/etiket/${createdEtiketId}/cetak?alergen=${encodeURIComponent(alergenList.join(','))}`}
                            target="_blank"
                            rel="noreferrer"
                            className="neu-btn min-h-[44px] flex items-center justify-center gap-2 w-full px-4 text-[var(--color-primary)] text-sm font-semibold"
                        >
                            <IconPrinter className="w-4 h-4" />
                            <span>Buka Tampilan Cetak Etiket</span>
                        </a>
                    )}

                    {patientHistory.length > 0 && (
                        <div className="neu-card p-4 space-y-2.5">
                            <div className="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted-foreground)]">
                                Riwayat Diet Pasien
                            </div>
                            <ul className="divide-y divide-[var(--color-border)] text-xs">
                                {patientHistory.map((item) => (
                                    <li key={item.id} className="py-2 first:pt-0 last:pb-0 space-y-0.5">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-mono text-[11px] text-[var(--color-muted-foreground)]">{item.tanggal}</span>
                                            <span className="font-semibold text-[var(--color-foreground)]">
                                                {item.approved_diet || item.predicted_diet || 'Belum ditetapkan'}
                                            </span>
                                        </div>
                                        <div className="text-[var(--color-muted-foreground)] truncate">
                                            {item.diagnosa_medis}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </aside>
            </div>
        </AppLayout>
    );
}
