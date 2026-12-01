import { useForm } from '@inertiajs/react';

export default function AccountGenerationDialog({ staff }) {
    const form = useForm({ staff_id: '' });

    function submit(event) {
        event.preventDefault();
        form.post('/internal-staff-accounts');
    }

    return (
        <form onSubmit={submit} className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 sm:grid-cols-[1fr_auto] sm:items-end">
            <label className="grid gap-2 text-sm font-medium text-slate-700">
                Staff member
                <select value={form.data.staff_id} onChange={(event) => form.setData('staff_id', event.target.value)} className="rounded-xl border border-slate-200 px-3 py-2.5" required>
                    <option value="">Choose staff</option>
                    {staff.map((member) => <option key={member.id} value={member.id}>{member.name} · {member.staffNumber} · {member.role}</option>)}
                </select>
                {form.errors.staff_id && <span className="text-xs text-rose-700">{form.errors.staff_id}</span>}
            </label>
            <button disabled={form.processing} className="rounded-xl bg-teal-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-900 disabled:opacity-60">Generate internal identity</button>
        </form>
    );
}
