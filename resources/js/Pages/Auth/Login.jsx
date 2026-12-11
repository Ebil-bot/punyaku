import { Head, useForm } from '@inertiajs/react';
import { IconAlert, IconLotusPulse } from '../../Components/Icons';

export default function Login() {
    const { data, setData, post, processing, errors } = useForm({
        username: '',
        password: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post('/login');
    };

    const firstError = errors.username || errors.password;

    return (
        <>
            <Head title="Masuk" />
            <div className="min-h-dvh bg-[var(--color-background)] text-[var(--color-foreground)] flex items-center justify-center p-4">
                <main className="w-full max-w-[400px] space-y-4">
                    <div className="neu-card p-7 md:p-8 space-y-6 surface-focal">
                        <div className="flex items-center gap-3">
                            <div className="w-10 h-10 rounded-lg bg-zinc-900 text-zinc-50 flex items-center justify-center shrink-0" aria-hidden="true">
                                <IconLotusPulse className="w-5 h-5" />
                            </div>
                            <div>
                                <h1 className="font-heading text-xl font-semibold tracking-tight text-[var(--color-foreground)] leading-tight">
                                    NutriCare
                                </h1>
                                <p className="text-xs text-[var(--color-muted-foreground)] mt-0.5">
                                    Pelayanan Gizi Rawat Inap, Puskesmas Pragaan
                                </p>
                            </div>
                        </div>

                        {firstError && (
                            <div role="alert" className="p-3.5 rounded-xl border border-red-200 bg-red-50/90 text-[var(--color-destructive)] text-sm font-semibold flex items-start gap-2">
                                <IconAlert className="w-4 h-4 shrink-0 mt-0.5" />
                                <span>{firstError}</span>
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <label htmlFor="username" className="block text-sm font-semibold text-[var(--color-foreground)] mb-1.5">
                                    Username
                                </label>
                                <input
                                    id="username"
                                    type="text"
                                    value={data.username}
                                    onChange={(e) => setData('username', e.target.value)}
                                    required
                                    autoFocus
                                    autoComplete="username"
                                    placeholder="Masukkan username petugas"
                                    className="neu-input w-full min-h-[46px] px-4 py-2 text-sm"
                                />
                            </div>

                            <div>
                                <label htmlFor="password" className="block text-sm font-semibold text-[var(--color-foreground)] mb-1.5">
                                    Kata Sandi
                                </label>
                                <input
                                    id="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required
                                    autoComplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    className="neu-input w-full min-h-[46px] px-4 py-2 text-sm"
                                />
                            </div>

                            <div className="pt-1">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="neu-cta-accent w-full min-h-[48px] font-semibold text-sm px-4 py-2.5"
                                >
                                    {processing ? 'Memeriksa kredensial...' : 'Masuk ke NutriCare'}
                                </button>
                            </div>
                        </form>
                    </div>
                </main>
            </div>
        </>
    );
}
