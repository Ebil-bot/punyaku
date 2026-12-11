import { Head, Link } from '@inertiajs/react';
import { IconCheck, IconClipboard, IconLotusPulse, IconPrinter, IconTray, IconUsers } from '../Components/Icons';

const DIET_CLASSES = [
    { code: 'DM', label: 'Diabetes Melitus', pattern: 'diet-pattern-dm', note: 'Kontrol indeks glikemik dan karbohidrat kompleks.' },
    { code: 'R. Garam', label: 'Rendah Garam', pattern: 'diet-pattern-rgaram', note: 'Pembatasan natrium untuk hipertensi dan edema.' },
    { code: 'Lambung', label: 'Diet Lambung', pattern: 'diet-pattern-lambung', note: 'Tekstur lunak, rendah serat kasar, dan tidak merangsang.' },
    { code: 'R. Serat', label: 'Rendah Serat', pattern: 'diet-pattern-rserat', note: 'Mengurangi residu saluran cerna pasca tindakan atau diare.' },
    { code: 'TKTP', label: 'Tinggi Kalori Tinggi Protein', pattern: 'diet-pattern-tktp', note: 'Pemulihan massa jaringan, infeksi, dan status gizi kurang.' },
    { code: 'DM + RG', label: 'DM + Rendah Garam', pattern: 'diet-pattern-dm-rgaram', note: 'Kombinasi kendali glukosa darah dan restriksi natrium.' },
    { code: 'DM + Lmb', label: 'DM + Lambung', pattern: 'diet-pattern-dm-lambung', note: 'Porsi kecil bertahap dengan indeks glikemik terjaga.' },
    { code: 'Lmb + RG', label: 'Lambung + Rendah Garam', pattern: 'diet-pattern-lambung-rgaram', note: 'Tekstur lunak rendah iritan dengan pembatasan garam.' },
];

const ROLES = [
    {
        role: 'Ahli Gizi',
        icon: IconClipboard,
        title: 'Asesmen klinis & validasi akhir',
        description: 'Menerima saran klasifikasi diet berbasis C4.5, memeriksa alergi dan pantangan, lalu menetapkan preskripsi diet final sebelum diteruskan ke dapur.',
    },
    {
        role: 'Juru Masak',
        icon: IconTray,
        title: 'Daftar baki terkelompok & cetak etiket',
        description: 'Melihat daftar baki per kamar dengan pita warna/pola tahan-monokrom dan peringatan alergi tebal, siap cetak satu per satu atau sekaligus.',
    },
    {
        role: 'Admin',
        icon: IconUsers,
        title: 'Kontrol akses & pemeliharaan menu',
        description: 'Mengelola akun petugas, peran RBAC, serta pembaruan siklus menu harian agar operasional instalasi gizi tetap tertib.',
    },
];

