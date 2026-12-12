/*
 * Manage Request (staff): details of one assigned request.
 * The staff member can change priority (complaints) and status,
 * add a response, or mark the request as resolved.
 */
async function loadAssignedRequest(type, id) {
    const row = (await manager.getAssignedRequest(type, id)).request;
    return type === 'complaint' ? new Complaint(row) : new Suggestion(row);
}

function ManageRequest({ type, id, onBack }) {
    const { data: item, error: loadError, reload } = useData(() => loadAssignedRequest(type, id), null, [type, id]);
    const [message, setMessage] = useState('');
    const { notice, success, error } = useNotice();

    // Runs one staff action, then reloads the request and shows the result.
    async function run(action, doneText) {
        try {
            await action();
            await reload();
            success(doneText);
        } catch (err) {
            error(err);
        }
    }

    function sendResponse(e) {
        e.preventDefault();
        run(async () => {
            await manager.sendResponse(id, type, message);
            setMessage('');
        }, 'Response sent successfully.');
    }

    if (!item) {
        return <div className="panel">{loadError ? <Message>{loadError}</Message> : 'Loading...'}</div>;
    }

    const isComplaint = type === 'complaint';
    const statuses = (isComplaint ? Complaint.STATUSES : Suggestion.STATUSES).filter((s) => s !== 'Submitted');
    const finalStatus = isComplaint ? 'Resolved' : 'Implemented';

    return (
        <div className="panel details-panel">
            <button className="back-button" onClick={onBack}>← Back</button>
            <div className="detail-title">
                <div>
                    <div className="eyebrow">MANAGE REQUEST {item.getCode()}</div>
                    <h2>{item.title}</h2>
                </div>
                <StatusBadge status={item.status} />
            </div>

            <div className="detail-grid">
                <InfoCard label="Type" value={`Student ${item.getTypeLabel()}`} />
                <InfoCard label="Category" value={item.category} />
                <InfoCard label="Student" value={item.studentNumber ? `${item.studentName} (${item.studentNumber})` : item.studentName} />
                <InfoCard label="Date" value={item.createdAt} />
            </div>

            <Message notice={notice} />

            <div className="form-grid">
                {isComplaint && (
                    <label>Priority
                        <select value={item.priority}
                            onChange={(e) => run(() => manager.updatePriority(id, e.target.value), 'Priority updated successfully.')}>
                            {Complaint.PRIORITIES.map((p) => <option key={p}>{p}</option>)}
                        </select>
                    </label>
                )}
                <label>Status
                    <select value={item.status}
                        onChange={(e) => run(() => manager.updateRequestStatus(id, type, e.target.value), 'Status updated successfully.')}>
                        {item.status === 'Submitted' && <option disabled>Submitted</option>}
                        {statuses.map((s) => <option key={s}>{s}</option>)}
                    </select>
                </label>
            </div>

            <div className="description-box">
                <h3>Description</h3>
                <p>{item.description}</p>
            </div>

            <ResponseList responses={item.responses} />

            <form className="request-form response-form" onSubmit={sendResponse}>
                <label>Add Response
                    <textarea rows="4" maxLength="3000" value={message} onChange={(e) => setMessage(e.target.value)}
                        placeholder="Write your response here..." required />
                </label>
                <div className="form-actions">
                    {item.status !== finalStatus && (
                        <button type="button" className="secondary-button"
                            onClick={() => run(() => manager.updateRequestStatus(id, type, finalStatus), `Marked as ${finalStatus}.`)}>
                            Mark as {finalStatus}
                        </button>
                    )}
                    <button className="primary-button">Add Response</button>
                </div>
            </form>
        </div>
    );
}
