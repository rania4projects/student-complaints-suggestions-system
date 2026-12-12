/*
 * My Profile page (all roles): edit name and change password.
 */
function Profile({ user, onUpdate }) {
    const [name, setName] = useState(user.name);
    const [pw, setPw] = useState({ current: '', next: '', confirm: '' });
    const nameNotice = useNotice();
    const pwNotice = useNotice();

    async function saveName(e) {
        e.preventDefault();
        try {
            const result = await manager.updateProfile(name);
            onUpdate(result.user);
            nameNotice.success('Profile updated successfully.');
        } catch (err) {
            nameNotice.error(err);
        }
    }

    async function savePassword(e) {
        e.preventDefault();
        if (pw.next !== pw.confirm) {
            pwNotice.error('New passwords do not match.');
            return;
        }
        try {
            await manager.changePassword(pw.current, pw.next);
            setPw({ current: '', next: '', confirm: '' });
            pwNotice.success('Password changed successfully.');
        } catch (err) {
            pwNotice.error(err);
        }
    }

    return (
        <>
            <div className="panel">
                <div className="profile-heading">
                    <div className="profile-avatar">{user.getInitial()}</div>
                    <div>
                        <h2>{user.getDisplayName()}</h2>
                        <p>{user.email}</p>
                    </div>
                </div>
                <div className="detail-grid">
                    <InfoCard label="Role" value={user.getRoleLabel()} />
                    {user.hasRole('student')
                        ? <InfoCard label="Student ID" value={user.studentNumber} />
                        : <InfoCard label="User ID" value={user.id} />}
                </div>
            </div>

            <div className="panel">
                <Page title="Edit profile" subtitle="Change the name shown across the system." />
                <Message notice={nameNotice.notice} />
                <form className="form-grid" onSubmit={saveName}>
                    <label>Full name
                        <input value={name} maxLength="120" onChange={(e) => setName(e.target.value)} required />
                    </label>
                    <button className="primary-button">Save name</button>
                </form>
            </div>

            <div className="panel">
                <Page title="Change password" subtitle="Use at least 8 characters." />
                <Message notice={pwNotice.notice} />
                <form className="form-grid" onSubmit={savePassword}>
                    <label>Current password
                        <input type="password" value={pw.current} onChange={(e) => setPw({ ...pw, current: e.target.value })} required />
                    </label>
                    <label>New password
                        <input type="password" minLength="8" value={pw.next} onChange={(e) => setPw({ ...pw, next: e.target.value })} required />
                    </label>
                    <label>Confirm new password
                        <input type="password" minLength="8" value={pw.confirm} onChange={(e) => setPw({ ...pw, confirm: e.target.value })} required />
                    </label>
                    <button className="primary-button">Change password</button>
                </form>
            </div>
        </>
    );
}
