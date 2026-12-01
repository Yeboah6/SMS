import { useState } from 'react';
import { router, useForm } from '@inertiajs/react';

export default function TeacherAssignments({ section, subjects, teachers }) {
    const classTeacherForm = useForm({ staff_id: '' });
    const subjectTeacherForm = useForm({ staff_id: '', subject_id: '' });
    const [removing, setRemoving] = useState(null);
    const [removeError, setRemoveError] = useState('');

    function assignClassTeacher(event) {
        event.preventDefault();
        classTeacherForm.post(`/sections/${section.id}/teacher-assignments`, {
            preserveScroll: true,
            onSuccess: () => classTeacherForm.reset(),
        });
    }

    function assignSubjectTeacher(event) {
        event.preventDefault();
        subjectTeacherForm.post(`/sections/${section.id}/subject-assignments`, {
            preserveScroll: true,
            onSuccess: () => subjectTeacherForm.reset(),
        });
    }

    function remove(key, url, message) {
        if (!window.confirm(message)) return;
        router.delete(url, {
            preserveScroll: true,
            onStart: () => { setRemoving(key); setRemoveError(''); },
            onError: (errors) => setRemoveError(Object.values(errors)[0] || 'Could not remove the assignment.'),
            onFinish: () => setRemoving(null),
        });
    }

    function removeClassTeacher(assignment) {
        const subjectCount = section.subjectAssignments.filter((item) => item.staffId === assignment.staffId).length;
        const extra = subjectCount ? ` Their ${subjectCount} subject ${subjectCount === 1 ? 'assignment' : 'assignments'} in this section will be removed too.` : '';
        remove(`class:${assignment.id}`, `/sections/${section.id}/teacher-assignments/${assignment.id}`, `Remove ${assignment.name} from Section ${section.name}?${extra}`);
    }

    function removeSubjectTeacher(assignment) {
        remove(`subject:${assignment.id}`, `/sections/${section.id}/subject-assignments/${assignment.id}`, `Remove ${assignment.staffName} from ${assignment.subjectName} in Section ${section.name}?`);
    }

    return (
        <div className="grid gap-6 lg:grid-cols-2">
            <div>
                <h3 className="text-sm font-semibold text-slate-800">Class teachers</h3>
                {section.teacherAssignments.length === 0 ? (
                    <p className="mt-1 text-xs text-slate-500">No teachers assigned</p>
                ) : (
                    <ul className="mt-2 flex flex-wrap gap-2">
                        {section.teacherAssignments.map((assignment) => (
                            <li key={assignment.id} className="flex items-center gap-2 rounded-full bg-slate-100 py-1 pl-3 pr-2 text-xs text-slate-700">
                                <span>{assignment.name}</span>
                                <button
                                    type="button"
                                    onClick={() => removeClassTeacher(assignment)}
                                    disabled={removing === `class:${assignment.id}`}
                                    aria-label={`Remove ${assignment.name} from Section ${section.name}`}
                                    className="font-semibold text-rose-700 hover:text-rose-900 disabled:opacity-50"
                                >
                                    Remove
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
                <form onSubmit={assignClassTeacher} className="mt-2 flex gap-2">
                    <select value={classTeacherForm.data.staff_id} onChange={(event) => classTeacherForm.setData('staff_id', event.target.value)} className="min-w-0 flex-1 rounded-lg border border-slate-200 px-2 py-2 text-xs" required>
                        <option value="">Select teacher</option>
                        {teachers.map((teacher) => <option key={teacher.id} value={teacher.id}>{teacher.name} · {teacher.staffNumber}</option>)}
                    </select>
                    <button disabled={classTeacherForm.processing || teachers.length === 0} className="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 disabled:opacity-50">Assign</button>
                </form>
                {classTeacherForm.errors.staff_id && <p role="alert" className="mt-1 text-xs text-rose-700">{classTeacherForm.errors.staff_id}</p>}
            </div>

            {subjects.length > 0 && (
                <div>
                    <h3 className="text-sm font-semibold text-slate-800">Subject teachers</h3>
                    {section.subjectAssignments.length === 0 ? (
                        <p className="mt-1 text-xs text-slate-500">No subject teachers assigned</p>
                    ) : (
                        <ul className="mt-2 flex flex-wrap gap-2">
                            {section.subjectAssignments.map((assignment) => (
                                <li key={assignment.id} className="flex items-center gap-2 rounded-full bg-slate-100 py-1 pl-3 pr-2 text-xs text-slate-700">
                                    <span>{assignment.subjectName}: {assignment.staffName}</span>
                                    <button
                                        type="button"
                                        onClick={() => removeSubjectTeacher(assignment)}
                                        disabled={removing === `subject:${assignment.id}`}
                                        aria-label={`Remove ${assignment.staffName} from ${assignment.subjectName}`}
                                        className="font-semibold text-rose-700 hover:text-rose-900 disabled:opacity-50"
                                    >
                                        Remove
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                    <form onSubmit={assignSubjectTeacher} className="mt-2 flex flex-wrap gap-2">
                        <select value={subjectTeacherForm.data.staff_id} onChange={(event) => subjectTeacherForm.setData('staff_id', event.target.value)} className="min-w-0 flex-1 rounded-lg border border-slate-200 px-2 py-2 text-xs" required>
                            <option value="">Select teacher</option>
                            {teachers.map((teacher) => <option key={teacher.id} value={teacher.id}>{teacher.name}</option>)}
                        </select>
                        <select value={subjectTeacherForm.data.subject_id} onChange={(event) => subjectTeacherForm.setData('subject_id', event.target.value)} className="min-w-0 flex-1 rounded-lg border border-slate-200 px-2 py-2 text-xs" required>
                            <option value="">Select subject</option>
                            {subjects.map((subject) => <option key={subject.id} value={subject.id}>{subject.name}</option>)}
                        </select>
                        <button disabled={subjectTeacherForm.processing || teachers.length === 0} className="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 disabled:opacity-50">Assign</button>
                    </form>
                    {(subjectTeacherForm.errors.staff_id || subjectTeacherForm.errors.subject_id) && <p role="alert" className="mt-1 text-xs text-rose-700">{subjectTeacherForm.errors.staff_id || subjectTeacherForm.errors.subject_id}</p>}
                </div>
            )}

            {removeError && <p role="alert" className="text-xs text-rose-700 lg:col-span-2">{removeError}</p>}
        </div>
    );
}