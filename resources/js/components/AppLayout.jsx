import { IconBook, IconChat, IconCurrency, IconDots, IconHome } from './icons';

const navConfig = [
    { id: 'home', label: 'Home', Icon: IconHome },
    { id: 'learning', label: 'Learn', Icon: IconBook, role: 'learning' },
    { id: 'comms', label: 'Comms', Icon: IconChat, role: 'comms' },
    { id: 'billing', label: 'Billing', Icon: IconCurrency, role: 'billing' },
    { id: 'more', label: 'More', Icon: IconDots },
];

export function AppLayout({
    user,
    tab,
    setTab,
    showLearningTab,
    showCommsTab,
    showBillingTab,
    suspended,
    onLogout,
    children,
}) {
    const show = (item) => {
        if (item.role === 'learning') return showLearningTab;
        if (item.role === 'comms') return showCommsTab;
        if (item.role === 'billing') return showBillingTab;
        return true;
    };

    const items = navConfig.filter(show);

    return (
        <div className="min-h-dvh flex flex-col md:flex-row bg-gradient-to-b from-stone-50 to-amber-50/30">
            <aside className="hidden md:flex md:w-56 md:shrink-0 md:flex-col md:border-r md:border-stone-200/80 md:bg-white/80 md:backdrop-blur-md md:sticky md:top-0 md:h-dvh md:py-6 md:px-3">
                <div className="px-2 mb-6">
                    <p className="text-lg font-semibold tracking-tight text-stone-900">Daycare ECC</p>
                    <p className="text-xs text-stone-500 mt-0.5 truncate" title={user.organization?.name}>
                        {user.organization?.name ?? 'Workspace'}
                    </p>
                </div>
                <nav className="flex flex-col gap-1">
                    {items.map(({ id, label, Icon }) => (
                        <button
                            key={id}
                            type="button"
                            onClick={() => setTab(id)}
                            className={`flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors ${
                                tab === id
                                    ? 'bg-amber-100/90 text-amber-950'
                                    : 'text-stone-600 hover:bg-stone-100'
                            }`}
                        >
                            <Icon className="w-5 h-5 shrink-0 opacity-90" />
                            {label}
                        </button>
                    ))}
                </nav>
                <div className="mt-auto pt-4 border-t border-stone-200/80 px-2">
                    <p className="text-xs text-stone-500 truncate" title={user.name}>
                        {user.name}
                    </p>
                    <p className="text-[11px] text-amber-900/70 capitalize">{user.role.replace(/_/g, ' ')}</p>
                    <button
                        type="button"
                        onClick={onLogout}
                        className="mt-2 w-full text-left text-xs font-medium text-stone-600 hover:text-stone-900 py-1"
                    >
                        Log out
                    </button>
                </div>
            </aside>

            <div className="flex-1 flex flex-col min-w-0 pb-20 md:pb-0">
                {suspended && (
                    <div className="hidden md:block bg-red-950 text-red-50 text-center text-xs px-3 py-2 shrink-0">
                        This school account is suspended (platform billing). Most actions are disabled until
                        resolved.
                    </div>
                )}
                <header className="sticky top-0 z-10 border-b border-stone-200/80 bg-white/90 backdrop-blur-md md:hidden">
                    {suspended && (
                        <div className="bg-red-950 text-red-50 text-center text-xs px-3 py-2">
                            Account suspended — limited access.
                        </div>
                    )}
                    <div className="max-w-lg mx-auto px-4 py-3 flex items-center justify-between gap-3">
                        <div className="min-w-0">
                            <p className="text-xs text-stone-500">Signed in as</p>
                            <p className="text-sm font-medium text-stone-800 truncate">{user.name}</p>
                            <p className="text-xs text-amber-800/80 capitalize">
                                {user.role.replace(/_/g, ' ')}
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={onLogout}
                            className="shrink-0 text-xs font-medium text-stone-600 hover:text-stone-900 px-3 py-1.5 rounded-lg border border-stone-200"
                        >
                            Log out
                        </button>
                    </div>
                </header>

                <main className="flex-1 max-w-lg md:max-w-3xl mx-auto w-full px-4 py-4 md:py-6">{children}</main>
            </div>

            <nav className="fixed bottom-0 inset-x-0 z-20 border-t border-stone-200 bg-white/95 backdrop-blur-md md:hidden safe-area-pb">
                <div className="max-w-lg mx-auto flex justify-around py-2 flex-wrap gap-y-1">
                    {items.map(({ id, label, Icon }) => (
                        <button
                            key={id}
                            type="button"
                            onClick={() => setTab(id)}
                            className={`flex flex-col items-center gap-0.5 px-4 py-1 rounded-xl text-xs font-medium transition-colors ${
                                tab === id ? 'text-amber-900' : 'text-stone-500'
                            }`}
                        >
                            <span
                                className={`h-1 w-8 rounded-full ${tab === id ? 'bg-amber-500' : 'bg-transparent'}`}
                            />
                            <Icon className="w-4 h-4 mb-0.5" />
                            {label}
                        </button>
                    ))}
                </div>
            </nav>
        </div>
    );
}
