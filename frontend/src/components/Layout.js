/*
 * Layout: sidebar menu + top bar around every page.
 * The menu comes from the user object (polymorphism: Student, Staff and
 * Administrator each return their own getMenu()).
 */
function Layout({ user, collegeName, currentView, onNavigate, onLogout, children }) {
    const menu = user.getMenu();
    const current = menu.find(([key]) => key === currentView);
    const extraTitles = { 'request-details': 'Request Details', 'manage-request': 'Manage Request' };

    return (
        <div className="app-shell">
            <aside className="sidebar">
                <div className="brand">
                    <div className="brand-mark">S</div>
                    <div>
                        <b>Student Feedback</b>
                        <small>{collegeName || 'Complaints & Suggestions'}</small>
                    </div>
                </div>
                <div className="student-mini">
                    <div className="profile-avatar">{user.getInitial()}</div>
                    <div>
                        <b>{user.getDisplayName()}</b>
                        <span>{user.getRoleLabel()}</span>
                    </div>
                </div>
                <nav>
                    {menu.map(([key, label]) => (
                        <button
                            key={key}
                            className={`nav-link ${currentView === key ? 'active' : ''}`}
                            onClick={() => onNavigate(key)}
                        >
                            {label}
                        </button>
                    ))}
                </nav>
                <button className="logout-link" onClick={onLogout}>Logout</button>
                <div className="sidebar-note">Role-based access is enforced by the PHP CRF Middleware.</div>
            </aside>
            <main className="main-area">
                <div className="topbar">
                    <div>
                        <div className="eyebrow">{user.getRoleLabel()}</div>
                        <h1>{current ? current[1] : extraTitles[currentView] || 'My Profile'}</h1>
                    </div>
                    <div className="top-user">{user.email}</div>
                </div>
                {children}
            </main>
        </div>
    );
}
