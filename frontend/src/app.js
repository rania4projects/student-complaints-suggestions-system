/*
 * App: the root of the Single Page Application.
 * It checks the session, shows the login page or the role's pages,
 * and switches pages without reloading the browser.
 */
function App() {
    const [user, setUser] = useState(null);        // a Student, Staff or Administrator object
    const [checking, setChecking] = useState(true);
    const [view, setView] = useState('dashboard');
    const [selected, setSelected] = useState(null); // { type, id } of the opened request
    const [settings, setSettings] = useState({ collegeName: '', allowRegistration: true });

    // Public settings (college name, registration on/off) from the System Settings page.
    function loadSettings() {
        manager.getPublicSettings().then((result) => setSettings(result.settings)).catch(() => {});
    }
    useEffect(loadSettings, []);

    // On page load: is someone already signed in?
    useEffect(() => {
        manager.getSession()
            .then((result) => { if (result.authenticated) setUser(User.fromData(result.user)); })
            .catch(() => {})
            .finally(() => setChecking(false));
    }, []);

    // jQuery effect: scroll to the top when the page changes.
    useEffect(() => { UiEffects.scrollToTop(); }, [view, selected]);

    function navigate(nextView) {
        setSelected(null);
        setView(nextView);
    }

    function openRequest(type, id) {
        setSelected({ type, id });
        setView(user.hasRole('college_staff') ? 'manage-request' : 'request-details');
    }

    async function logout() {
        try { await manager.logout(); } catch (e) { /* already signed out */ }
        setUser(null);
        navigate('dashboard');
    }

    if (checking) {
        return <div className="loading-screen">Loading Student Feedback System...</div>;
    }
    if (!user) {
        return <Auth settings={settings} onLogin={(data) => { setUser(User.fromData(data)); navigate('dashboard'); }} />;
    }

    const updateUser = (data) => setUser(User.fromData(data));
    const pages = {
        student: {
            'dashboard': () => <StudentDashboard user={user} onNavigate={navigate} onOpen={openRequest} />,
            'submit-complaint': () => <RequestForm key="complaint" type="complaint" onSaved={() => navigate('requests')} />,
            'submit-suggestion': () => <RequestForm key="suggestion" type="suggestion" onSaved={() => navigate('requests')} />,
            'requests': () => <MyRequests onOpen={openRequest} />,
            'request-details': () => <RequestDetails type={selected.type} id={selected.id} onBack={() => navigate('requests')} />,
            'responses': () => <ViewResponses onOpen={openRequest} />,
        },
        college_staff: {
            'dashboard': () => <StaffDashboard onNavigate={navigate} />,
            'assigned': () => <AssignedRequests onOpen={openRequest} />,
            'manage-request': () => <ManageRequest type={selected.type} id={selected.id} onBack={() => navigate('assigned')} />,
        },
        system_admin: {
            'dashboard': () => <AdminDashboard onNavigate={navigate} />,
            'students': () => <ManageUsers group="students" me={user.id} />,
            'staff': () => <ManageUsers group="staff" me={user.id} />,
            'categories': () => <ManageCategories />,
            'assign': () => <AssignRequests />,
            'all-requests': () => <AllRequests />,
            'reports': () => <Reports />,
            'settings': () => <SystemSettings onSaved={loadSettings} />,
        },
    };

    const rolePages = pages[user.role] || {};
    const needsRequest = view === 'request-details' || view === 'manage-request';
    const renderPage = needsRequest && !selected ? null : rolePages[view];
    const content = renderPage ? renderPage() : <Profile user={user} onUpdate={updateUser} />;

    return (
        <Layout user={user} collegeName={settings.collegeName} currentView={view} onNavigate={navigate} onLogout={logout}>
            {content}
        </Layout>
    );
}

ReactDOM.createRoot(document.getElementById('root')).render(<App />);
