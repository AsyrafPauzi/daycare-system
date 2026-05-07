import { useCallback, useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { client, setAuthToken } from './api';
import { ErrorBoundary } from './ErrorBoundary';
import { AppLayout } from './components/AppLayout';
import { CommsPanel } from './components/CommsPanel';
import { LearningPanel } from './components/LearningPanel';
import { LoginPage } from './components/LoginPage';
import { MorePanel } from './components/MorePanel';

export function App() {
    const [email, setEmail] = useState('admin@demo-preschool.test');
    const [password, setPassword] = useState('password');
    const [error, setError] = useState(null);
    const [loading, setLoading] = useState(false);
    const [user, setUser] = useState(null);
    const [announcements, setAnnouncements] = useState([]);
    const [myChildren, setMyChildren] = useState([]);
    const [attendanceByChild, setAttendanceByChild] = useState({});
    const [teacherRoster, setTeacherRoster] = useState(null);
    const [assistReason, setAssistReason] = useState('');
    const [tab, setTab] = useState('home');
    const [actionError, setActionError] = useState(null);
    const [myInvoices, setMyInvoices] = useState([]);
    const [staffInvoices, setStaffInvoices] = useState([]);
    const [commsIncidents, setCommsIncidents] = useState([]);
    const [commsTickets, setCommsTickets] = useState([]);
    const [commsThreads, setCommsThreads] = useState([]);
    const [learningDiary, setLearningDiary] = useState([]);
    const [learningCurriculum, setLearningCurriculum] = useState([]);
    const [learningAppraisals, setLearningAppraisals] = useState([]);
    const [learningGallery, setLearningGallery] = useState([]);

    const loadAttendanceForParent = useCallback(async (orgId, children) => {
        const next = {};
        await Promise.all(
            (children ?? []).map(async (c) => {
                const r = await client.get(
                    `/organizations/${orgId}/children/${c.id}/attendance-events?per_page=10`
                );
                next[c.id] = r.data.data ?? [];
            })
        );
        setAttendanceByChild(next);
    }, []);

    const loadTeacherRoster = useCallback(async (orgId) => {
        const br = await client.get(`/organizations/${orgId}/branches`);
        const branches = br.data.data ?? [];
        if (branches.length === 0) {
            setTeacherRoster(null);
            return null;
        }
        const b = branches[0];
        const roomsRes = await client.get(`/organizations/${orgId}/branches/${b.id}/rooms`);
        const rooms = roomsRes.data.data ?? [];
        if (rooms.length === 0) {
            setTeacherRoster(null);
            return null;
        }
        const room = rooms[0];
        const rosterRes = await client.get(
            `/organizations/${orgId}/branches/${b.id}/rooms/${room.id}/enrolled-children`
        );
        const roster = {
            branchId: b.id,
            roomId: room.id,
            roomName: room.name,
            children: rosterRes.data.data ?? [],
        };
        setTeacherRoster(roster);
        return roster;
    }, []);

    const loadOrgFeed = useCallback(
        async (u) => {
            if (!u) {
                setAnnouncements([]);
                setMyChildren([]);
                setAttendanceByChild({});
                setTeacherRoster(null);
                setMyInvoices([]);
                setStaffInvoices([]);
                setCommsIncidents([]);
                setCommsTickets([]);
                setCommsThreads([]);
                setLearningDiary([]);
                setLearningCurriculum([]);
                setLearningAppraisals([]);
                setLearningGallery([]);
                return;
            }
            if (!u.organization_id) {
                setAnnouncements([]);
                setMyChildren([]);
                setAttendanceByChild({});
                setTeacherRoster(null);
                setMyInvoices([]);
                setStaffInvoices([]);
                setCommsIncidents([]);
                setCommsTickets([]);
                setCommsThreads([]);
                setLearningDiary([]);
                setLearningCurriculum([]);
                setLearningAppraisals([]);
                setLearningGallery([]);
                return;
            }
            if (u.organization?.subscription_status === 'suspended') {
                setAnnouncements([]);
                setMyChildren([]);
                setAttendanceByChild({});
                setTeacherRoster(null);
                setMyInvoices([]);
                setStaffInvoices([]);
                setCommsIncidents([]);
                setCommsTickets([]);
                setCommsThreads([]);
                setLearningDiary([]);
                setLearningCurriculum([]);
                setLearningAppraisals([]);
                setLearningGallery([]);
                return;
            }
            const ann = await client.get(`/organizations/${u.organization_id}/announcements`);
            setAnnouncements(ann.data.data ?? []);

            let parentChildrenList = [];
            if (u.role === 'parent') {
                const kids = await client.get(`/organizations/${u.organization_id}/my-children`);
                parentChildrenList = kids.data.data ?? [];
                setMyChildren(parentChildrenList);
                await loadAttendanceForParent(u.organization_id, parentChildrenList);
            } else {
                setMyChildren([]);
                setAttendanceByChild({});
            }

            setLearningDiary([]);
            setLearningCurriculum([]);
            setLearningAppraisals([]);
            setLearningGallery([]);
            if (u.role !== 'teacher') {
                setTeacherRoster(null);
            }
            if (u.role === 'parent' && parentChildrenList.length > 0) {
                const c = parentChildrenList[0];
                const roomId = c.enrollments?.[0]?.room?.id;
                if (roomId) {
                    try {
                        const oid = u.organization_id;
                        const [diary, curr, appr, gal] = await Promise.all([
                            client.get(`/organizations/${oid}/children/${c.id}/diary-entries`),
                            client.get(`/organizations/${oid}/rooms/${roomId}/curriculum-posts`),
                            client.get(`/organizations/${oid}/children/${c.id}/appraisals`),
                            client.get(`/organizations/${oid}/rooms/${roomId}/gallery-albums`),
                        ]);
                        setLearningDiary(diary.data.data ?? []);
                        setLearningCurriculum(curr.data.data ?? []);
                        setLearningAppraisals(appr.data.data ?? []);
                        setLearningGallery(gal.data.data ?? []);
                    } catch {
                        // leave empty
                    }
                }
            } else if (u.role === 'teacher') {
                const roster = await loadTeacherRoster(u.organization_id);
                if (roster) {
                    try {
                        const oid = u.organization_id;
                        const [curr, gal] = await Promise.all([
                            client.get(`/organizations/${oid}/rooms/${roster.roomId}/curriculum-posts`),
                            client.get(`/organizations/${oid}/rooms/${roster.roomId}/gallery-albums`),
                        ]);
                        setLearningCurriculum(curr.data.data ?? []);
                        setLearningGallery(gal.data.data ?? []);
                    } catch {
                        setLearningCurriculum([]);
                        setLearningGallery([]);
                    }
                }
            }

            setMyInvoices([]);
            setStaffInvoices([]);
            if (u.role === 'parent') {
                try {
                    const inv = await client.get(
                        `/organizations/${u.organization_id}/my-invoices?per_page=50`
                    );
                    setMyInvoices(inv.data.data ?? []);
                } catch {
                    setMyInvoices([]);
                }
            } else if (
                ['center_admin', 'branch_admin', 'finance', 'registrar'].includes(u.role)
            ) {
                try {
                    const inv = await client.get(
                        `/organizations/${u.organization_id}/invoices?per_page=50`
                    );
                    setStaffInvoices(inv.data.data ?? []);
                } catch {
                    setStaffInvoices([]);
                }
            }

            setCommsIncidents([]);
            setCommsTickets([]);
            setCommsThreads([]);
            const commsRoles = ['teacher', 'center_admin', 'branch_admin', 'registrar'];
            if (commsRoles.includes(u.role)) {
                try {
                    const inc = await client.get(`/organizations/${u.organization_id}/incidents`);
                    setCommsIncidents(inc.data.data ?? []);
                } catch {
                    setCommsIncidents([]);
                }
            }
            if (u.role === 'parent') {
                try {
                    const tk = await client.get(`/organizations/${u.organization_id}/concern-tickets`);
                    setCommsTickets(tk.data.data ?? []);
                } catch {
                    setCommsTickets([]);
                }
            }
            if (['parent', 'teacher', 'center_admin', 'branch_admin', 'registrar'].includes(u.role)) {
                try {
                    const th = await client.get(`/organizations/${u.organization_id}/message-threads`);
                    setCommsThreads(th.data.data ?? []);
                } catch {
                    setCommsThreads([]);
                }
            }
        },
        [loadAttendanceForParent, loadTeacherRoster]
    );

    const loadMe = useCallback(async () => {
        const { data } = await client.get('/auth/me');
        setUser(data);
        await loadOrgFeed(data);
    }, [loadOrgFeed]);

    useEffect(() => {
        const t = localStorage.getItem('auth_token');
        if (!t) return;
        loadMe().catch(() => setAuthToken(null));
    }, [loadMe]);

    async function handleLogin(e) {
        e.preventDefault();
        setError(null);
        setLoading(true);
        try {
            const { data } = await client.post('/auth/login', {
                email,
                password,
                device_name: 'web',
            });
            setAuthToken(data.token);
            setUser(data.user);
            await loadOrgFeed(data.user);
        } catch (err) {
            setError(err.response?.data?.message ?? 'Login failed');
        } finally {
            setLoading(false);
        }
    }

    function handleLogout() {
        client.post('/auth/logout').finally(() => {
            setAuthToken(null);
            setUser(null);
            setAnnouncements([]);
            setMyChildren([]);
            setAttendanceByChild({});
            setTeacherRoster(null);
            setMyInvoices([]);
            setStaffInvoices([]);
            setCommsIncidents([]);
            setCommsTickets([]);
            setCommsThreads([]);
            setLearningDiary([]);
            setLearningCurriculum([]);
            setLearningAppraisals([]);
            setLearningGallery([]);
        });
    }

    if (!user) {
        return (
            <LoginPage
                email={email}
                setEmail={setEmail}
                password={password}
                setPassword={setPassword}
                error={error}
                loading={loading}
                onSubmit={handleLogin}
            />
        );
    }

    async function postChildAttendance(childId, eventType, options = {}) {
        setActionError(null);
        const orgId = user.organization_id;
        const body = { event_type: eventType };
        if (options.assistedReason) {
            body.assisted_reason = options.assistedReason;
        }
        try {
            await client.post(`/organizations/${orgId}/children/${childId}/attendance-events`, body);
            if (user.role === 'parent') {
                const kids = await client.get(`/organizations/${orgId}/my-children`);
                const list = kids.data.data ?? [];
                setMyChildren(list);
                await loadAttendanceForParent(orgId, list);
            }
            if (user.role === 'teacher') {
                await loadTeacherRoster(orgId);
            }
        } catch (err) {
            const msg =
                err.response?.data?.message ||
                err.response?.data?.errors?.event_type?.[0] ||
                err.response?.data?.errors?.assisted_reason?.[0] ||
                'Could not save attendance';
            setActionError(msg);
        }
    }

    const showBillingTab =
        user.organization_id &&
        (user.role === 'parent' ||
            ['center_admin', 'branch_admin', 'finance', 'registrar'].includes(user.role));

    const showCommsTab =
        user.organization_id &&
        (user.role === 'parent' ||
            ['teacher', 'center_admin', 'branch_admin', 'registrar'].includes(user.role));

    const showLearningTab =
        user.organization_id &&
        (user.role === 'parent' || user.role === 'teacher') &&
        user.organization?.subscription_status !== 'suspended';

    const suspended = user.organization?.subscription_status === 'suspended';

    const threadChildOptions =
        user.role === 'teacher' && teacherRoster ? teacherRoster.children : myChildren;

    return (
        <AppLayout
            user={user}
            tab={tab}
            setTab={setTab}
            showLearningTab={showLearningTab}
            showCommsTab={showCommsTab}
            showBillingTab={showBillingTab}
            suspended={suspended}
            onLogout={handleLogout}
        >
            {actionError && (
                <p className="mb-3 text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-3 py-2">
                    {actionError}
                </p>
            )}
            {tab === 'home' && (
                <div className="space-y-5">
                    {user.organization && (
                        <div className="rounded-2xl bg-gradient-to-br from-white to-amber-50/40 border border-stone-200/60 p-5 shadow-sm">
                            <p className="text-xs font-medium uppercase tracking-wide text-amber-900/70">
                                Your school
                            </p>
                            <h2 className="text-xl font-semibold text-stone-900 mt-1">
                                {user.organization.name}
                            </h2>
                            <p className="text-xs text-stone-500 mt-2">
                                Signed in · updates and attendance below
                            </p>
                        </div>
                    )}

                    {user.role === 'teacher' && teacherRoster && (
                        <section>
                            <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">
                                Room roster · {teacherRoster.roomName}
                            </h3>
                            <p className="text-xs text-stone-600 mb-2">
                                Staff-assisted check-in/out requires a short reason (visible to parents).
                            </p>
                            <label className="block text-xs text-stone-600 mb-1">Assisted reason</label>
                            <input
                                type="text"
                                value={assistReason}
                                onChange={(e) => setAssistReason(e.target.value)}
                                placeholder="e.g. Parent not on app yet"
                                className="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm mb-3 bg-white"
                            />
                            <ul className="space-y-3">
                                {teacherRoster.children.map((c) => (
                                    <li
                                        key={c.id}
                                        className="rounded-xl border border-stone-200 bg-white p-3 flex flex-wrap items-center gap-2 justify-between shadow-sm"
                                    >
                                        <span className="text-sm font-medium text-stone-800">
                                            {c.first_name} {c.last_name || ''}
                                        </span>
                                        <div className="flex gap-2">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    postChildAttendance(c.id, 'check_in', {
                                                        assistedReason:
                                                            assistReason.trim() || 'Assisted by teacher',
                                                    })
                                                }
                                                className="text-xs px-3 py-1.5 rounded-lg bg-stone-900 text-white"
                                            >
                                                Check in
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    postChildAttendance(c.id, 'check_out', {
                                                        assistedReason:
                                                            assistReason.trim() || 'Assisted by teacher',
                                                    })
                                                }
                                                className="text-xs px-3 py-1.5 rounded-lg border border-stone-300 text-stone-700"
                                            >
                                                Check out
                                            </button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}

                    {user.role === 'parent' && myChildren.length > 0 && (
                        <section>
                            <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">
                                My children
                            </h3>
                            <ul className="space-y-3">
                                {myChildren.map((c) => (
                                    <li
                                        key={c.id}
                                        className="rounded-xl border border-amber-200/80 bg-amber-50/40 p-4 shadow-sm"
                                    >
                                        <p className="text-sm font-medium text-stone-800">
                                            {c.first_name} {c.last_name || ''}
                                        </p>
                                        {c.enrollments?.length > 0 && (
                                            <p className="text-xs text-stone-600 mt-1">
                                                {c.enrollments.map((e) => (
                                                    <span key={e.id}>
                                                        {e.branch?.name}
                                                        {e.room ? ` · ${e.room.name}` : ''}
                                                    </span>
                                                ))}
                                            </p>
                                        )}
                                        <div className="flex gap-2 mt-3">
                                            <button
                                                type="button"
                                                onClick={() => postChildAttendance(c.id, 'check_in')}
                                                className="text-xs px-3 py-1.5 rounded-lg bg-stone-900 text-white"
                                            >
                                                Check in
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => postChildAttendance(c.id, 'check_out')}
                                                className="text-xs px-3 py-1.5 rounded-lg border border-stone-400 text-stone-800"
                                            >
                                                Check out
                                            </button>
                                        </div>
                                        {(attendanceByChild[c.id] ?? []).length > 0 && (
                                            <ul className="mt-3 pt-3 border-t border-amber-200/50 space-y-1">
                                                {(attendanceByChild[c.id] ?? []).slice(0, 8).map((ev) => (
                                                    <li key={ev.id} className="text-[11px] text-stone-600">
                                                        <span className="font-medium text-stone-700">
                                                            {ev.event_type === 'check_in' ? 'In' : 'Out'}
                                                        </span>
                                                        {' · '}
                                                        {new Date(ev.occurred_at).toLocaleString()}
                                                        {' · '}
                                                        {ev.actor_role}
                                                        {ev.assisted_reason
                                                            ? ` · ${ev.assisted_reason}`
                                                            : ''}
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}

                    <section>
                        <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">
                            Announcements
                        </h3>
                        <ul className="space-y-2">
                            {announcements.length === 0 && (
                                <li className="text-sm text-stone-500">No announcements yet.</li>
                            )}
                            {announcements.map((a) => (
                                <li
                                    key={a.id}
                                    className="rounded-xl border border-stone-200/80 bg-white p-4 shadow-sm"
                                >
                                    <p className="text-sm font-semibold text-stone-800">{a.title}</p>
                                    <p className="text-xs text-stone-600 mt-1 whitespace-pre-wrap">{a.body}</p>
                                </li>
                            ))}
                        </ul>
                    </section>
                </div>
            )}
            {tab === 'comms' && showCommsTab && (
                <CommsPanel
                    user={user}
                    orgId={user.organization_id}
                    suspended={suspended}
                    myChildren={myChildren}
                    threadChildOptions={threadChildOptions}
                    commsIncidents={commsIncidents}
                    commsTickets={commsTickets}
                    commsThreads={commsThreads}
                    onRefresh={loadMe}
                />
            )}
            {tab === 'learning' && showLearningTab && (
                <LearningPanel
                    user={user}
                    orgId={user.organization_id}
                    myChildren={myChildren}
                    teacherRoster={teacherRoster}
                    learningDiary={learningDiary}
                    learningCurriculum={learningCurriculum}
                    learningAppraisals={learningAppraisals}
                    learningGallery={learningGallery}
                />
            )}
            {tab === 'billing' && showBillingTab && (
                <div className="space-y-3">
                    <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500">
                        {user.role === 'parent' ? 'My invoices' : 'School invoices'}
                    </h3>
                    {(user.role === 'parent' ? myInvoices : staffInvoices).length === 0 ? (
                        <p className="text-sm text-stone-500">No invoices yet.</p>
                    ) : (
                        <ul className="space-y-2">
                            {(user.role === 'parent' ? myInvoices : staffInvoices).map((inv) => (
                                <li
                                    key={inv.id}
                                    className="rounded-xl border border-stone-200 bg-white p-4 shadow-sm"
                                >
                                    <p className="text-sm font-semibold text-stone-800">{inv.invoice_number}</p>
                                    <p className="text-xs text-stone-600 mt-1 capitalize">
                                        {(inv.status || '').replace(/_/g, ' ')}
                                    </p>
                                    <p className="text-xs text-stone-500 mt-2">
                                        Balance {formatMyr(inv.balance_cents)} · Total{' '}
                                        {formatMyr(inv.total_cents)}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            )}
            {tab === 'more' && <MorePanel user={user} orgId={user.organization_id} />}
        </AppLayout>
    );
}

function formatMyr(cents) {
    return new Intl.NumberFormat('en-MY', {
        style: 'currency',
        currency: 'MYR',
    }).format((cents ?? 0) / 100);
}

function boot() {
    const el = document.getElementById('root');
    if (!el) {
        document.body.insertAdjacentHTML(
            'beforeend',
            '<p style="padding:2rem;font-family:system-ui">Missing #root — check resources/views/app.blade.php</p>'
        );
        return;
    }
    const root = createRoot(el);
    root.render(
        <ErrorBoundary>
            <App />
        </ErrorBoundary>
    );
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
