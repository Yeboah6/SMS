import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AccountStatusBadge from '../../../Components/InternalStaffAccounts/AccountStatusBadge';
import AccountSearch from '../../../Components/InternalStaffAccounts/AccountSearch';
import InternalEmailDisplay from '../../../Components/InternalStaffAccounts/InternalEmailDisplay';
import Pagination from '../../../Components/Pagination';
import PageAlerts from '../../../Components/Exams/PageAlerts';
import AppLayout from '../../../Layouts/AppLayout';

export default function InternalStaffAccountsIndex({ accounts, filters, departments, roles, can }) {
    const [query, setQuery] = useState(filters);

    function search(event) {
        event.preventDefault();
        router.get('/internal-staff-accounts', Object.fromEntries(Object.entries(query).filter(([, value]) => value !== '')), { preserveState: true, replace: true });
    }

    return (
        <AppLayout title="Internal staff identities" description="Manage school sign-in addresses. These identities are not email inboxes.">
            <Head title="Internal staff identities" />
            <PageAlerts />
            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <header className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div><h2 className="font-semibold text-slate-900">Staff identities</h2><p className="mt-1 text-sm text-slate-500">{accounts.total} account{accounts.total === 1 ? '' : 's'}</p></div>
                    <div className="flex flex-wrap gap-2">
                        <Link href="/internal-staff-accounts/settings" className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Domain settings</Link>
                        {can.manage && <Link href="/internal-staff-accounts/bulk" className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Generate in bulk</Link>}
                        {can.manage && <Link href="/internal-staff-accounts/create" className="rounded-xl bg-teal-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-900">Generate identity</Link>}
                        {can.export && <a href="/internal-staff-accounts/export" className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Export CSV</a>}
                    </div>
                </header>
                <AccountSearch filters={query} departments={departments} roles={roles} onChange={(key, value) => setQuery({ ...query, [key]: value })} onSubmit={search} />
                {accounts.data.length === 0 ? <p className="px-6 py-12 text-center text-sm text-slate-500">No staff identities match these filters.</p> : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[760px] text-left text-sm">
                            <thead className="bg-slate-50 text-xs text-slate-500"><tr><th className="px-5 py-3">Staff</th><th className="px-5 py-3">Internal address</th><th className="px-5 py-3">Role / department</th><th className="px-5 py-3">Status</th><th className="px-5 py-3"><span className="sr-only">Actions</span></th></tr></thead>
                            <tbody className="divide-y divide-slate-100">{accounts.data.map((account) => <tr key={account.id}>
                                <td className="px-5 py-3"><Link href={`/internal-staff-accounts/${account.id}`} className="font-medium text-slate-900 hover:text-teal-800">{account.name}</Link><p className="text-xs text-slate-500">{account.staffNumber || '—'}</p></td>
                                <td className="px-5 py-3"><InternalEmailDisplay email={account.internalEmail} /></td>
                                <td className="px-5 py-3 text-slate-600">{account.roles.join(', ')}<p className="text-xs text-slate-500">{account.department || '—'}</p></td>
                                <td className="px-5 py-3"><AccountStatusBadge status={account.status} /></td>
                                <td className="px-5 py-3 text-right"><Link href={`/internal-staff-accounts/${account.id}`} className="text-xs font-semibold text-teal-800 hover:text-teal-950">View</Link></td>
                            </tr>)}</tbody>
                        </table>
                    </div>
                )}
                <Pagination links={accounts.links} from={accounts.from} to={accounts.to} total={accounts.total} />
            </section>
        </AppLayout>
    );
}
