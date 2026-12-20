import { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';

const STATUSES = [
    ['todo', 'To do'],
    ['in_progress', 'In progress'],
    ['done', 'Done'],
];
const PRIORITIES = ['low', 'medium', 'high'];

const csrf = document.querySelector('meta[name="csrf-token"]').content;
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
const formatDate = (value) =>
    value
        ? new Date(value).toLocaleDateString('en-GB', {
              day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC',
          })
        : '-';

// waits until the user stops typing before we call the API
function useDebounce(value, delay = 400) {
    const [debounced, setDebounced] = useState(value);
    useEffect(() => {
        const timer = setTimeout(() => setDebounced(value), delay);
        return () => clearTimeout(timer);
    }, [value, delay]);
    return debounced;
}

function MyTasks({ api }) {
    const [filters, setFilters] = useState({ search: '', status: '', priority: '' });
    const [page, setPage] = useState(1);
    const [tasks, setTasks] = useState([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1 });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [message, setMessage] = useState('');

    const search = useDebounce(filters.search);

    // Load tasks from the API whenever the page or a filter changes
    useEffect(() => {
        const controller = new AbortController();
        const params = new URLSearchParams({ page });
        if (search) params.set('search', search);
        if (filters.status) params.set('status', filters.status);
        if (filters.priority) params.set('priority', filters.priority);

        setLoading(true);

        fetch(`${api}/my-tasks?${params}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: controller.signal,
        })
            .then((res) => {
                if (res.status === 401) {
                    window.location.href = '/login';
                    throw new Error('Please log in again.');
                }
                if (!res.ok) throw new Error('Could not load tasks.');
                return res.json();
            })
            .then((json) => {
                setTasks(json.data);
                setMeta(json.meta);
                setError('');
            })
            .catch((err) => {
                if (err.name !== 'AbortError') setError(err.message);
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });

        return () => controller.abort();
    }, [api, page, search, filters.status, filters.priority]);

    function updateFilter(name, value) {
        setFilters((prev) => ({ ...prev, [name]: value }));
        setPage(1);
    }

    function resetFilters() {
        setFilters({ search: '', status: '', priority: '' });
        setPage(1);
    }

    async function changeStatus(task, status) {
        setMessage('');
        const res = await fetch(`${api}/projects/${task.project_id}/tasks/${task.id}/status`, {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ status }),
        });

        if (!res.ok) {
            setError('Could not update the status.');
            return;
        }

        setError('');
        setMessage('Status updated.');
        setTasks((prev) => prev.map((t) => (t.id === task.id ? { ...t, status } : t)));
    }

    return (
        <div className="card">
            <div className="filter-form">
                <div>
                    <label htmlFor="search">Search title</label>
                    <input
                        id="search"
                        type="text"
                        placeholder="Search..."
                        value={filters.search}
                        onChange={(e) => updateFilter('search', e.target.value)}
                    />
                </div>
                <div>
                    <label htmlFor="status">Status</label>
                    <select
                        id="status"
                        value={filters.status}
                        onChange={(e) => updateFilter('status', e.target.value)}
                    >
                        <option value="">All</option>
                        {STATUSES.map(([value, label]) => (
                            <option key={value} value={value}>{label}</option>
                        ))}
                    </select>
                </div>
                <div>
                    <label htmlFor="priority">Priority</label>
                    <select
                        id="priority"
                        value={filters.priority}
                        onChange={(e) => updateFilter('priority', e.target.value)}
                    >
                        <option value="">All</option>
                        {PRIORITIES.map((p) => (
                            <option key={p} value={p}>{cap(p)}</option>
                        ))}
                    </select>
                </div>
                <div className="filter-actions">
                    <button type="button" className="btn btn-sm btn-secondary" onClick={resetFilters}>
                        Reset
                    </button>
                </div>
            </div>

            {message && <div className="alert alert-success">{message}</div>}
            {error && <div className="error">{error}</div>}
            {loading && <p className="muted">Loading...</p>}

            {!loading && tasks.length === 0 && <p className="muted">No tasks found.</p>}

            {tasks.length > 0 && (
                <table className="table-stack">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Project</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Tags</th>
                            <th>Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        {tasks.map((task) => (
                            <tr key={task.id}>
                                <td data-label="Title">
                                    <a href={`/projects/${task.project_id}/tasks/${task.id}`}>{task.title}</a>
                                </td>
                                <td data-label="Project">{task.project?.name}</td>
                                <td data-label="Status">
                                    <select
                                        value={task.status}
                                        onChange={(e) => changeStatus(task, e.target.value)}
                                    >
                                        {STATUSES.map(([value, label]) => (
                                            <option key={value} value={value}>{label}</option>
                                        ))}
                                    </select>
                                </td>
                                <td data-label="Priority">{cap(task.priority)}</td>
                                <td data-label="Tags">
                                    <span>
                                        {(task.tags ?? []).map((tag) => (
                                            <span key={tag.id} className="badge">{tag.name}</span>
                                        ))}
                                    </span>
                                </td>
                                <td data-label="Due">{formatDate(task.due_date)}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}

            {meta.last_page > 1 && (
                <div className="actions pager">
                    <button
                        type="button"
                        className="btn btn-sm btn-secondary"
                        disabled={page <= 1}
                        onClick={() => setPage(page - 1)}
                    >
                        Previous
                    </button>
                    <span className="muted">Page {meta.current_page} of {meta.last_page}</span>
                    <button
                        type="button"
                        className="btn btn-sm btn-secondary"
                        disabled={page >= meta.last_page}
                        onClick={() => setPage(page + 1)}
                    >
                        Next
                    </button>
                </div>
            )}
        </div>
    );
}

const el = document.getElementById('my-tasks-app');
createRoot(el).render(<MyTasks api={el.dataset.api} />);