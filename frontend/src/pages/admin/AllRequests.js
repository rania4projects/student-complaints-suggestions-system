/*
 * All Requests (system records): every request with search, type and status filters.
 */
function AllRequests() {
    const { data, loading, error, reload } = useData(loadRequestsAndStaff, { requests: [], staff: [] });
    const [search, setSearch] = useState('');
    const [type, setType] = useState('all');
    const [status, setStatus] = useState('all');

    const statuses = [...new Set(data.requests.map((r) => r.status))];
    const text = search.trim().toLowerCase();
    const rows = data.requests.filter((r) =>
        (type === 'all' || r.getType() === type) &&
        (status === 'all' || r.status === status) &&
        (!text || `${r.getCode()} ${r.title} ${r.studentName}`.toLowerCase().includes(text))
    );

    return (
        <>
            <Page title="All Requests" subtitle="System-wide records with filters." actions={<RefreshButton onClick={reload} />} />
            <Message>{error}</Message>
            <div className="panel">
                <div className="form-grid">
                    <label>Search<input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="ID, title or student name" /></label>
                    <label>Type
                        <select value={type} onChange={(e) => setType(e.target.value)}>
                            <option value="all">All</option>
                            <option value="complaint">Complaints</option>
                            <option value="suggestion">Suggestions</option>
                        </select>
                    </label>
                    <label>Status
                        <select value={status} onChange={(e) => setStatus(e.target.value)}>
                            <option value="all">All</option>
                            {statuses.map((s) => <option key={s}>{s}</option>)}
                        </select>
                    </label>
                </div>
            </div>
            <div className="table-wrap">
                <table className="requests-table">
                    <thead><tr><th>ID</th><th>Type</th><th>Student</th><th>Title</th><th>Category</th><th>Priority</th><th>Status</th><th>Assigned staff</th><th>Date</th></tr></thead>
                    <tbody>
                        {rows.length === 0 && <EmptyRow columns={9} loading={loading} text="No matching requests." />}
                        {rows.map((r) => (
                            <tr key={`${r.getType()}-${r.id}`}>
                                <td>{r.getCode()}</td>
                                <td>{r.getTypeLabel()}</td>
                                <td>{r.studentName}</td>
                                <td className="request-title">{r.title}</td>
                                <td>{r.category}</td>
                                <td>{r.priority || '—'}</td>
                                <td><StatusBadge status={r.status} /></td>
                                <td>{r.staffName || 'Unassigned'}</td>
                                <td>{r.createdAt}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
