export default function BulkAccountTable({ staff, selected, onToggle, onToggleAll }) {
    const allSelected = staff.length > 0 && staff.every((member) => selected.includes(member.id));

    return (
        <div className="overflow-x-auto">
            <table className="w-full min-w-[560px] text-left text-sm">
                <thead className="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th className="px-5 py-3"><input type="checkbox" checked={allSelected} onChange={onToggleAll} aria-label="Select all eligible staff" /></th>
                        <th className="px-5 py-3">Staff member</th><th className="px-5 py-3">Staff number</th><th className="px-5 py-3">Role</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                    {staff.map((member) => <tr key={member.id}>
                        <td className="px-5 py-3"><input type="checkbox" checked={selected.includes(member.id)} onChange={() => onToggle(member.id)} aria-label={`Select ${member.name}`} /></td>
                        <td className="px-5 py-3 font-medium text-slate-900">{member.name}</td>
                        <td className="px-5 py-3 text-slate-600">{member.staffNumber}</td>
                        <td className="px-5 py-3 text-slate-600">{member.role}</td>
                    </tr>)}
                </tbody>
            </table>
        </div>
    );
}
