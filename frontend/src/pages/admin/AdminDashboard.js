/*
 * System Administrator Dashboard: totals and the most recent requests.
 */

// Turns a row from PHP into a Complaint or Suggestion object.
function toRequestObject(row) {
    return row.type === 'complaint' ? new Complaint(row) : new Suggestion(row);
}

function AdminDashboard({ onNavigate }) {
    const { data, loading, error, reload } = useData(async () => {
        const result = await manager.getAdminDashboard();
        return { stats: result.stats, recent: result.recent.map(toRequestObject) };
    }, null);
    const s = data?.stats;
    const show = (value) => (s ? value : '…');

    return (
        <>
            <section className="welcome">
                <div>
                    <div className="eyebrow light">SYSTEM ADMINISTRATOR DASHBOARD</div>
                    <h2>System overview</h2>
                    <p>Manage users, categories, assignments and request records.</p>
                </div>
                <div className="welcome-icon">✓</div>
            </section>
            <Message>{error}</Message>
            <StatGrid items={[
                { value: show(s?.students), label: 'Students' },
                { value: show(s?.categories), label: 'Categories' },
                { value: show(s?.resolvedComplaints), label: 'Resolved' },
                { value: show(s?.openComplaints + s?.openSuggestions), label: 'Open Requests' },
            ]} />

            <Page title="Recent Requests" subtitle="The five newest complaints and suggestions." actions={<RefreshButton onClick={reload} />}>
                <div className="table-wrap">
                    <table className="requests-table">
                        <thead><tr><th>ID</th><th>Title</th><th>Type</th><th>Student</th><th>Status</th><th>Assigned staff</th></tr></thead>
                        <tbody>
                            {(!data || data.recent.length === 0) && <EmptyRow columns={6} loading={loading} text="No requests yet." />}
                            {data?.recent.map((r) => (
                                <tr key={`${r.getType()}-${r.id}`}>
                                    <td>{r.getCode()}</td>
                                    <td className="request-title">{r.title}</td>
                                    <td>{r.getTypeLabel()}</td>
                                    <td>{r.studentName}</td>
                                    <td><StatusBadge status={r.status} /></td>
                                    <td>{r.staffName || 'Unassigned'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Page>

            <div className="quick-grid">
                <button className="action-card" onClick={() => onNavigate('assign')}>
                    <b>Assign Requests</b><span>Send new requests to college staff.</span>
                </button>
                <button className="action-card" onClick={() => onNavigate('reports')}>
                    <b>View Reports</b><span>Analytics and staff performance.</span>
                </button>
                <button className="action-card" onClick={() => onNavigate('categories')}>
                    <b>Manage Categories</b><span>Add, edit and delete categories.</span>
                </button>
            </div>
        </>
    );
}
