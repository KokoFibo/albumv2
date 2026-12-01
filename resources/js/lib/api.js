const xsrf = () => {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
};

/** JSON calls to our own server. Throws Error(message) with a friendly text. */
export async function api(path, { method = 'GET', body } = {}) {
    let res;
    try {
        res = await fetch(path, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrf(),
                ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
            },
            body: body !== undefined ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new Error('Could not reach the server. Check your connection and try again.');
    }
    if (res.status === 401 || res.status === 419) { location.href = '/login'; throw new Error('Please sign in.'); }
    const json = await res.json().catch(() => ({}));
    if (!res.ok) {
        const first = json.errors ? Object.values(json.errors)[0]?.[0] : null;
        const e = new Error(first || json.message || 'Something went wrong. Please try again.');
        e.status = res.status;
        throw e;
    }
    return json;
}
