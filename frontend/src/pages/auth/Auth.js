/*
 * Login and Register page (one component, two modes).
 * Public registration always creates a Student account.
 * settings = { collegeName, allowRegistration } from the System Settings page.
 */
function Auth({ settings, onLogin }) {
    const [mode, setMode] = useState('login');
    const [form, setForm] = useState({ name: '', studentNumber: '', email: '', password: '', confirmPassword: '' });
    const [loading, setLoading] = useState(false);
    const { notice, success, error, clear } = useNotice();
    const isLogin = mode === 'login';

    function update(field, value) {
        setForm({ ...form, [field]: value });
    }

    function switchMode() {
        clear();
        setMode(isLogin ? 'register' : 'login');
    }

    async function submit(e) {
        e.preventDefault();
        clear();
        if (!isLogin && form.password !== form.confirmPassword) {
            error('Passwords do not match.');
            return;
        }
        setLoading(true);
        try {
            if (isLogin) {
                const result = await manager.login(form);
                onLogin(result.user);
            } else {
                await manager.register(form);
                // Keep the email for login; clear everything else.
                setForm({ name: '', studentNumber: '', email: form.email, password: '', confirmPassword: '' });
                setMode('login');
                success('Student account created. Please log in.');
            }
        } catch (e) {
            error(e);
        } finally {
            setLoading(false);
        }
    }

    return (
        <div className="auth-shell">
            <div className="auth-card">
                <div className="brand auth-brand">
                    <div className="brand-mark">S</div>
                    <div>
                        <b>College Complaints & Suggestions</b>
                        <small>{settings.collegeName || 'Management System'}</small>
                    </div>
                </div>
                <h1>{isLogin ? 'Login' : 'Create an Account'}</h1>
                <p className="muted">
                    {isLogin ? 'Sign in to manage your requests.' : 'Register to submit complaints and suggestions.'}
                </p>
                <Message notice={notice} />
                <form className="request-form" onSubmit={submit}>
                    {!isLogin && (
                        <>
                            <label>Full name
                                <input value={form.name} maxLength="120" onChange={(e) => update('name', e.target.value)} required />
                            </label>
                            <label>Student ID
                                <input value={form.studentNumber} maxLength="20" placeholder="S20230001"
                                    pattern="[A-Za-z0-9\-]{4,20}" title="4 to 20 letters or digits"
                                    onChange={(e) => update('studentNumber', e.target.value)} required />
                            </label>
                        </>
                    )}
                    <label>Email
                        <input type="email" value={form.email} onChange={(e) => update('email', e.target.value)} required />
                    </label>
                    <label>Password
                        <input type="password" minLength="8" value={form.password}
                            onChange={(e) => update('password', e.target.value)} required />
                    </label>
                    {!isLogin && (
                        <label>Confirm password
                            <input type="password" minLength="8" value={form.confirmPassword}
                                onChange={(e) => update('confirmPassword', e.target.value)} required />
                        </label>
                    )}
                    <button className="primary-button" disabled={loading}>
                        {loading ? 'Please wait...' : isLogin ? 'Login' : 'Register'}
                    </button>
                </form>
                {settings.allowRegistration ? (
                    <p className="auth-switch">
                        {isLogin ? "Don't have an account?" : 'Already have an account?'}{' '}
                        <button onClick={switchMode}>{isLogin ? 'Register' : 'Login'}</button>
                    </p>
                ) : (
                    <p className="auth-switch">Registration is closed. Contact the administrator for an account.</p>
                )}
            </div>
        </div>
    );
}
