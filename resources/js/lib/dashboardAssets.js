const pendingScripts = new Map();

export function loadDashboardScript(src) {
    if (!pendingScripts.has(src)) {
        pendingScripts.set(src, new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = src;
            script.onload = resolve;
            script.onerror = () => {
                pendingScripts.delete(src);
                script.remove();
                reject(new Error('Unable to load ' + src));
            };
            document.head.appendChild(script);
        }));
    }

    return pendingScripts.get(src);
}
