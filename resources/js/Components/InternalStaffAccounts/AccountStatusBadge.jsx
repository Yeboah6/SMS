export default function AccountStatusBadge({ status }) {
    const active = status === 'active';

    return (
        <span className={`rounded-full px-2.5 py-1 text-xs font-semibold capitalize ${active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600'}`}>
            {status}
        </span>
    );
}
