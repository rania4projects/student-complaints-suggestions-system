/*
 * Assign Requests: send each request to an active college staff member.
 * Unassigned requests are listed first.
 */
async function loadRequestsAndStaff() {
    const result = await manager.getAllRequests();
    return { requests: result.requests.map(toRequestObject), staff: result.staff };
}

function AssignRequests() {
    const { data, loading, error: loadError, reload } = useData(loadRequestsAndStaff, { requests: [], staff: [] });
    const { notice, success, error } = useNotice();

    const rows = data.requests.slice().sort((a, b) => Number(Boolean(a.assignedStaffId)) - Number(Boolean(b.assignedStaffId)));

    async function assign(request, staffId) {
        if (!staffId) return;
        try {
            await manager.assignRequest(request.id, request.getType(), staffId);
            success(`${request.getCode()} assigned successfully.`);
            await reload();
        } catch (err) {
            error(err);
        }
    }

    return (
        <>
            <Page title="Assign Requests" subtitle="Assign complaints and suggestions to college staff." actions={<RefreshButton onClick={reload} />} />
            <Message notice={notice} />
            <Message>{loadError}</Message>
            {!loading && data.staff.length === 0 && (
                <Message type="error">There are no active college staff accounts yet. Add one in Manage College Staff.</Message>
            )}
            <div className="table-wrap">
                <table className="requests-table">
                    <thead><tr><th>ID</th><th>Title</th><th>Type</th><th>Category</th><th>Student</th><th>Status</th><th>Assign to college staff</th></tr></thead>
                    <tbody>
                        {rows.length === 0 && <EmptyRow columns={7} loading={loading} text="No requests yet." />}
                        {rows.map((r) => (
                            <tr key={`${r.getType()}-${r.id}`}>
                                <td>{r.getCode()}</td>
                                <td className="request-title">{r.title}</td>
                                <td>{r.getTypeLabel()}</td>
                                <td>{r.category}</td>
                                <td>{r.studentName}</td>
                                <td><StatusBadge status={r.status} /></td>
                                <td>
                                    <select value={r.assignedStaffId || ''} onChange={(e) => assign(r, Number(e.target.value))}>
                                        <option value="">Select staff</option>
                                        {data.staff.map((s) => <option key={s.UserID} value={s.UserID}>{s.Name}</option>)}
                                    </select>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
