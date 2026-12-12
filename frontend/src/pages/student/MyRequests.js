/*
 * My Requests: all of the student's requests, with tabs
 * All / Student Complaints / Student Suggestions (as in the Phase 1 wireframe).
 */
function MyRequests({ onOpen }) {
    const { data, loading, error, reload } = useData(loadStudentRequests, new Dashboard());
    const [tab, setTab] = useState('all');

    const tabs = [
        ['all', 'All', data.allRequests()],
        ['complaint', 'Student Complaints', data.complaints],
        ['suggestion', 'Student Suggestions', data.suggestions],
    ];
    const rows = tabs.find(([key]) => key === tab)[2]
        .slice()
        .sort((a, b) => String(b.createdAt).localeCompare(String(a.createdAt)));

    return (
        <>
            <Page title="My Requests" subtitle="Track the status of everything you submitted." actions={<RefreshButton onClick={reload} />} />
            <Message>{error}</Message>
            <div className="tabs">
                {tabs.map(([key, label, list]) => (
                    <button key={key} className={`tab ${tab === key ? 'active' : ''}`} onClick={() => setTab(key)}>
                        {label} <span>{list.length}</span>
                    </button>
                ))}
            </div>
            <RequestTable requests={rows} loading={loading} onOpen={onOpen} />
        </>
    );
}
