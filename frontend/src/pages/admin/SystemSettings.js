/*
 * System Settings (administrator): college name, student registration on/off,
 * and the most open requests one student may have.
 */
function SystemSettings({ onSaved }) {
    const [form, setForm] = useState(null);
    const { error: loadError } = useData(async () => {
        const s = (await manager.getSettings()).settings;
        setForm({
            collegeName: s.college_name,
            allowRegistration: s.allow_registration === '1',
            maxOpenRequests: Number(s.max_open_requests),
        });
        return s;
    }, null);
    const { notice, success, error } = useNotice();

    async function save(e) {
        e.preventDefault();
        try {
            await manager.saveSettings(form);
            success('Settings saved successfully.');
            onSaved();
        } catch (err) {
            error(err);
        }
    }

    if (!form) {
        return <div className="panel">{loadError ? <Message>{loadError}</Message> : 'Loading...'}</div>;
    }

    return (
        <div className="panel form-panel">
            <Page title="System Settings" subtitle="Settings that apply to every user." />
            <Message notice={notice} />
            <form className="request-form" onSubmit={save}>
                <label>College name
                    <input value={form.collegeName} maxLength="120" onChange={(e) => setForm({ ...form, collegeName: e.target.value })} required />
                </label>
                <label className="check-row">
                    <input type="checkbox" checked={form.allowRegistration}
                        onChange={(e) => setForm({ ...form, allowRegistration: e.target.checked })} />
                    Allow students to register on the login page
                </label>
                <label>Most open requests per student (0 = no limit)
                    <input type="number" min="0" max="100" value={form.maxOpenRequests}
                        onChange={(e) => setForm({ ...form, maxOpenRequests: Number(e.target.value) })} required />
                </label>
                <div className="form-actions">
                    <button className="primary-button">Save Settings</button>
                </div>
            </form>
        </div>
    );
}
