import { useState } from 'react';
import { router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import { IconCheck } from '../Components/Icons';

export default function KelolaPengguna({ users, roles }) {
    const { flash } = usePage().props;
    const [resetTarget, setResetTarget] = useState(null);
    const form = useForm({
        username: '',
        password: '',
        role: 'ahli_gizi',
    });
    const resetForm = useForm({
        password: '',
    });

    const submitUser = (e) => {
        e.preventDefault();
        form.post('/pengguna', {
            onSuccess: () => form.reset('username', 'password'),
        });
    };

    const handleRoleChange = (userId, role) => {
        router.patch(`/pengguna/${userId}/peran`, { role }, { preserveScroll: true });
    };

    const handleToggleActive = (userId) => {
        router.post(`/pengguna/${userId}/toggle`, {}, { preserveScroll: true });
    };

    const submitResetPassword = (e) => {
        e.preventDefault();
        if (!resetTarget) return;
        resetForm.patch(`/pengguna/${resetTarget.id}/password`, {
            preserveScroll: true,
            onSuccess: () => {
                setResetTarget(null);
                resetForm.reset('password');
            },
        });
    };

    return (
        <AppLayout title="Kelola Pengguna" header="Kelola Pengguna">
            <div className="space-y-5">
                {flash?.status && (
                    <div role="status" className="neu-card p-3.5 text-emerald-900 text-sm font-semibold flex items-center gap-2">
                        <IconCheck className="w-4 h-4 text-[var(--color-accent)] shrink-0" />
                        <span>{flash.status}</span>
                    </div>
                )}

                <div className="neu-card p-5 space-y-3">
                    <h2 className="text-sm font-bold uppercase tracking-wide">Tambah Akun Pengguna</h2>
                    <form onSubmit={submitUser} className="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end text-sm">
                        <div>
                            <label htmlFor="user-username" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Username</label>
                            <input
                                id="user-username"
                                type="text"
                                value={form.data.username}
                                onChange={(e) => form.setData('username', e.target.value)}
                                placeholder="Contoh: dapur_2"
                                className="neu-input w-full min-h-[44px] px-3.5 py-2"
                            />
                            {form.errors.username && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{form.errors.username}</p>}
                        </div>
                        <div>
                            <label htmlFor="user-password" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Kata Sandi</label>
                            <input
                                id="user-password"
                                type="password"
                                value={form.data.password}
                                onChange={(e) => form.setData('password', e.target.value)}
                                placeholder="Minimal 8 karakter"
                                className="neu-input w-full min-h-[44px] px-3.5 py-2"
                            />
                            {form.errors.password && <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{form.errors.password}</p>}
                        </div>
                        <div>
                            <label htmlFor="user-role" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">Peran</label>
                            <select
                                id="user-role"
                                value={form.data.role}
                                onChange={(e) => form.setData('role', e.target.value)}
                                className="neu-input w-full min-h-[44px] px-3.5 py-2"
                            >
                                {roles.map((r) => (
                                    <option key={r.value} value={r.value}>{r.label}</option>
                                ))}
                            </select>
                        </div>
                        <button type="submit" disabled={form.processing} className="neu-cta-accent min-h-[44px] px-4 font-semibold">
                            {form.processing ? 'Menyimpan...' : 'Tambah Akun'}
                        </button>
                    </form>
                </div>

                <div className="neu-card overflow-x-auto p-1">
                    <table className="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr className="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted-foreground)]">
                                <th className="px-4 py-3 font-semibold">Username</th>
                                <th className="px-4 py-3 font-semibold">Peran</th>
                                <th className="px-4 py-3 font-semibold">Status</th>
                                <th className="px-4 py-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[var(--color-border)]/70">
                            {users.map((u) => (
                                <tr key={u.id} className="hover:bg-zinc-50/90 transition-colors duration-150">
                                    <td className="px-4 py-3 font-semibold">{u.username}</td>
                                    <td className="px-4 py-3">
                                        <label htmlFor={`role-user-${u.id}`} className="sr-only">
                                            Peran untuk {u.username}
                                        </label>
                                        <select
                                            id={`role-user-${u.id}`}
                                            value={u.role}
                                            onChange={(e) => handleRoleChange(u.id, e.target.value)}
                                            className="neu-input min-h-[44px] px-3 py-1 text-xs font-semibold"
                                        >
                                            {roles.map((r) => (
                                                <option key={r.value} value={r.value}>{r.label}</option>
                                            ))}
                                        </select>
                                    </td>
                                    <td className="px-4 py-3">
                                        <span className={`neu-inset inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold ${u.is_active ? 'text-[var(--color-accent)]' : 'text-[var(--color-destructive)]'}`}>
                                            <span className={`w-2 h-2 rounded-full ${u.is_active ? 'bg-[var(--color-accent)]' : 'bg-[var(--color-destructive)]'}`} aria-hidden="true" />
                                            {u.is_active ? 'Aktif' : 'Nonaktif'}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-right whitespace-nowrap">
                                        <div className="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    resetForm.reset('password');
                                                    resetForm.clearErrors();
                                                    setResetTarget(u);
                                                }}
                                                className="neu-btn min-h-[44px] px-3.5 text-xs font-semibold text-[var(--color-foreground)]"
                                            >
                                                Reset Sandi
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => handleToggleActive(u.id)}
                                                className="neu-btn min-h-[44px] px-4 text-xs font-semibold text-[var(--color-foreground)]"
                                            >
                                                {u.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {resetTarget && (
                    <div className="fixed inset-0 z-50 bg-zinc-950/40 backdrop-blur-[2px] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-reset-sandi-title">
                        <div className="w-full max-w-sm neu-card p-6 space-y-4 surface-focal">
                            <h2 id="modal-reset-sandi-title" className="font-heading text-lg font-bold">
                                Reset Kata Sandi: {resetTarget.username}
                            </h2>
                            <form onSubmit={submitResetPassword} className="space-y-3">
                                <div>
                                    <label htmlFor="reset-password-input" className="block text-xs font-semibold text-[var(--color-foreground)] mb-1">
                                        Kata Sandi Baru (min. 8 karakter)
                                    </label>
                                    <input
                                        id="reset-password-input"
                                        type="password"
                                        value={resetForm.data.password}
                                        onChange={(e) => resetForm.setData('password', e.target.value)}
                                        required
                                        minLength={8}
                                        className="neu-input w-full min-h-[44px] px-3 text-sm"
                                    />
                                    {resetForm.errors.password && (
                                        <p className="text-xs text-[var(--color-destructive)] font-semibold mt-1">{resetForm.errors.password}</p>
                                    )}
                                </div>
                                <div className="flex justify-end gap-2">
                                    <button type="button" onClick={() => setResetTarget(null)} className="neu-btn min-h-[44px] px-4 text-sm font-semibold">
                                        Batal
                                    </button>
                                    <button type="submit" disabled={resetForm.processing} className="neu-cta-primary min-h-[44px] px-4 text-sm font-semibold">
                                        {resetForm.processing ? 'Menyimpan...' : 'Simpan Sandi'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
