import { useState } from 'react';

export default function InternalEmailDisplay({ email, showCopy = true }) {
    const [copied, setCopied] = useState(false);

    async function copy() {
        await navigator.clipboard.writeText(email);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 1800);
    }

    return (
        <span className="inline-flex max-w-full items-center gap-2">
            <span className="break-all font-mono text-sm text-slate-900">{email}</span>
            {showCopy && <button type="button" onClick={copy} className="shrink-0 rounded-lg border border-slate-200 px-2 py-1 text-xs font-semibold text-teal-800 hover:bg-teal-50">
                {copied ? 'Copied' : 'Copy'}
            </button>}
        </span>
    );
}
