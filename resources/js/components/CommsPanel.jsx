import { useEffect, useState } from 'react';
import { client } from '../api';

export function CommsPanel({
    user,
    orgId,
    suspended,
    myChildren,
    threadChildOptions,
    commsIncidents,
    commsTickets,
    commsThreads,
    onRefresh,
}) {
    const childOptions = threadChildOptions ?? myChildren ?? [];
    const [threadId, setThreadId] = useState(null);
    const [threadDetail, setThreadDetail] = useState(null);
    const [threadLoading, setThreadLoading] = useState(false);
    const [replyBody, setReplyBody] = useState('');
    const [replyError, setReplyError] = useState(null);

    const [ticketOpen, setTicketOpen] = useState(false);
    const [ticketSubject, setTicketSubject] = useState('');
    const [ticketBody, setTicketBody] = useState('');
    const [ticketChildId, setTicketChildId] = useState('');
    const [ticketBusy, setTicketBusy] = useState(false);

    const [threadOpen, setThreadOpen] = useState(false);
    const [ntChildId, setNtChildId] = useState('');
    const [ntSubject, setNtSubject] = useState('');
    const [ntMessage, setNtMessage] = useState('');
    const [ntBusy, setNtBusy] = useState(false);

    useEffect(() => {
        if (user.role === 'parent' && myChildren?.length && !ticketChildId) {
            setTicketChildId(String(myChildren[0].id));
        }
    }, [user.role, myChildren, ticketChildId]);

    useEffect(() => {
        const opts = threadChildOptions ?? myChildren ?? [];
        if (opts.length && !ntChildId) {
            setNtChildId(String(opts[0].id));
        }
    }, [threadChildOptions, myChildren, ntChildId]);

    useEffect(() => {
        if (!threadId || !orgId) {
            setThreadDetail(null);
            return;
        }
        let cancelled = false;
        setThreadLoading(true);
        client
            .get(`/organizations/${orgId}/message-threads/${threadId}`)
            .then((res) => {
                if (!cancelled) setThreadDetail(res.data);
            })
            .catch(() => {
                if (!cancelled) setThreadDetail(null);
            })
            .finally(() => {
                if (!cancelled) setThreadLoading(false);
            });
        return () => {
            cancelled = true;
        };
    }, [threadId, orgId]);

    async function submitReply(e) {
        e.preventDefault();
        if (!threadId || !replyBody.trim()) return;
        setReplyError(null);
        try {
            await client.post(`/organizations/${orgId}/message-threads/${threadId}/messages`, {
                body: replyBody.trim(),
            });
            setReplyBody('');
            const res = await client.get(`/organizations/${orgId}/message-threads/${threadId}`);
            setThreadDetail(res.data);
            onRefresh();
        } catch (err) {
            setReplyError(err.response?.data?.message ?? 'Could not send');
        }
    }

    async function submitTicket(e) {
        e.preventDefault();
        if (!ticketChildId || !ticketSubject.trim() || !ticketBody.trim()) return;
        setTicketBusy(true);
        try {
            await client.post(`/organizations/${orgId}/concern-tickets`, {
                child_id: Number(ticketChildId),
                subject: ticketSubject.trim(),
                body: ticketBody.trim(),
            });
            setTicketOpen(false);
            setTicketSubject('');
            setTicketBody('');
            await onRefresh();
        } catch (err) {
            setReplyError(err.response?.data?.message ?? 'Could not create ticket');
        } finally {
            setTicketBusy(false);
        }
    }

    async function submitNewThread(e) {
        e.preventDefault();
        if (!ntChildId || !ntMessage.trim()) return;
        setNtBusy(true);
        try {
            await client.post(`/organizations/${orgId}/message-threads`, {
                child_id: Number(ntChildId),
                subject: ntSubject.trim() || null,
                message: ntMessage.trim(),
            });
            setThreadOpen(false);
            setNtSubject('');
            setNtMessage('');
            await onRefresh();
        } catch (err) {
            setReplyError(err.response?.data?.message ?? 'Could not start thread');
        } finally {
            setNtBusy(false);
        }
    }

    if (threadId) {
        const msgs = threadDetail?.messages ?? [];
        return (
            <div className="space-y-4">
                <button
                    type="button"
                    onClick={() => {
                        setThreadId(null);
                        setThreadDetail(null);
                        setReplyBody('');
                    }}
                    className="text-sm font-medium text-amber-900 hover:underline"
                >
                    ← Back to conversations
                </button>
                {threadLoading && <p className="text-sm text-stone-500">Loading…</p>}
                {!threadLoading && threadDetail && (
                    <>
                        <div className="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                            <p className="text-xs text-stone-500">
                                {threadDetail.child
                                    ? `${threadDetail.child.first_name} ${threadDetail.child.last_name || ''}`
                                    : ''}
                            </p>
                            <h2 className="text-lg font-semibold text-stone-900 mt-1">
                                {threadDetail.subject || 'Conversation'}
                            </h2>
                        </div>
                        <ul className="space-y-3 max-h-[50vh] overflow-y-auto pr-1">
                            {msgs.map((m) => (
                                <li
                                    key={m.id}
                                    className="rounded-xl border border-stone-100 bg-stone-50/80 px-3 py-2 text-sm"
                                >
                                    <p className="text-xs font-medium text-stone-600">
                                        {m.user?.name ?? 'Staff'}{' '}
                                        <span className="font-normal text-stone-400">
                                            {m.created_at
                                                ? new Date(m.created_at).toLocaleString()
                                                : ''}
                                        </span>
                                    </p>
                                    <p className="text-stone-800 mt-1 whitespace-pre-wrap">{m.body}</p>
                                </li>
                            ))}
                        </ul>
                        {!suspended && (
                            <form onSubmit={submitReply} className="space-y-2">
                                {replyError && (
                                    <p className="text-xs text-red-600">{replyError}</p>
                                )}
                                <textarea
                                    value={replyBody}
                                    onChange={(e) => setReplyBody(e.target.value)}
                                    rows={3}
                                    placeholder="Write a reply…"
                                    className="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"
                                />
                                <button
                                    type="submit"
                                    disabled={!replyBody.trim()}
                                    className="rounded-xl bg-stone-900 text-white text-sm px-4 py-2 font-medium disabled:opacity-50"
                                >
                                    Send reply
                                </button>
                            </form>
                        )}
                    </>
                )}
            </div>
        );
    }

    return (
        <div className="space-y-6">
            {replyError && !ticketOpen && !threadOpen && (
                <p className="text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-3 py-2">
                    {replyError}
                </p>
            )}

            {['teacher', 'center_admin', 'branch_admin', 'registrar'].includes(user.role) && (
                <section>
                    <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">
                        Incidents (staff)
                    </h3>
                    {commsIncidents.length === 0 ? (
                        <p className="text-sm text-stone-500">No incidents.</p>
                    ) : (
                        <ul className="space-y-2">
                            {commsIncidents.map((row) => (
                                <li
                                    key={row.id}
                                    className="rounded-xl border border-stone-200 bg-white p-3 text-sm shadow-sm"
                                >
                                    <p className="font-medium text-stone-800">{row.title}</p>
                                    <p className="text-xs text-stone-500 mt-1 capitalize">
                                        {(row.status || '').replace(/_/g, ' ')}
                                        {row.child
                                            ? ` · ${row.child.first_name} ${row.child.last_name || ''}`
                                            : ''}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}

            {user.role === 'parent' && (
                <section>
                    <div className="flex items-center justify-between gap-2 mb-2">
                        <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500">
                            Concern tickets
                        </h3>
                        {!suspended && (
                            <button
                                type="button"
                                onClick={() => {
                                    setReplyError(null);
                                    setTicketOpen(true);
                                }}
                                className="text-xs font-medium text-amber-900 bg-amber-50 border border-amber-200/80 px-2.5 py-1 rounded-lg"
                            >
                                New ticket
                            </button>
                        )}
                    </div>
                    {commsTickets.length === 0 ? (
                        <p className="text-sm text-stone-500">No tickets yet.</p>
                    ) : (
                        <ul className="space-y-2">
                            {commsTickets.map((row) => (
                                <li
                                    key={row.id}
                                    className="rounded-xl border border-stone-200 bg-white p-3 text-sm shadow-sm"
                                >
                                    <p className="font-medium text-stone-800">{row.subject}</p>
                                    <p className="text-xs text-stone-500 mt-1 capitalize">
                                        {(row.status || '').replace(/_/g, ' ')}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}

            <section>
                <div className="flex items-center justify-between gap-2 mb-2">
                    <h3 className="text-xs font-semibold uppercase tracking-wide text-stone-500">
                        Message threads
                    </h3>
                    {!suspended &&
                        ['parent', 'teacher', 'center_admin', 'branch_admin', 'registrar'].includes(
                            user.role
                        ) &&
                        childOptions.length > 0 && (
                            <button
                                type="button"
                                onClick={() => {
                                    setReplyError(null);
                                    setThreadOpen(true);
                                }}
                                className="text-xs font-medium text-amber-900 bg-amber-50 border border-amber-200/80 px-2.5 py-1 rounded-lg"
                            >
                                New thread
                            </button>
                        )}
                </div>
                {commsThreads.length === 0 ? (
                    <p className="text-sm text-stone-500">No threads yet.</p>
                ) : (
                    <ul className="space-y-2">
                        {commsThreads.map((row) => (
                            <li key={row.id}>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setReplyError(null);
                                        setThreadId(row.id);
                                    }}
                                    className="w-full text-left rounded-xl border border-stone-200 bg-white p-3 text-sm shadow-sm hover:border-amber-200 transition-colors"
                                >
                                    <p className="font-medium text-stone-800">
                                        {row.subject || 'Conversation'}
                                    </p>
                                    <p className="text-xs text-stone-500 mt-1">
                                        {row.messages_count != null ? `${row.messages_count} messages` : ''}
                                        {row.child ? ` · ${row.child.first_name}` : ''}
                                    </p>
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            {ticketOpen && (
                <div className="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
                    <div className="w-full max-w-md rounded-2xl bg-white shadow-xl border border-stone-200 p-5 max-h-[90vh] overflow-y-auto">
                        <h4 className="font-semibold text-stone-900">New concern ticket</h4>
                        <form onSubmit={submitTicket} className="mt-4 space-y-3">
                            <div>
                                <label className="text-xs text-stone-600">Child</label>
                                <select
                                    value={ticketChildId}
                                    onChange={(e) => setTicketChildId(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"
                                >
                                    {(myChildren ?? []).map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.first_name} {c.last_name || ''}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="text-xs text-stone-600">Subject</label>
                                <input
                                    value={ticketSubject}
                                    onChange={(e) => setTicketSubject(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"
                                    required
                                />
                            </div>
                            <div>
                                <label className="text-xs text-stone-600">Details</label>
                                <textarea
                                    value={ticketBody}
                                    onChange={(e) => setTicketBody(e.target.value)}
                                    rows={4}
                                    className="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"
                                    required
                                />
                            </div>
                            <div className="flex gap-2 justify-end pt-2">
                                <button
                                    type="button"
                                    onClick={() => setTicketOpen(false)}
                                    className="px-4 py-2 text-sm text-stone-600"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={ticketBusy}
                                    className="rounded-xl bg-stone-900 text-white text-sm px-4 py-2 font-medium disabled:opacity-50"
                                >
                                    {ticketBusy ? 'Sending…' : 'Submit'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {threadOpen && (
                <div className="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
                    <div className="w-full max-w-md rounded-2xl bg-white shadow-xl border border-stone-200 p-5 max-h-[90vh] overflow-y-auto">
                        <h4 className="font-semibold text-stone-900">Start a thread</h4>
                        <form onSubmit={submitNewThread} className="mt-4 space-y-3">
                            <div>
                                <label className="text-xs text-stone-600">Child</label>
                                <select
                                    value={ntChildId}
                                    onChange={(e) => setNtChildId(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"
                                >
                                    {childOptions.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.first_name} {c.last_name || ''}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="text-xs text-stone-600">Subject (optional)</label>
                                <input
                                    value={ntSubject}
                                    onChange={(e) => setNtSubject(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"
                                />
                            </div>
                            <div>
                                <label className="text-xs text-stone-600">Message</label>
                                <textarea
                                    value={ntMessage}
                                    onChange={(e) => setNtMessage(e.target.value)}
                                    rows={4}
                                    className="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"
                                    required
                                />
                            </div>
                            <div className="flex gap-2 justify-end pt-2">
                                <button
                                    type="button"
                                    onClick={() => setThreadOpen(false)}
                                    className="px-4 py-2 text-sm text-stone-600"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={ntBusy}
                                    className="rounded-xl bg-stone-900 text-white text-sm px-4 py-2 font-medium disabled:opacity-50"
                                >
                                    {ntBusy ? 'Starting…' : 'Start thread'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </div>
    );
}
