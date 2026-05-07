import { useEffect, useState } from 'react';
import { client } from '../api';

export function MorePanel({ user, orgId }) {
    const [tokens, setTokens] = useState([]);
    const [tokensLoading, setTokensLoading] = useState(false);
    const [createOpen, setCreateOpen] = useState(false);
    const [ntName, setNtName] = useState('Integration');
    const [ntChildren, setNtChildren] = useState(true);
    const [ntAttendance, setNtAttendance] = useState(true);
    const [ntBusy, setNtBusy] = useState(false);
    const [plainOnce, setPlainOnce] = useState(null);
    const [err, setErr] = useState(null);

    const isAdmin = user.role === 'center_admin';

    useEffect(() => {
        if (!isAdmin || !orgId) return;
        setTokensLoading(true);
        client
            .get(`/organizations/${orgId}/partner-tokens`)
            .then((res) => setTokens(res.data.data ?? []))
            .catch(() => setTokens([]))
            .finally(() => setTokensLoading(false));
    }, [isAdmin, orgId]);

    async function createToken(e) {
        e.preventDefault();
        setErr(null);
        const abilities = [];
        if (ntChildren) abilities.push('children_read');
        if (ntAttendance) abilities.push('attendance_export');
        if (abilities.length === 0) {
            setErr('Select at least one scope.');
            return;
        }
        setNtBusy(true);
        try {
            const res = await client.post(`/organizations/${orgId}/partner-tokens`, {
                name: ntName.trim() || 'API token',
                abilities,
            });
            setPlainOnce(res.data.token);
            setCreateOpen(false);
            const list = await client.get(`/organizations/${orgId}/partner-tokens`);
            setTokens(list.data.data ?? []);
        } catch (ex) {
            setErr(ex.response?.data?.message ?? 'Could not create token');
        } finally {
            setNtBusy(false);
        }
    }

    async function revokeToken(id) {
        if (!confirm('Revoke this partner token? Integrations using it will stop working.')) return;
        try {
            await client.delete(`/organizations/${orgId}/partner-tokens/${id}`);
            setTokens((t) => t.filter((x) => x.id !== id));
        } catch {
            // ignore
        }
    }

    return (
        <div className="space-y-8">
            {plainOnce && (
                <div className="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                    <p className="font-semibold">Copy this token now</p>
                    <p className="text-xs mt-1 opacity-90">It will not be shown again.</p>
                    <code className="mt-2 block text-xs break-all bg-white/80 border border-amber-200 rounded-lg p-2">
                        {plainOnce}
                    </code>
                    <button
                        type="button"
                        onClick={() => setPlainOnce(null)}
                        className="mt-3 text-xs font-medium underline"
                    >
                        Dismiss
                    </button>
                </div>
            )}

            {isAdmin && (
                <section className="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                    <div className="flex items-center justify-between gap-2 mb-3">
                        <h3 className="text-sm font-semibold text-stone-900">Partner API tokens</h3>
                        <button
                            type="button"
                            onClick={() => {
                                setErr(null);
                                setCreateOpen(true);
                            }}
                            className="text-xs font-medium bg-stone-900 text-white px-3 py-1.5 rounded-lg"
                        >
                            New token
                        </button>
                    </div>
                    {tokensLoading && <p className="text-xs text-stone-500">Loading…</p>}
                    {!tokensLoading && tokens.length === 0 && (
                        <p className="text-sm text-stone-500">No tokens yet. Create one for BI or integrations.</p>
                    )}
                    <ul className="space-y-2">
                        {tokens.map((t) => (
                            <li
                                key={t.id}
                                className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-stone-100 bg-stone-50/80 px-3 py-2 text-xs"
                            >
                                <div>
                                    <p className="font-medium text-stone-800">{t.name}</p>
                                    <p className="text-stone-500">
                                        {(t.abilities || []).join(', ')}
                                        {t.revoked_at ? ' · revoked' : ''}
                                    </p>
                                </div>
                                {!t.revoked_at && (
                                    <button
                                        type="button"
                                        onClick={() => revokeToken(t.id)}
                                        className="text-red-700 font-medium"
                                    >
                                        Revoke
                                    </button>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {createOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
                    <div className="w-full max-w-md rounded-2xl bg-white shadow-xl border border-stone-200 p-5">
                        <h4 className="font-semibold text-stone-900">Create partner token</h4>
                        {err && <p className="text-sm text-red-600 mt-2">{err}</p>}
                        <form onSubmit={createToken} className="mt-4 space-y-3">
                            <div>
                                <label className="text-xs text-stone-600">Name</label>
                                <input
                                    value={ntName}
                                    onChange={(e) => setNtName(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={ntChildren}
                                        onChange={(e) => setNtChildren(e.target.checked)}
                                    />
                                    children_read — list children
                                </label>
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={ntAttendance}
                                        onChange={(e) => setNtAttendance(e.target.checked)}
                                    />
                                    attendance_export — CSV export
                                </label>
                            </div>
                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setCreateOpen(false)}
                                    className="px-4 py-2 text-sm text-stone-600"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={ntBusy}
                                    className="rounded-xl bg-stone-900 text-white text-sm px-4 py-2 font-medium disabled:opacity-50"
                                >
                                    {ntBusy ? 'Creating…' : 'Create'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            <section className="rounded-2xl border border-stone-200 bg-white p-4 text-sm text-stone-600 shadow-sm">
                <p className="font-medium text-stone-800 mb-3">API reference</p>
                <p className="text-xs text-stone-500 mb-2">Base URL · <code className="bg-stone-100 px-1 rounded">/v1</code></p>
                <ul className="space-y-3 text-xs">
                    <li>
                        <code className="bg-stone-100 px-1 rounded">POST .../attendance-events</code>
                        <p className="text-stone-500 mt-0.5">Phase 2 — attendance</p>
                    </li>
                    <li>
                        <code className="bg-stone-100 px-1 rounded">GET .../my-invoices</code>
                        <p className="text-stone-500 mt-0.5">Phase 3 — billing</p>
                    </li>
                    <li>
                        <code className="bg-stone-100 px-1 rounded">.../incidents</code> ·{' '}
                        <code className="bg-stone-100 px-1 rounded">.../message-threads</code>
                        <p className="text-stone-500 mt-0.5">Phase 5 — comms</p>
                    </li>
                    <li>
                        <code className="bg-stone-100 px-1 rounded">.../diary-entries</code> ·{' '}
                        <code className="bg-stone-100 px-1 rounded">.../gallery-albums</code>
                        <p className="text-stone-500 mt-0.5">Phase 6 — learning & media</p>
                    </li>
                    <li>
                        <code className="bg-stone-100 px-1 rounded">/partner/organizations/&#123;org&#125;/...</code>
                        <p className="text-stone-500 mt-0.5">Phase 7 — partner Bearer token</p>
                    </li>
                </ul>
            </section>
        </div>
    );
}
