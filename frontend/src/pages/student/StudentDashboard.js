/*
 * Student Dashboard: request counts and the most recent requests.
 */

// Loads the student's complaints and suggestions as objects inside a Dashboard object.
async function loadStudentRequests() {
    const [c, s] = await Promise.all([manager.getMyComplaints(), manager.getMySuggestions()]);
    return new Dashboard(
        c.complaints.map((row) => new Complaint(row)),
        s.suggestions.map((row) => new Suggestion(row))
    );
}

function StudentDashboard({ user, onNavigate, onOpen }) {
    const { data, loading, error, reload } = useData(loadStudentRequests, new Dashboard());
    const show = (value) => (loading ? '…' : value);

    return (
        <>
            <section className="welcome">
                <div>
                    <div className="eyebrow light">STUDENT DASHBOARD</div>
                    <h2>Welcome, {user.getDisplayName()}</h2>
                    <p>Submit and track your complaints and suggestions from one place.</p>
                </div>
                <div className="welcome-icon">✓</div>
            </section>
            <Message>{error}</Message>
            <StatGrid items={[
                { icon: '▤', value: show(data.complaints.length), label: 'Student Complaints' },
                { icon: '✦', value: show(data.suggestions.length), label: 'Student Suggestions' },
                { icon: '◷', value: show(data.inProgress()), label: 'In Progress' },
                { icon: '✓', value: show(data.resolvedComplaints()), label: 'Resolved' },
            ]} />

            <Page title="Recent Requests" subtitle="Your latest complaints and suggestions." actions={<RefreshButton onClick={reload} />}>
                <RequestTable requests={data.recent(5)} loading={loading} onOpen={onOpen} />
            </Page>

            <div className="quick-grid">
                <button className="action-card" onClick={() => onNavigate('submit-complaint')}>
                    <b>Submit a Complaint</b><span>Report a problem and track its progress.</span>
                </button>
                <button className="action-card" onClick={() => onNavigate('submit-suggestion')}>
                    <b>Submit a Suggestion</b><span>Share an idea to improve student services.</span>
                </button>
                <button className="action-card" onClick={() => onNavigate('requests')}>
                    <b>My Requests</b><span>Review status, responses and resolution.</span>
                </button>
            </div>
        </>
    );
}

// Table of Complaint / Suggestion objects (used by the dashboard and My Requests).
function RequestTable({ requests, loading, onOpen }) {
    return (
        <div className="table-wrap">
            <table className="requests-table">
                <thead>
                    <tr><th>ID</th><th>Title</th><th>Type</th><th>Category</th><th>Status</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                    {requests.length === 0 && <EmptyRow columns={7} loading={loading} text="No requests yet." />}
                    {requests.map((r) => (
                        <tr key={`${r.getType()}-${r.id}`}>
                            <td>{r.getCode()}</td>
                            <td className="request-title">{r.title}</td>
                            <td>{r.getTypeLabel()}</td>
                            <td>{r.category}</td>
                            <td><StatusBadge status={r.status} /></td>
                            <td>{r.createdAt}</td>
                            <td><button className="view-button" onClick={() => onOpen(r.getType(), r.id)}>View</button></td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
