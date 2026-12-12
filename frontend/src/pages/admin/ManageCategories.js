/*
 * Manage Categories: add, edit and delete request categories.
 * A category that is used by a request cannot be deleted.
 */
function ManageCategories() {
    const { data: categories, loading, error: loadError, reload } = useData(
        async () => (await manager.getCategories()).categories.map((c) => new Category(c)), []
    );
    const [form, setForm] = useState({ name: '', description: '' });
    const [edit, setEdit] = useState(null);
    const { notice, success, error } = useNotice();

    async function run(action, doneText) {
        try {
            await action();
            success(doneText);
            await reload();
        } catch (err) {
            error(err);
        }
    }

    function add(e) {
        e.preventDefault();
        run(async () => { await manager.createCategory(form); setForm({ name: '', description: '' }); }, 'Category created successfully.');
    }

    function saveEdit(e) {
        e.preventDefault();
        run(async () => { await manager.updateCategory(edit); setEdit(null); }, 'Category updated successfully.');
    }

    function remove(category) {
        if (!confirm(`Delete category ${category.name}?`)) return;
        run(() => manager.deleteCategory(category.id), 'Category deleted successfully.');
    }

    return (
        <>
            <Page title="Manage Categories" subtitle="Categories used by complaints and suggestions." />
            <Message notice={notice} />
            <Message>{loadError}</Message>

            <div className="panel">
                <form className="form-grid" onSubmit={add}>
                    <label>Category name<input value={form.name} maxLength="100" onChange={(e) => setForm({ ...form, name: e.target.value })} required /></label>
                    <label>Description<input value={form.description} maxLength="255" onChange={(e) => setForm({ ...form, description: e.target.value })} /></label>
                    <button className="primary-button">Add Category</button>
                </form>
            </div>

            {edit && (
                <div className="panel modal-panel">
                    <h3>Edit category</h3>
                    <form className="form-grid" onSubmit={saveEdit}>
                        <label>Category name<input value={edit.name} maxLength="100" onChange={(e) => setEdit({ ...edit, name: e.target.value })} required /></label>
                        <label>Description<input value={edit.description} maxLength="255" onChange={(e) => setEdit({ ...edit, description: e.target.value })} /></label>
                        <div className="form-actions">
                            <button type="button" className="secondary-button" onClick={() => setEdit(null)}>Cancel</button>
                            <button className="primary-button">Save changes</button>
                        </div>
                    </form>
                </div>
            )}

            <div className="table-wrap">
                <table className="requests-table">
                    <thead><tr><th>ID</th><th>Name</th><th>Description</th><th>Action</th></tr></thead>
                    <tbody>
                        {categories.length === 0 && <EmptyRow columns={4} loading={loading} text="No categories yet." />}
                        {categories.map((c) => (
                            <tr key={c.id}>
                                <td>{c.id}</td>
                                <td className="request-title">{c.name}</td>
                                <td>{c.description || '—'}</td>
                                <td>
                                    <button className="view-button" onClick={() => setEdit({ id: c.id, name: c.name, description: c.description })}>Edit</button>{' '}
                                    <button className="view-button" onClick={() => remove(c)}>Delete</button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
