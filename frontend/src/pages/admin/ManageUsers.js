/*
 * Manage Students / Manage College Staff (one component, two groups).
 * group="students": student accounts.
 * group="staff"   : college staff and system administrator accounts.
 * "Deactivate" is a soft delete: the account cannot log in, but its history is kept.
 */
const ROLE_LABELS = { student: 'Student', college_staff: 'College Staff', system_admin: 'System Administrator' };

function ManageUsers({ group, me }) {
    const isStudents = group === 'students';
    const defaultRole = isStudents ? 'student' : 'college_staff';
    const empty = { name: '', studentNumber: '', email: '', password: '', role: defaultRole };

    const { data: users, loading, error: loadError, reload } = useData(async () => (await manager.getUsers(group)).users, [], [group]);
    const [form, setForm] = useState(empty);
    const [edit, setEdit] = useState(null);
    const { notice, success, error } = useNotice();

    useEffect(() => { setForm(empty); setEdit(null); }, [group]);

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
        run(async () => { await manager.createUser(form); setForm(empty); }, 'Account created successfully.');
    }

    function saveEdit(e) {
        e.preventDefault();
        const data = { id: edit.id, name: edit.name, email: edit.email, password: edit.password };
        if (edit.role === 'student') data.studentNumber = edit.studentNumber;
        else data.role = edit.role;
        run(async () => { await manager.updateUser(data); setEdit(null); }, 'User updated successfully.');
    }

    function toggle(u) {
        const activate = Number(u.IsActive) !== 1;
        if (!activate && !confirm(`Deactivate ${u.Name}?`)) return;
        run(() => manager.setUserActive(u.UserID, activate), activate ? 'User activated successfully.' : 'User deactivated successfully.');
    }

    return (
        <>
            <Page
                title={isStudents ? 'Manage Students' : 'Manage College Staff'}
                subtitle={isStudents ? 'Student accounts. Students can also register on the login page.' : 'College staff and system administrator accounts.'}
            />
            <Message notice={notice} />
            <Message>{loadError}</Message>

            <div className="panel">
                <h3>{isStudents ? 'Add student' : 'Add staff member'}</h3>
                <form className="form-grid" onSubmit={add}>
                    <label>Name<input value={form.name} maxLength="120" onChange={(e) => setForm({ ...form, name: e.target.value })} required /></label>
                    {isStudents && (
                        <label>Student ID<input value={form.studentNumber} maxLength="20" placeholder="S20230001" pattern="[A-Za-z0-9\-]{4,20}"
                            onChange={(e) => setForm({ ...form, studentNumber: e.target.value })} required /></label>
                    )}
                    <label>Email<input type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} required /></label>
                    <label>Password<input type="password" minLength="8" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required /></label>
                    {!isStudents && (
                        <label>Role
                            <select value={form.role} onChange={(e) => setForm({ ...form, role: e.target.value })}>
                                <option value="college_staff">College Staff</option>
                                <option value="system_admin">System Administrator</option>
                            </select>
                        </label>
                    )}
                    <button className="primary-button">Add</button>
                </form>
            </div>

            {edit && (
                <div className="panel modal-panel">
                    <h3>Edit {edit.originalName}</h3>
                    <form className="form-grid" onSubmit={saveEdit}>
                        <label>Name<input value={edit.name} maxLength="120" onChange={(e) => setEdit({ ...edit, name: e.target.value })} required /></label>
                        {edit.role === 'student' && (
                            <label>Student ID<input value={edit.studentNumber} maxLength="20" pattern="[A-Za-z0-9\-]{4,20}"
                                onChange={(e) => setEdit({ ...edit, studentNumber: e.target.value })} required /></label>
                        )}
                        <label>Email<input type="email" value={edit.email} onChange={(e) => setEdit({ ...edit, email: e.target.value })} required /></label>
                        {edit.role !== 'student' && (
                            <label>Role
                                <select value={edit.role} onChange={(e) => setEdit({ ...edit, role: e.target.value })}>
                                    <option value="college_staff">College Staff</option>
                                    <option value="system_admin">System Administrator</option>
                                </select>
                            </label>
                        )}
                        <label>New password (optional)
                            <input type="password" minLength="8" value={edit.password} onChange={(e) => setEdit({ ...edit, password: e.target.value })} />
                        </label>
                        <div className="form-actions">
                            <button type="button" className="secondary-button" onClick={() => setEdit(null)}>Cancel</button>
                            <button className="primary-button">Save changes</button>
                        </div>
                    </form>
                </div>
            )}

            <div className="table-wrap">
                <table className="requests-table">
                    <thead><tr><th>{isStudents ? 'Student ID' : 'ID'}</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        {users.length === 0 && <EmptyRow columns={6} loading={loading} text="No accounts yet." />}
                        {users.map((u) => (
                            <tr key={u.UserID}>
                                <td>{isStudents ? u.StudentNumber || '—' : u.UserID}</td>
                                <td className="request-title">{u.Name}</td>
                                <td>{u.Email}</td>
                                <td>{ROLE_LABELS[u.Role]}</td>
                                <td>{Number(u.IsActive) === 1 ? 'Active' : 'Deactivated'}</td>
                                <td>
                                    <button className="view-button"
                                        onClick={() => setEdit({ id: u.UserID, originalName: u.Name, name: u.Name, studentNumber: u.StudentNumber || '', email: u.Email, role: u.Role, password: '' })}>
                                        Edit
                                    </button>{' '}
                                    {u.UserID !== me && (
                                        <button className="view-button" onClick={() => toggle(u)}>
                                            {Number(u.IsActive) === 1 ? 'Deactivate' : 'Activate'}
                                        </button>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
