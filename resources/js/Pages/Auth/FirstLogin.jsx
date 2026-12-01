import { Head, useForm } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { useState } from 'react';
import PageAlerts from '../../Components/Exams/PageAlerts';
import AppLayout from '../../Layouts/AppLayout';
import { Field, inputClass } from './Login';

export default function FirstLogin({ internalEmail }) {
    const [showPasswords, setShowPasswords] = useState(false);
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });

    function submit(event) {
        event.preventDefault();
        form.put('/profile/password', { onSuccess: () => form.reset() });
    }

    return (
        <AppLayout title="Welcome to your school account" description="Set a personal password before continuing.">
            <Head title="Welcome" />
            <PageAlerts />
            <section className="max-w-xl rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div className="mb-5 rounded-xl border border-teal-200 bg-teal-50 p-4">
                    <p className="text-sm text-teal-900">Your internal school identity</p>
                    <p className="mt-1 break-all font-semibold text-teal-950">{internalEmail}</p>
                </div>
                <div role="alert" className="mb-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                    <KeyRound size={18} className="mt-0.5 shrink-0" />
                    <p>For your security, choose a new password before using your account.</p>
                </div>
                <form onSubmit={submit} className="grid gap-4">
                    <Field label="Current password" error={form.errors.current_password}>
                        <input type="password" autoComplete="current-password" value={form.data.current_password} onChange={(event) => form.setData('current_password', event.target.value)} className={inputClass(form.errors.current_password)} required />
                    </Field>
                    <Field label="New password" error={form.errors.password}>
                        <input type={showPasswords ? 'text' : 'password'} autoComplete="new-password" value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} className={inputClass(form.errors.password)} required />
                    </Field>
                    <Field label="Confirm new password" error={form.errors.password_confirmation}>
                        <input type={showPasswords ? 'text' : 'password'} autoComplete="new-password" value={form.data.password_confirmation} onChange={(event) => form.setData('password_confirmation', event.target.value)} className={inputClass(form.errors.password_confirmation)} required />
                    </Field>
                    <label className="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" checked={showPasswords} onChange={(event) => setShowPasswords(event.target.checked)} className="size-4 rounded border-slate-300 text-teal-700" />
                        Show passwords
                    </label>
                    <button disabled={form.processing} className="rounded-xl bg-teal-800 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-900 disabled:opacity-60">
                        {form.processing ? 'Saving…' : 'Set password and continue'}
                    </button>
                </form>
            </section>
        </AppLayout>
    );
}
