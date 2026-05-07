import { Component } from 'react';

export class ErrorBoundary extends Component {
    constructor(props) {
        super(props);
        this.state = { error: null };
    }

    static getDerivedStateFromError(error) {
        return { error };
    }

    render() {
        if (this.state.error) {
            return (
                <div className="min-h-dvh p-8 bg-red-50 text-red-950">
                    <h1 className="text-lg font-semibold">App error</h1>
                    <pre className="mt-4 text-sm whitespace-pre-wrap break-words">
                        {String(this.state.error?.message ?? this.state.error)}
                    </pre>
                    <p className="mt-4 text-sm text-red-800">
                        Open the browser developer console (F12) for the full stack trace.
                    </p>
                </div>
            );
        }
        return this.props.children;
    }
}
