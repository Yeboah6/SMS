import { Head, Link } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';

export default function InternalStaffAccountSettings({ domain }) {
    return (
        <AppLayout title="Internal identity settings" description="Configure the virtual staff address domain.">
            <Head title="Internal identity settings" />
            <section className="max-w-2xl rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 className="font-semibold text-slate-900">School identity domain</h2>
                <p className="mt-2 text-sm text-slate-600">Current domain: <span className="font-mono font-semibold text-slate-900">{domain || 'Generated from school name on first account creation'}</span></p>
                <p className="mt-2 text-sm text-slate-600">These addresses are virtual identifiers for signing in. They do not receive email and do not use email hosting.</p>
                <Link href="/settings/school" className="mt-5 inline-flex rounded-xl bg-teal-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-900">Configure school domain</Link>
            </section>
        </AppLayout>
    );
}
