/*
 * Submit Complaint / Submit Suggestion form.
 * One component for both: type="complaint" also shows the priority choice.
 */
function RequestForm({ type, onSaved }) {
    const isComplaint = type === 'complaint';
    const empty = { title: '', description: '', categoryId: null, priority: 'Medium' };
    const categories = useCategories();
    const [form, setForm] = useState(empty);
    const [saving, setSaving] = useState(false);
    const { notice, error } = useNotice();

    function update(field, value) {
        setForm({ ...form, [field]: value });
    }

    async function submit(e) {
        e.preventDefault();
        setSaving(true);
        try {
            if (isComplaint) {
                await manager.createComplaint(form);
            } else {
                const { priority, ...suggestion } = form;
                await manager.createSuggestion(suggestion);
            }
            setForm(empty);
            onSaved();
        } catch (err) {
            error(err);
        } finally {
            setSaving(false);
        }
    }

    return (
        <div className="panel form-panel">
            <Page
                title={isComplaint ? 'Submit a Student Complaint' : 'Submit a Student Suggestion'}
                subtitle={isComplaint ? 'Report a problem with a category and priority.' : 'Share an improvement idea with the college.'}
            />
            <Message notice={notice} />
            <form className="request-form" onSubmit={submit}>
                <label>Title
                    <input maxLength="180" value={form.title} onChange={(e) => update('title', e.target.value)} required />
                </label>
                <label>Category
                    <CategorySelect categories={categories} value={form.categoryId} onChange={(id) => update('categoryId', id)} />
                </label>
                {isComplaint && (
                    <fieldset>
                        <legend>Priority</legend>
                        <div className="radio-row">
                            {Complaint.PRIORITIES.map((p) => (
                                <label key={p}>
                                    <input type="radio" name="priority" checked={form.priority === p} onChange={() => update('priority', p)} />
                                    {p}
                                </label>
                            ))}
                        </div>
                    </fieldset>
                )}
                <label>Description
                    <textarea rows="7" maxLength="3000" value={form.description} onChange={(e) => update('description', e.target.value)} required />
                </label>
                <div className="form-actions">
                    <button className="primary-button" disabled={saving}>{saving ? 'Submitting...' : 'Submit'}</button>
                </div>
            </form>
        </div>
    );
}
