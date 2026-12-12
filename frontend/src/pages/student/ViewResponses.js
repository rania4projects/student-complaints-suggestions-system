/*
 * View Responses: every staff reply to the student's requests, newest first.
 */
function ViewResponses({ onOpen }) {
    const { data, loading, error, reload } = useData(async () => (await manager.getMyResponses()).responses, []);

    // Builds the request code (C001 / S001) with the same classes the rest of the SPA uses.
    const codeOf = (r) => (r.type === 'complaint' ? new Complaint({ id: r.requestId }) : new Suggestion({ id: r.requestId })).getCode();

    return (
        <>
            <Page title="Responses" subtitle="Replies from college staff to your requests." actions={<RefreshButton onClick={reload} />} />
            <Message>{error}</Message>
            <div className="table-wrap">
                <table className="requests-table">
                    <thead>
                        <tr><th>ID</th><th>Title</th><th>Response</th><th>Staff</th><th>Date</th><th></th></tr>
                    </thead>
                    <tbody>
                        {data.length === 0 && <EmptyRow columns={6} loading={loading} text="No responses yet." />}
                        {data.map((r) => (
                            <tr key={r.ResponseID}>
                                <td>{codeOf(r)}</td>
                                <td className="request-title">{r.title}</td>
                                <td>{r.Message}</td>
                                <td>{r.StaffName}</td>
                                <td>{r.CreatedAt}</td>
                                <td><button className="view-button" onClick={() => onOpen(r.type, r.requestId)}>View</button></td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
