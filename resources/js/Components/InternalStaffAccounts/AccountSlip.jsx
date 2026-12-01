import InternalEmailDisplay from './InternalEmailDisplay';

export default function AccountSlip({ slip }) {
    return (
        <section className="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm print:border-0 print:shadow-none">
            <p className="text-center text-xs font-semibold uppercase tracking-[0.18em] text-teal-800">{slip.schoolName}</p>
            <h1 className="mt-3 text-center text-2xl font-bold text-slate-950">Staff sign-in identity</h1>
            <dl className="mt-8 grid gap-5">
                <div><dt className="text-xs font-medium text-slate-500">Staff member</dt><dd className="mt-1 font-semibold text-slate-900">{slip.staffName}</dd></div>
                {slip.staffNumber && <div><dt className="text-xs font-medium text-slate-500">Staff number</dt><dd className="mt-1 text-slate-900">{slip.staffNumber}</dd></div>}
                <div><dt className="text-xs font-medium text-slate-500">Internal school address</dt><dd className="mt-1"><InternalEmailDisplay email={slip.internalEmail} showCopy={false} /></dd></div>
            </dl>
            <p className="mt-8 rounded-xl bg-slate-50 p-4 text-sm leading-6 text-slate-600 print:bg-white">
                This is an internal sign-in identity, not an email inbox. Use it with your existing school account password. Never share your password.
            </p>
        </section>
    );
}
