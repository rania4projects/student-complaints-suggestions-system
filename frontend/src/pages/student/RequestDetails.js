/*
 * Request Details (student): one complaint or suggestion with its responses.
 * While the status is Submitted the student can edit or delete it.
 * A Resolved or Closed complaint can be rated from 1 to 5.
 */
async function loadStudentRequest(type, id) {
    if (type === 'complaint') {
        return new Complaint((await manager.getComplaint(id)).complaint);
    }
    return new Suggestion((await manager.getSuggestion(id)).suggestion);
}

function RequestDetails({ type, id, onBack }) {
    const { data: item, error: loadError, reload } = useData(() => loadStudentRequest(type, id), null, [type, id]);
    const [editing, setEditing] = useState(false);
    const { notice, success, error } = useNotice();

    async function remove() {
        if (!confirm(`Delete this ${item.getTypeLabel().toLowerCase()}?`)) return;
        try {
            if (type === 'complaint') await manager.deleteComplaint(id);
            else await manager.deleteSuggestion(id);
            onBack();
        } catch (err) {
            error(err);
        }
    }

    if (!item) {
        return <div className="panel">{loadError ? <Message>{loadError}</Message> : 'Loading...'}</div>;
    }

    return (
        <div className="panel details-panel">
            <button className="back-button" onClick={onBack}>← Back</button>
            <div className="detail-title">
                <div>
                    <div className="eyebrow">{item.getTypeLabel().toUpperCase()} {item.getCode()}</div>
                    <h2>{item.title}</h2>
                </div>
                <StatusBadge status={item.status} />
            </div>

            <div className="detail-grid">
                <InfoCard label="Type" value={`Student ${item.getTypeLabel()}`} />
                <InfoCard label="Category" value={item.category} />
                {type === 'complaint' && <InfoCard label="Priority" value={item.priority} />}
                <InfoCard label="Date" value={item.createdAt} />
                {type === 'complaint' && <InfoCard label="Resolved" value={item.resolvedAt} />}
            </div>

            <Message notice={notice} />

            {editing ? (
                <EditRequestForm
                    item={item}
                    onCancel={() => setEditing(false)}
                    onSaved={async () => { setEditing(false); await reload(); success('Changes saved successfully.'); }}
                    onError={error}
                />
            ) : (
                <div className="description-box">
                    <h3>Description</h3>
                    <p>{item.description}</p>
                </div>
            )}

            <ResponseList responses={item.responses} />

            {item.canRate() && (
                <RatingForm complaint={item} onSaved={async () => { await reload(); success('Rating saved successfully.'); }} onError={error} />
            )}

            {item.canEdit() && !editing && (
                <div className="form-actions detail-actions">
                    <button className="secondary-button" onClick={() => setEditing(true)}>Edit</button>
                    <button className="secondary-button danger-button" onClick={remove}>Delete</button>
                </div>
            )}
        </div>
    );
}

function EditRequestForm({ item, onCancel, onSaved, onError }) {
    const categories = useCategories();
    const [form, setForm] = useState({ title: item.title, description: item.description, categoryId: item.categoryId });

    async function save(e) {
        e.preventDefault();
        try {
            if (item.getType() === 'complaint') await manager.updateComplaint(item.id, form);
            else await manager.updateSuggestion(item.id, form);
            onSaved();
        } catch (err) {
            onError(err);
        }
    }

    return (
        <form className="request-form edit-block" onSubmit={save}>
            <label>Title
                <input maxLength="180" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} required />
            </label>
            <label>Category
                <CategorySelect categories={categories} value={form.categoryId} onChange={(id) => setForm({ ...form, categoryId: id })} />
            </label>
            <label>Description
                <textarea rows="6" maxLength="3000" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} required />
            </label>
            <div className="form-actions">
                <button type="button" className="secondary-button" onClick={onCancel}>Cancel</button>
                <button className="primary-button">Save Changes</button>
            </div>
        </form>
    );
}

function RatingForm({ complaint, onSaved, onError }) {
    const [rating, setRating] = useState(Number(complaint.rating?.Rating ?? 5));
    const [comment, setComment] = useState(complaint.rating?.Comment ?? '');

    async function save(e) {
        e.preventDefault();
        try {
            await manager.rateComplaint(complaint.id, rating, comment);
            onSaved();
        } catch (err) {
            onError(err);
        }
    }

    return (
        <div className="subsection">
            <div className="subsection-title"><h3>Student Satisfaction Rating</h3></div>
            <form className="rating-form" onSubmit={save}>
                <div className="stars">
                    {[1, 2, 3, 4, 5].map((v) => (
                        <button type="button" key={v} className={v <= rating ? 'star active' : 'star'} onClick={() => setRating(v)}>★</button>
                    ))}
                </div>
                <textarea rows="3" maxLength="500" value={comment} onChange={(e) => setComment(e.target.value)} placeholder="Optional comment" />
                <button className="primary-button">Rate</button>
            </form>
        </div>
    );
}
