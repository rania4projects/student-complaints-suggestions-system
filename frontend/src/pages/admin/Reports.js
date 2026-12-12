/*
 * View Reports: the Analytics Dashboard from the Phase 1 wireframe.
 */
function Reports() {
    const { data: r, error, reload } = useData(() => manager.getReports(), null);

    if (!r) {
        return <div className="panel">{error ? <Message>{error}</Message> : 'Loading...'}</div>;
    }

    const s = r.stats;
    return (
        <>
            <Page title="Analytics Dashboard" subtitle="Requests, response time and staff performance." actions={<RefreshButton onClick={reload} />} />
            <StatGrid items={[
                { value: s.complaints + s.suggestions, label: 'Total Requests' },
                { value: s.openComplaints, label: 'Open Complaints' },
                { value: s.resolvedComplaints, label: 'Resolved' },
                { value: Dashboard.formatDuration(r.avgResponseMinutes), label: 'Avg Response Time' },
            ]} />

            <div className="chart-grid">
                <BarChart title="Requests by Category" rows={r.byCategory} />
                <LineChart title="Requests Over Time" rows={r.overTime} />
                <BarChart title="Complaints by Status" rows={r.byStatus.complaints} />
                <BarChart title="Suggestions by Status" rows={r.byStatus.suggestions} />
                <BarChart title="Complaints by Priority" rows={r.byPriority} />
            </div>

            <Page title="Staff Performance" subtitle={`Average resolution time: ${Dashboard.formatDuration(r.avgResolutionMinutes)}`}>
                <div className="table-wrap">
                    <table className="requests-table">
                        <thead><tr><th>Staff</th><th>Assigned</th><th>Complaints</th><th>Suggestions</th><th>Resolved</th></tr></thead>
                        <tbody>
                            {r.staffWorkload.length === 0 && <EmptyRow columns={5} text="No staff accounts yet." />}
                            {r.staffWorkload.map((w) => (
                                <tr key={w.id}>
                                    <td className="request-title">{w.name}</td>
                                    <td>{w.complaints + w.suggestions}</td>
                                    <td>{w.complaints}</td>
                                    <td>{w.suggestions}</td>
                                    <td>{w.resolved}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Page>
        </>
    );
}
