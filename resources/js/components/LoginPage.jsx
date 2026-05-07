export function LoginPage({ email, setEmail, password, setPassword, error, loading, onSubmit }) {
    const demos = [
        { label: 'Parent', email: 'parent@demo-preschool.test' },
        { label: 'Teacher', email: 'teacher@demo-preschool.test' },
        { label: 'Center admin', email: 'admin@demo-preschool.test' },
    ];

    return (
        <div className="min-h-dvh flex flex-col items-center justify-center px-4 py-12 bg-gradient-to-br from-stone-100 via-amber-50/50 to-orange-50/30">
            <div className="w-full max-w-md">
                <div className="text-center mb-8">
                    <div className="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-stone-900 text-white text-2xl font-bold shadow-lg shadow-stone-300/50 mb-4">
                        D
                    </div>
                    <h1 className="text-2xl font-semibold tracking-tight text-stone-900">Daycare ECC</h1>
                    <p className="text-sm text-stone-500 mt-1">Parent & school workspace</p>
                </div>

                <div className="rounded-2xl bg-white/95 shadow-xl shadow-stone-200/60 border border-stone-200/60 p-8">
                    <form onSubmit={onSubmit} className="space-y-4">
                        <div>
                            <label className="block text-xs font-medium text-stone-600 mb-1.5">Email</label>
                            <input
                                type="email"
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                className="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-amber-400/50 focus:border-amber-300"
                                autoComplete="email"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-stone-600 mb-1.5">Password</label>
                            <input
                                type="password"
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                className="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-amber-400/50 focus:border-amber-300"
                                autoComplete="current-password"
                            />
                        </div>
                        {error && (
                            <p className="text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-3 py-2">
                                {error}
                            </p>
                        )}
                        <button
                            type="submit"
                            disabled={loading}
                            className="w-full rounded-xl bg-stone-900 text-white py-2.5 text-sm font-medium hover:bg-stone-800 disabled:opacity-50 transition-colors shadow-sm"
                        >
                            {loading ? 'Signing in…' : 'Sign in'}
                        </button>
                    </form>

                    <div className="mt-6 pt-6 border-t border-stone-100">
                        <p className="text-xs text-stone-500 text-center mb-3">Quick demo (password: password)</p>
                        <div className="flex flex-wrap justify-center gap-2">
                            {demos.map((d) => (
                                <button
                                    key={d.email}
                                    type="button"
                                    onClick={() => setEmail(d.email)}
                                    className="text-xs px-3 py-1.5 rounded-full border border-stone-200 bg-stone-50 text-stone-700 hover:bg-amber-50 hover:border-amber-200 transition-colors"
                                >
                                    {d.label}
                                </button>
                            ))}
                        </div>
                    </div>
                </div>

                <p className="text-center text-xs text-stone-400 mt-6">
                    Seeded demo school · Malaysia-ready billing (MYR)
                </p>
            </div>
        </div>
    );
}
