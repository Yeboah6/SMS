import { Head, useForm } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import AssignmentForm from '../../Components/Homework/AssignmentForm';

export default function HomeworkCreate({ academicYear, subjectAssignments, today, initialType }) {
    const first = subjectAssignments[0];
    const form = useForm({ type: initialType === 'classwork' ? 'classwork' : 'homework', section_id: first?.sectionId || '', subject_id: first?.subjectId || '', title: '', instructions: '', assigned_date: today, due_date: '', max_points: 100 });

    const isClasswork = form.data.type === 'classwork';
    const noun = isClasswork ? 'classwork' : 'homework';
    // Classwork happens on a single day, so it closes on the same date it is set.
    form.transform((data) => (data.type === 'classwork' ? { ...data, due_date: data.assigned_date } : data));

    return (
        <AppLayout title={`Assign ${noun}`} description={`${academicYear ? academicYear.name : 'No active academic year'}. You can assign work to the sections and subjects you teach.`}>
            <Head title={`Assign ${noun}`} />
            <section className="max-w-3xl rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                {subjectAssignments.length === 0 ? (
                    <p className="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">You have no section and subject assignments this year, so there is nothing to assign homework to.</p>
                ) : (
                    <>
                        <div role="radiogroup" aria-label="Type of work" className="inline-flex rounded-xl border border-slate-200 p-1">
                            {[['homework', 'Homework'], ['classwork', 'Classwork']].map(([value, label]) => (
                                <button key={value} type="button" role="radio" aria-checked={form.data.type === value} onClick={() => form.setData('type', value)} className={`rounded-lg px-4 py-2 text-sm font-semibold ${form.data.type === value ? 'bg-teal-800 text-white' : 'text-slate-600 hover:bg-slate-100'}`}>{label}</button>
                            ))}
                        </div>
                        <p className="mb-5 mt-2 text-sm text-slate-500">{isClasswork ? 'Done in class on one day. Students submit online on that day.' : 'Done at home. Students submit online until the due date.'}</p>
                    <AssignmentForm type={form.data.type} form={form} onSubmit={(event) => { event.preventDefault(); form.post('/homework'); }} subjectAssignments={subjectAssignments} submitLabel={`Publish ${noun}`} cancelHref="/homework" />
                    </>
                )}
            </section>
        </AppLayout>
    );
}