import AccountStatusBadge from './AccountStatusBadge';
import InternalEmailDisplay from './InternalEmailDisplay';

export default function AccountDetailsCard({ account }) {
    return (
        <section className="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="font-semibold text-slate-900">Internal school identity</h2>
                <AccountStatusBadge status={account.status} />
            </div>
            <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div className="sm:col-span-2"><dt className="text-xs font-medium text-slate-500">Address</dt><dd className="mt-1"><InternalEmailDisplay email={account.internalEmail} /></dd></div>
                <Detail label="Staff member" value={account.name} />
                <Detail label="Staff number" value={account.staffNumber} />
                <Detail label="Role" value={account.roles?.join(', ')} />
                <Detail label="Department" value={account.department} />
                <Detail label="Personal contact email" value={account.personalEmail} />
                <Detail label="Last sign in" value={account.lastLoginAt || 'Never'} />
                <Detail label="Password update required" value={account.mustChangePassword ? 'Yes' : 'No'} />
            </dl>
        </section>
    );
}

function Detail({ label, value }) {
    return <div><dt className="text-xs font-medium text-slate-500">{label}</dt><dd className="mt-1 text-slate-900">{value || '—'}</dd></div>;
}