export default function Landing() {
    return (
        <>
            <Head title="Beranda" />
            <div className="min-h-dvh bg-[var(--color-background)] text-[var(--color-foreground)] flex flex-col">
                <a
                    href="#main-content"
                    className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-zinc-900 focus:text-zinc-50 focus:font-semibold"
                >
                    Langsung ke konten utama
                </a>

                <header className="sticky top-0 z-30 border-b border-[var(--color-border)] bg-white/85 backdrop-blur-md">
                    <div className="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                        <div className="flex items-center gap-3">
                            <div className="w-9 h-9 rounded-lg bg-zinc-900 text-zinc-50 flex items-center justify-center shrink-0" aria-hidden="true">
                                <IconLotusPulse className="w-5 h-5" />
                            </div>
                            <div className="leading-tight">
                                <span className="font-heading text-base font-semibold tracking-tight text-zinc-950 block">
                                    NutriCare
                                </span>
                                <span className="text-xs text-zinc-500 block">
                                    Puskesmas Pragaan
                                </span>
                            </div>
                        </div>

                        <nav aria-label="Navigasi beranda" className="hidden md:flex items-center gap-6 text-sm font-medium text-zinc-600">
                            <a href="#alur-peran" className="hover:text-zinc-950 transition-colors">
                                Peran & Alur
                            </a>
                            <a href="#kelas-diet" className="hover:text-zinc-950 transition-colors">
                                Kelas Diet
                            </a>
                        </nav>

                        <div className="flex items-center gap-2.5">
                            <Link
                                href="/login"
                                className="neu-cta-primary min-h-[40px] px-4 inline-flex items-center justify-center text-sm font-medium"
                            >
                                Masuk Petugas
                            </Link>
                        </div>
                    </div>
                </header>

                <main id="main-content" className="flex-1">
                    <section className="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-20 lg:py-24">
                        <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                            <div className="lg:col-span-7 space-y-6">
                                <h1 className="font-heading text-3xl sm:text-4xl lg:text-5xl font-semibold tracking-tight text-zinc-950 leading-[1.12]">
                                    Preskripsi diet rawat inap yang presisi dan aman.
                                </h1>
                                <p className="text-base sm:text-lg text-zinc-600 leading-relaxed max-w-xl">
                                    NutriCare membantu tim gizi dan dapur Puskesmas Pragaan menyusun klasifikasi diet klinis berbasis pohon keputusan C4.5, tetap dengan validasi akhir oleh Ahli Gizi sebelum etiket dicetak.
                                </p>

                                <div className="flex flex-wrap items-center gap-3 pt-1">
                                    <Link
                                        href="/login"
                                        className="neu-cta-primary min-h-[44px] px-6 inline-flex items-center justify-center text-sm font-medium"
                                    >
                                        Masuk ke Sistem
                                    </Link>
                                    <a
                                        href="#kelas-diet"
                                        className="neu-btn min-h-[44px] px-5 inline-flex items-center justify-center text-sm font-medium text-zinc-800"
                                    >
                                        Lihat 8 Kelas Diet
                                    </a>
                                </div>

                                <div className="pt-2 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-zinc-500">
                                    <span className="inline-flex items-center gap-1.5">
                                        <IconCheck className="w-3.5 h-3.5 text-emerald-600" />
                                        Validasi manusia oleh Ahli Gizi
                                    </span>
                                    <span className="inline-flex items-center gap-1.5">
                                        <IconPrinter className="w-3.5 h-3.5 text-zinc-700" />
                                        Etiket baki siap cetak monokrom
                                    </span>
                                </div>
                            </div>

                            <div className="lg:col-span-5">
                                <div className="neu-card p-5 sm:p-6 surface-focal space-y-4">
                                    <div className="flex items-center justify-between gap-2 border-b border-zinc-200 pb-3">
                                        <div>
                                            <div className="text-xs font-medium text-zinc-500">Pratinjau Etiket Klinis</div>
                                            <div className="text-sm font-semibold text-zinc-950 mt-0.5">Kamar Melati 02 (Contoh)</div>
                                        </div>
                                        <span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium">
                                            <span className="w-1.5 h-1.5 rounded-full bg-emerald-600" aria-hidden="true" />
                                            Disetujui
                                        </span>
                                    </div>

                                    <div className="rounded-lg border border-zinc-200 overflow-hidden bg-white">
                                        <div className="h-2.5 w-full diet-pattern-dm-rgaram" aria-hidden="true" />
                                        <div className="p-4 space-y-3">
                                            <div className="flex items-baseline justify-between gap-2">
                                                <span className="font-diet text-lg font-semibold text-zinc-950">
                                                    DM + RENDAH GARAM
                                                </span>
                                                <span className="font-mono text-xs text-zinc-500">SIKLUS H-4</span>
                                            </div>
                                            <p className="text-xs text-zinc-600 leading-relaxed">
                                                Nasi tim beras merah, pepes ikan nila tanpa tambahan garam, tumis buncis, dan buah potong rendah glikemik.
                                            </p>
                                            <div className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-900">
                                                PERINGATAN ALERGI: Hindari kacang tanah & udang
                                            </div>
                                        </div>
                                    </div>

                                    <div className="flex items-center justify-between text-xs text-zinc-500 pt-1">
                                        <span>Diverifikasi: Ahli Gizi Jaga</span>
                                        <span className="font-mono">SLA &lt; 2 dtk</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="alur-peran" className="border-t border-[var(--color-border)] bg-white">
                        <div className="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-16">
                            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                                <div className="lg:col-span-4 space-y-3">
                                    <h2 className="font-heading text-2xl font-semibold tracking-tight text-zinc-950">
                                        Alur kerja jelas untuk setiap peran
                                    </h2>
                                    <p className="text-sm text-zinc-600 leading-relaxed">
                                        Setiap petugas hanya melihat layar yang relevan dengan tugasnya. Keputusan klinis tetap berada di tangan Ahli Gizi, sementara dapur menerima instruksi baki yang ringkas dan bebas istilah teknis.
                                    </p>
                                </div>

                                <div className="lg:col-span-8 divide-y divide-zinc-200 border border-zinc-200 rounded-xl bg-white">
                                    {ROLES.map((item) => {
                                        const Icon = item.icon;
                                        return (
                                            <div key={item.role} className="p-5 sm:p-6 flex items-start gap-4">
                                                <div className="w-10 h-10 rounded-lg border border-zinc-200 bg-zinc-50 text-zinc-800 flex items-center justify-center shrink-0" aria-hidden="true">
                                                    <Icon className="w-5 h-5" />
                                                </div>
                                                <div className="space-y-1">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="text-xs font-medium px-2 py-0.5 rounded-md bg-zinc-100 text-zinc-700 border border-zinc-200">
                                                            {item.role}
                                                        </span>
                                                        <h3 className="text-sm font-semibold text-zinc-950">
                                                            {item.title}
                                                        </h3>
                                                    </div>
                                                    <p className="text-sm text-zinc-600 leading-relaxed">
                                                        {item.description}
                                                    </p>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="kelas-diet" className="border-t border-[var(--color-border)] bg-[var(--color-background)]">
                        <div className="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-16 space-y-8">
                            <div className="max-w-2xl space-y-2">
                                <h2 className="font-heading text-2xl font-semibold tracking-tight text-zinc-950">
                                    8 Kelas Diet Klinis Terstandar
                                </h2>
                                <p className="text-sm text-zinc-600">
                                    Setiap kelas diet memiliki pita identitas warna dan pola cetak monokrom tersendiri untuk mencegah kesalahan distribusi baki di ruang rawat inap.
                                </p>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                {DIET_CLASSES.map((diet) => (
                                    <div key={diet.code} className="neu-card overflow-hidden flex flex-col">
                                        <div className={`h-2 w-full ${diet.pattern}`} aria-hidden="true" />
                                        <div className="p-4 space-y-1.5 flex-1">
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="font-diet text-sm font-semibold text-zinc-950">
                                                    {diet.label}
                                                </span>
                                                <span className="font-mono text-[11px] text-zinc-500">
                                                    {diet.code}
                                                </span>
                                            </div>
                                            <p className="text-xs text-zinc-600 leading-relaxed">
                                                {diet.note}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-[var(--color-border)] bg-white">
                    <div className="max-w-6xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-500">
                        <span>NutriCare · Pelayanan Gizi Rawat Inap, Puskesmas Pragaan</span>
                        <Link href="/login" className="font-medium text-zinc-700 hover:text-zinc-950 transition-colors">
                            Masuk ke Portal Petugas
                        </Link>
                    </div>
                </footer>
            </div>
        </>
    );
}
