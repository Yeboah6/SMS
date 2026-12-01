export default function AccountSearch({ filters, departments, roles, onChange, onSubmit }) {
    return (
        <form onSubmit={onSubmit} className="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 xl:grid-cols-5">
            <input type="search" value={filters.search} onChange={(event) => onChange('search', event.target.value)} placeholder="Name, staff number or address" aria-label="Search staff identities" className="rounded-xl border border-slate-200 px-3 py-2 text-sm xl:col-span-2" />
            <select value={filters.department_id} onChange={(event) => onChange('department_id', event.target.value)} aria-label="Filter by department" className="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">All departments</option>
                {departments.map((department) => <option key={department.id} value={department.id}>{department.name}</option>)}
            </select>
            <select value={filters.role} onChange={(event) => onChange('role', event.target.value)} aria-label="Filter by role" className="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">All roles</option>
                {roles.map((role) => <option key={role} value={role}>{role}</option>)}
            </select>
            <div className="flex gap-2">
                <select value={filters.status} onChange={(event) => onChange('status', event.target.value)} aria-label="Filter by status" className="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <button className="rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filter</button>
            </div>
        </form>
    );
}
