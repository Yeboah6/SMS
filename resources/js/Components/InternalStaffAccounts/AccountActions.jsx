import { Link, router } from '@inertiajs/react';

export default function AccountActions({ account, canManage }) {
    function updateStatus(status) {
        router.patch(`/internal-staff-accounts/${account.id}/status`, { status }, { preserveScroll: true });
    }

    function resetPassword() {
        if (window.confirm(`Reset password to default?`)) {
            router.post(`/internal-staff-accounts/${account.id}/reset-password`, {}, { preserveScroll: true });
        }
    }

    return (
        <div className="flex flex-wrap gap-3">
            {canManage && <button type="button" onClick={resetPassword} className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset password to default</button>}
            {canManage && <button type="button" onClick={() => updateStatus(account.status === 'active' ? 'inactive' : 'active')} className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">{account.status === 'active' ? 'Deactivate' : 'Activate'}</button>}
            <Link href={`/internal-staff-accounts/${account.id}/slip`} className="rounded-xl bg-teal-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-900">Print account slip</Link>
        </div>
    );
}
