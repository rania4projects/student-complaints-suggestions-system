/*
 * Staff Dashboard: assigned workload and response / resolution time.
 */
function StaffDashboard({ onNavigate }) {
    const { data: stats, error } = useData(async () => (await manager.getStaffStats()).stats, null);
    const show = (key) => (stats ? stats[key] : '…');
    const time = (key) => (stats ? Dashboard.formatDuration(stats[key]) : '…');

    return (
        <>
            <section className="welcome">
                <div>
                    <div className="eyebrow light">STAFF DASHBOARD</div>
                    <h2>Assigned workload</h2>
                    <p>Review, update and respond to requests assigned to you.</p>
                </div>
                <div className="welcome-icon">✓</div>
            </section>
            <Message>{error}</Message>
            <StatGrid items={[
                { value: show('assignedComplaints'), label: 'Assigned Complaints' },
                { value: show('assignedSuggestions'), label: 'Assigned Suggestions' },
                { value: show('openComplaints'), label: 'Open Complaints' },
                { value: show('resolvedComplaints'), label: 'Resolved Complaints' },
                { value: time('avgResponseMinutes'), label: 'Avg Response Time' },
                { value: time('avgResolutionMinutes'), label: 'Avg Resolution Time' },
            ]} />
            <div className="quick-grid">
                <button className="action-card" onClick={() => onNavigate('assigned')}>
                    <b>Assigned Requests</b><span>Manage the complaints and suggestions assigned to you.</span>
                </button>
            </div>
        </>
    );
}
