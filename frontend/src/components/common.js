/*
 * Shared React helpers and small components used by every page.
 * This file is loaded before the pages, so the names below are available to all of them.
 */
const { useState, useEffect } = React;

// One RequestManager object for the whole SPA (it keeps the CRF token).
const manager = new RequestManager();

/* ---------------------------------------------------------------- hooks */

// Loads data from PHP when the page opens. Returns the data, loading flag, error and reload().
function useData(loader, initialValue, deps = []) {
    const [data, setData] = useState(initialValue);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    async function reload() {
        setLoading(true);
        setError('');
        try {
            setData(await loader());
        } catch (e) {
            setError(e.message);
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { reload(); }, deps);
    return { data, loading, error, reload };
}

// A success or error message shown at the top of a page section.
function useNotice() {
    const [notice, setNotice] = useState(null);
    return {
        notice,
        success: (text) => setNotice({ type: 'success', text }),
        error: (e) => setNotice({ type: 'error', text: e.message || String(e) }),
        clear: () => setNotice(null),
    };
}

// Category objects loaded from the CATEGORIES table.
function useCategories() {
    const { data } = useData(
        async () => (await manager.getCategoryList()).categories.map((c) => new Category(c)),
        []
    );
    return data;
}

/* ----------------------------------------------------------- components */

function Message({ notice, type = 'error', children }) {
    useEffect(() => { UiEffects.highlightMessages(); }, [notice, children]);
    if (notice) {
        return <div className={`notice ${notice.type}`}>{notice.text}</div>;
    }
    return children ? <div className={`notice ${type}`}>{children}</div> : null;
}

function Page({ title, subtitle, actions, children }) {
    return (
        <>
            <div className="section-heading">
                <div>
                    <h2>{title}</h2>
                    {subtitle && <p>{subtitle}</p>}
                </div>
                {actions}
            </div>
            {children}
        </>
    );
}

function RefreshButton({ onClick }) {
    return <button className="text-button" onClick={onClick}>Refresh</button>;
}

function StatGrid({ items }) {
    return (
        <div className="stats-grid">
            {items.map((item) => (
                <div className="stat-card" key={item.label}>
                    <div className="stat-icon">{item.icon || '•'}</div>
                    <div>
                        <strong>{item.value}</strong>
                        <span>{item.label}</span>
                    </div>
                </div>
            ))}
        </div>
    );
}

function StatusBadge({ status }) {
    return <span className={`status ${String(status).toLowerCase().replaceAll(' ', '-')}`}>{status}</span>;
}

function InfoCard({ label, value }) {
    return (
        <div className="info-card">
            <small>{label}</small>
            <b>{value || '—'}</b>
        </div>
    );
}

// Table row shown while loading or when there is nothing to show.
function EmptyRow({ columns, loading, text }) {
    return (
        <tr>
            <td colSpan={columns} className="empty-state">{loading ? 'Loading...' : text}</td>
        </tr>
    );
}

function CategorySelect({ categories, value, onChange }) {
    return (
        <select value={value || ''} onChange={(e) => onChange(Number(e.target.value))} required>
            <option value="" disabled>Select category</option>
            {categories.map((c) => (
                <option key={c.id} value={c.id}>{c.name}</option>
            ))}
        </select>
    );
}

function ResponseList({ responses }) {
    return (
        <div className="subsection">
            <div className="subsection-title">
                <h3>Responses</h3>
                <span>{responses.length}</span>
            </div>
            {responses.length === 0 && <p className="muted-line">No staff response yet.</p>}
            {responses.map((r) => (
                <div className="response-card" key={r.ResponseID}>
                    <div>
                        <b>{r.StaffName}</b>
                        <small>{r.CreatedAt}</small>
                    </div>
                    <p>{r.Message}</p>
                </div>
            ))}
        </div>
    );
}

// Horizontal bar chart: rows = [{ label, total }].
function BarChart({ title, rows }) {
    const max = Math.max(1, ...rows.map((r) => r.total));
    return (
        <div className="panel chart-panel">
            <h3>{title}</h3>
            {rows.length === 0 && <p className="muted-line">No data yet.</p>}
            {rows.map((r) => (
                <div className="bar-row" key={r.label}>
                    <span className="bar-label">{r.label}</span>
                    <div className="bar-track">
                        <div className="bar-fill" style={{ width: `${(r.total / max) * 100}%` }} />
                    </div>
                    <b>{r.total}</b>
                </div>
            ))}
        </div>
    );
}

// Line chart drawn with SVG: rows = [{ label: 'YYYY-MM', total }].
function LineChart({ title, rows }) {
    const width = 420, height = 170, pad = 28;
    const max = Math.max(1, ...rows.map((r) => r.total));
    const step = rows.length > 1 ? (width - pad * 2) / (rows.length - 1) : 0;
    const points = rows.map((r, i) => [pad + i * step, height - pad - (r.total / max) * (height - pad * 2)]);
    const monthName = (label) => new Date(`${label}-01T00:00:00`).toLocaleString('en', { month: 'short' });

    return (
        <div className="panel chart-panel">
            <h3>{title}</h3>
            <svg className="line-chart" viewBox={`0 0 ${width} ${height}`} role="img" aria-label={title}>
                <line x1={pad} y1={height - pad} x2={width - pad} y2={height - pad} className="axis" />
                <polyline points={points.map((p) => p.join(',')).join(' ')} className="line" />
                {points.map(([x, y], i) => (
                    <g key={rows[i].label}>
                        <circle cx={x} cy={y} r="4" className="dot" />
                        <text x={x} y={y - 9} textAnchor="middle" className="value">{rows[i].total}</text>
                        <text x={x} y={height - 8} textAnchor="middle" className="month">{monthName(rows[i].label)}</text>
                    </g>
                ))}
            </svg>
        </div>
    );
}
