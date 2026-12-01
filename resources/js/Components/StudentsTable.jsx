import { Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import EmptyState from './EmptyState';

function genderLabel(gender) {
    return gender ? String(gender).replaceAll('_', ' ') : '—';
}

export default function StudentsTable({ students, showSection = false }) {
    const [query, setQuery] = useState('');

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return students;
        return students.filter((student) =>
            student.name.toLowerCase().includes(q) || String(student.studentNumber ?? '').toLowerCase().includes(q),
        );
    }, [students, query]);

    if (students.length === 0) {
        return <EmptyState title="No students yet" detail="Students enrolled in this section will appear here." />;
    }

    const noMatch = `No students match “${query}”.`;

    return (
        <div>
            <input
                type="search"
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                placeholder="Search by name or student number"
                aria-label="Search students"
                className="mb-3 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm sm:max-w-sm"
            />

            {/* Phones: one card per student, so nothing needs sideways scrolling. */}
            <ul className="divide-y divide-slate-100 rounded-xl border border-slate-100 md:hidden">
                {filtered.map((student) => (
                    <li key={student.id} className="space-y-3 p-3">
                        <div className="flex items-start justify-between gap-3">
                            <div className="min-w-0">
                                <p className="break-words font-medium text-slate-900">{student.name}</p>
                                <p className="mt-0.5 break-all text-xs text-slate-500">{student.studentNumber ?? '—'}</p>
                            </div>
                            <span className="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold capitalize text-slate-700">{student.status ?? '—'}</span>
                        </div>
                        <dl className="grid grid-cols-2 gap-3 text-sm">
                            <div className="min-w-0">
                                <dt className="text-xs font-medium text-slate-500">Gender</dt>
                                <dd className="mt-0.5 capitalize text-slate-700">{genderLabel(student.gender)}</dd>
                            </div>
                            {showSection && (
                                <div className="min-w-0">
                                    <dt className="text-xs font-medium text-slate-500">Section</dt>
                                    <dd className="mt-0.5 break-words">
                                        <Link href={`/sections/${student.sectionId}`} className="inline-block py-1 font-semibold text-teal-800 hover:text-teal-950">{student.sectionName}</Link>
                                    </dd>
                                </div>
                            )}
                        </dl>
                    </li>
                ))}
                {filtered.length === 0 && <li className="px-3 py-6 text-center text-sm text-slate-500">{noMatch}</li>}
            </ul>

            {/* Tablets and up: the table. */}
            <div className="hidden overflow-x-auto rounded-xl border border-slate-100 md:block">
                <table className="min-w-full divide-y divide-slate-100 text-sm">
                    <thead className="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" className="px-3 py-2.5">Student</th>
                            <th scope="col" className="px-3 py-2.5">Number</th>
                            <th scope="col" className="px-3 py-2.5">Gender</th>
                            {showSection && <th scope="col" className="px-3 py-2.5">Section</th>}
                            <th scope="col" className="px-3 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 bg-white text-slate-700">
                        {filtered.map((student) => (
                            <tr key={student.id}>
                                <td className="px-3 py-2.5 font-medium text-slate-900">{student.name}</td>
                                <td className="px-3 py-2.5">{student.studentNumber ?? '—'}</td>
                                <td className="px-3 py-2.5 capitalize">{genderLabel(student.gender)}</td>
                                {showSection && (
                                    <td className="px-3 py-2.5">
                                        <Link href={`/sections/${student.sectionId}`} className="font-semibold text-teal-800 hover:text-teal-950">{student.sectionName}</Link>
                                    </td>
                                )}
                                <td className="px-3 py-2.5 capitalize">{student.status ?? '—'}</td>
                            </tr>
                        ))}
                        {filtered.length === 0 && (
                            <tr><td colSpan={showSection ? 5 : 4} className="px-3 py-6 text-center text-slate-500">{noMatch}</td></tr>
                        )}
                    </tbody>
                </table>
            </div>
            <p className="mt-2 text-xs text-slate-500">{filtered.length} of {students.length} students</p>
        </div>
    );
}