import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import PageAlerts from '../../../Components/Exams/PageAlerts';
import { Field, inputClass } from '../../Auth/Login';

export default function InternalStaffAccountEdit({ account }) {
    const form = useForm({ internal_email: account.internalEmail });

    function submit(event) {
        event.preventDefault();
        form.put(`/internal-staff-accounts/${account.id}`);
    }

    return (
        <AppLayout title={`Edit ${account.name}'s identity`} description="Change the username while keeping the configured school domain.">
            <Head title="Edit staff identity" />
            <PageAlerts errors={form.errors} />
            <form onSubmit={submit} className="grid max-w-xl gap-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <Field label="Internal school address" error={form.errors.internal_email}>
                    <input type="email" autoComplete="off" value={form.data.internal_email} onChange={(event) => form.setData('internal_email', event.target.value.toLowerCase())} className={inputClass(form.errors.internal_email)} required />
                </Field>
                <p className="text-xs text-slate-500">The personal contact email and password are not changed.</p>
                <div className="flex gap-3">
                    <button disabled={form.processing} className="rounded-xl bg-teal-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-900 disabled:opacity-60">Save identity</button>
                    <Link href={`/internal-staff-accounts/${account.id}`} className="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</Link>
                </div>
            </form>
        </AppLayout>
    );
}
