/*
 * Assigned Requests: the staff member's queue. "Manage" opens the Manage Request page.
 */
async function loadAssignedRequests() {
    const result = await manager.getAssigned();
    return [
        ...result.complaints.map((row) => new Complaint(row)),
        ...result.suggestions.map((row) => new Suggestion(row)),
    ].sort((a, b) => String(b.createdAt).localeCompare(String(a.createdAt)));
}

function AssignedRequests({ onOpen }) {
    const { data, loading, error, reload } = useData(loadAssignedRequests, []);

    return (
        <>
            <Page title="Assigned Requests" subtitle="Only requests assigned to your account are shown." actions={<RefreshButton onClick={reload} />} />
            <Message>{error}</Message>
            <div className="table-wrap">
                <table className="requests-table">
                    <thead>
                        <tr><th>ID</th><th>Type</th><th>Student</th><th>Title</th><th>Category</th><th>Priority</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        {data.length === 0 && <EmptyRow columns={8} loading={loading} text="No assigned requests." />}
                        {data.map((r) => (
                            <tr key={`${r.getType()}-${r.id}`}>
                                <td>{r.getCode()}</td>
                                <td>{r.getTypeLabel()}</td>
                                <td>{r.studentName}</td>
                                <td className="request-title">{r.title}</td>
                                <td>{r.category}</td>
                                <td>{r.priority || '—'}</td>
                                <td><StatusBadge status={r.status} /></td>
                                <td><button className="view-button" onClick={() => onOpen(r.getType(), r.id)}>Manage</button></td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
