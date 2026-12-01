import { Head, Link } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import AccountGenerationDialog from '../../../Components/InternalStaffAccounts/AccountGenerationDialog';
import PageAlerts from '../../../Components/Exams/PageAlerts';

export default function InternalStaffAccountCreate({ staff }) {
    return (
        <AppLayout title="Generate staff identity" description="Create an internal sign-in identity for an existing staff profile.">
            <Head title="Generate staff identity" />
            <PageAlerts />
            <div className="mb-5"><Link href="/internal-staff-accounts" className="text-sm font-semibold text-teal-800 hover:text-teal-950">Back to identities</Link></div>
            {staff.length ? <AccountGenerationDialog staff={staff} /> : <p className="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-600">All eligible staff profiles already have internal identities.</p>}
        </AppLayout>
    );
}
