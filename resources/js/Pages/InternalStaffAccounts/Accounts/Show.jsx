import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import AccountActions from '../../../Components/InternalStaffAccounts/AccountActions';
import AccountDetailsCard from '../../../Components/InternalStaffAccounts/AccountDetailsCard';
import InternalEmailDisplay from '../../../Components/InternalStaffAccounts/InternalEmailDisplay';
import PageAlerts from '../../../Components/Exams/PageAlerts';

export default function InternalStaffAccountShow({ account, can }) {
    const { generated_internal_email: generatedEmail } = usePage().props;

    return (
        <AppLayout title={account.name} description={`${account.staffNumber || 'Staff'} · internal school identity`}>
            <Head title={`Identity for ${account.name}`} />
            <PageAlerts />
            {generatedEmail && <div role="status" className="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><p className="font-semibold">Identity generated successfully.</p><div className="mt-2"><InternalEmailDisplay email={generatedEmail} /></div><p className="mt-2">A welcome notification was added to the staff member’s account. No password is shown or sent to the internal address.</p></div>}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <Link href="/internal-staff-accounts" className="text-sm font-semibold text-teal-800 hover:text-teal-950">Back to identities</Link>
                {can.manage && <Link href={`/internal-staff-accounts/${account.id}/edit`} className="text-sm font-semibold text-teal-800 hover:text-teal-950">Edit identity</Link>}
            </div>
            <div className="grid gap-5">
                <AccountDetailsCard account={account} />
                <AccountActions account={account} canManage={can.manage} />
            </div>
        </AppLayout>
    );
}
