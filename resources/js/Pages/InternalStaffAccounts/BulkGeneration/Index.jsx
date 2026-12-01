import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../../Layouts/AppLayout';
import BulkAccountTable from '../../../Components/InternalStaffAccounts/BulkAccountTable';
import PageAlerts from '../../../Components/Exams/PageAlerts';

export default function BulkInternalStaffAccountGeneration({ staff }) {
    const [selected, setSelected] = useState([]);
    const form = useForm({ staff_ids: [] });

    function toggleAll() {
        setSelected(selected.length === staff.length ? [] : staff.map((member) => member.id));
    }

    function submit(event) {
        event.preventDefault();
        form.transform(() => ({ staff_ids: selected }));
        form.post('/internal-staff-accounts/bulk');
    }

    return (
        <AppLayout title="Bulk identity generation" description="Generate internal school sign-in identities for eligible staff profiles.">
            <Head title="Bulk identity generation" />
            <PageAlerts errors={form.errors} />
            <form onSubmit={submit} className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <header className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div><h2 className="font-semibold text-slate-900">Staff without identities</h2><p className="mt-1 text-sm text-slate-500">Select up to 200 staff members per request.</p></div>
                    <button disabled={!selected.length || form.processing} className="rounded-xl bg-teal-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-900 disabled:opacity-50">Generate {selected.length || ''} identities</button>
                </header>
                {staff.length ? <BulkAccountTable staff={staff} selected={selected} onToggle={(id) => setSelected(selected.includes(id) ? selected.filter((item) => item !== id) : [...selected, id])} onToggleAll={toggleAll} /> : <p className="p-8 text-center text-sm text-slate-500">Every eligible staff profile has an internal identity.</p>}
            </form>
        </AppLayout>
    );
}
