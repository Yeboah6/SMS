import { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { Field, inputClass } from '../Auth/Login';

const PAGE_SIZE = 25;

export default function StudentsImport({ columns, report, preview, notice }) {
    return (
        <AppLayout
            title={preview ? 'Review import' : 'Import students'}
            description={preview ? 'Check the students below. Nothing is saved until you confirm.' : 'Add many existing students at once from a CSV file.'}
        >
            <Head title={preview ? 'Review import' : 'Import students'} />

            <div className="mb-6">
                <Link href="/students" className="text-sm font-semibold text-teal-800 hover:text-teal-950">Back to students</Link>
            </div>

            {notice && <p role="alert" className="mb-6 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">{notice}</p>}

            {preview ? <Preview preview={preview} /> : <UploadStep columns={columns} report={report} />}
        </AppLayout>
    );
}

function UploadStep({ columns, report }) {
    const form = useForm({ file: null });

    function submit(event) {
        event.preventDefault();
        form.post('/students/import', { forceFormData: true, preserveScroll: true });
    }

    return (
        <>
            <section className="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 className="font-semibold text-slate-900">Upload a CSV file</h2>
                <ul className="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">
                    <li>Each row is one student with one guardian. Add further guardians afterwards on the student profile.</li>
                    <li>Enter an existing <span className="font-medium">admission_number</span> for students admitted before this system. Leave it blank to generate the next number.</li>
                    <li>Dates use the format YYYY-MM-DD. Gender is female, male, other or prefer_not_to_say.</li>
                    <li>Every row is checked first. If any row has a problem, nothing is imported. Up to 500 students per file.</li>
                    <li>If the file is valid you will see a preview and must confirm before anything is saved.</li>
                </ul>
                <p className="mt-3 text-sm">
                    <a href="/students/import/template" className="font-semibold text-teal-800 hover:text-teal-950">Download the CSV template</a>
                </p>

                <form onSubmit={submit} className="mt-5 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                    <Field label="CSV file (up to 2 MB)" error={form.errors.file}>
                        <input type="file" accept=".csv,text/csv,text/plain" onChange={(event) => form.setData('file', event.target.files?.[0] || null)} className={inputClass(form.errors.file)} required />
                    </Field>
                    <button disabled={form.processing || !form.data.file} className="rounded-xl bg-teal-800 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-900 disabled:opacity-60">
                        {form.processing ? 'Checking…' : 'Check and preview'}
                    </button>
                </form>
            </section>

            {report && report.errors.length > 0 && (
                <section role="alert" className="mt-6 rounded-2xl border border-rose-200 bg-rose-50 p-5 sm:p-6">
                    <h2 className="font-semibold text-rose-900">Nothing was imported</h2>
                    <p className="mt-1 text-sm text-rose-800">
                        {report.errors.length} {report.errors.length === 1 ? 'row has' : 'rows have'} problems. Fix them in the file and upload it again.
                    </p>
                    <ul className="mt-4 space-y-3 text-sm text-rose-900">
                        {report.errors.map((error) => (
                            <li key={error.line}>
                                <p className="font-medium">Line {error.line}</p>
                                <ul className="mt-1 list-disc pl-5">
                                    {error.messages.map((message) => <li key={message}>{message}</li>)}
                                </ul>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <section className="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 className="font-semibold text-slate-900">Columns</h2>
                <p className="mt-1 text-sm text-slate-500">Required: first_name, last_name, date_of_birth, gender, admission_date, guardian_name, guardian_phone. Status defaults to active and guardian_relationship to Parent.</p>
                <p className="mt-3 break-words font-mono text-xs leading-6 text-slate-600">{columns.join(', ')}</p>
            </section>
        </>
    );
}

function Preview({ preview }) {
    const [page, setPage] = useState(1);
    const [busy, setBusy] = useState(false);
    const pages = Math.max(1, Math.ceil(preview.rows.length / PAGE_SIZE));
    const visible = preview.rows.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);
    const visits = { onStart: () => setBusy(true), onFinish: () => setBusy(false) };

    function confirmImport() {
        router.post(`/students/import/${preview.token}/confirm`, {}, visits);
    }

    function cancelImport() {
        router.delete(`/students/import/${preview.token}`, visits);
    }

    return (
        <>
            <section className="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 className="font-semibold text-slate-900">{preview.total} {preview.total === 1 ? 'student' : 'students'} ready to import</h2>
                        <p className="mt-1 text-sm text-slate-600">
                            {preview.withNumber} with an admission number from the file, {preview.generated} to be generated when you confirm.
                        </p>
                        <p className="mt-1 text-sm text-slate-500">Every row passed validation. Nothing has been saved yet.</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-3">
                        <button type="button" onClick={cancelImport} disabled={busy} className="rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">Choose a different file</button>
                        <button type="button" onClick={confirmImport} disabled={busy} className="rounded-xl bg-teal-800 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-900 disabled:opacity-60">
                            {busy ? 'Working…' : `Confirm and import ${preview.total}`}
                        </button>
                    </div>
                </div>
            </section>

            {preview.warnings.length > 0 && (
                <section className="mt-6 rounded-2xl border border-amber-300 bg-amber-50 p-5 sm:p-6">
                    <h2 className="font-semibold text-amber-900">Please check these rows</h2>
                    <p className="mt-1 text-sm text-amber-800">These do not block the import, but they may be duplicates. Highlighted in the table below.</p>
                    <ul className="mt-3 list-disc space-y-1 pl-5 text-sm text-amber-900">
                        {preview.warnings.map((warning) => <li key={`${warning.line}-${warning.message}`}>Line {warning.line}: {warning.message}</li>)}
                    </ul>
                </section>
            )}

            <section className="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[860px] text-left text-sm">
                        <thead className="border-b border-slate-100 text-xs text-slate-500">
                            <tr>
                                <th className="py-3 pr-4">Line</th>
                                <th className="py-3 pr-4">Admission no.</th>
                                <th className="py-3 pr-4">Student</th>
                                <th className="py-3 pr-4">Date of birth</th>
                                <th className="py-3 pr-4">Gender</th>
                                <th className="py-3 pr-4">Status</th>
                                <th className="py-3">Guardian</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {visible.map((row) => (
                                <tr key={row.line} className={row.flagged ? 'bg-amber-50' : undefined}>
                                    <td className="py-3 pr-4 text-slate-500">{row.line}</td>
                                    <td className="py-3 pr-4 text-slate-700">{row.admissionNumber || <span className="text-slate-400">Auto-generated</span>}</td>
                                    <td className="py-3 pr-4 font-medium text-slate-900">{row.name}</td>
                                    <td className="py-3 pr-4 text-slate-600">{row.dateOfBirth}</td>
                                    <td className="py-3 pr-4 capitalize text-slate-600">{row.gender.replaceAll('_', ' ')}</td>
                                    <td className="py-3 pr-4 capitalize text-slate-600">{row.status}</td>
                                    <td className="py-3 text-slate-600">
                                        {row.guardianName}
                                        <span className="block text-xs text-slate-500">{row.guardianRelationship} · {row.guardianPhone}</span>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {pages > 1 && (
                    <div className="mt-4 flex items-center justify-between text-sm">
                        <p className="text-slate-500">Rows {(page - 1) * PAGE_SIZE + 1}–{Math.min(page * PAGE_SIZE, preview.rows.length)} of {preview.rows.length}</p>
                        <div className="flex items-center gap-2">
                            <button type="button" onClick={() => setPage(page - 1)} disabled={page === 1} className="rounded-lg border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50">Previous</button>
                            <span className="text-slate-500">Page {page} of {pages}</span>
                            <button type="button" onClick={() => setPage(page + 1)} disabled={page === pages} className="rounded-lg border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50">Next</button>
                        </div>
                    </div>
                )}
            </section>
        </>
    );
}