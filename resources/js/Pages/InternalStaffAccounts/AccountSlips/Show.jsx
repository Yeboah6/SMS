import { Head, Link } from '@inertiajs/react';
import AccountSlip from '../../../Components/InternalStaffAccounts/AccountSlip';

export default function InternalStaffAccountSlip({ slip }) {
    return (
        <>
            <Head title="Staff identity slip" />
            <main className="min-h-screen bg-slate-50 p-5 sm:p-8 print:min-h-0 print:bg-white print:p-0">
                <div className="mx-auto max-w-xl">
                    <div className="mb-5 flex items-center justify-between print:hidden">
                        <Link href="/internal-staff-accounts" className="text-sm font-semibold text-teal-800 hover:text-teal-950">Back to identities</Link>
                        <button type="button" onClick={() => window.print()} className="rounded-xl bg-teal-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-900">Print slip</button>
                    </div>
                    <AccountSlip slip={slip} />
                </div>
            </main>
        </>
    );
}
