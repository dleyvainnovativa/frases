export class ApiError extends Error {
    constructor(status, data) {
        const errors = Object.values(data?.errors ?? {}).flat();
        super(errors[0] ?? data?.message ?? '');
        this.status = status;
        this.data = data;
    }
}

// The cookie is shared by all tabs, so signing in again in another tab renews it here too.
const csrfToken = () => decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

/** Rejects with an ApiError for an HTTP error and a TypeError when there is no connection. */
export async function request(method, url, body, options = {}) {
    const isForm = body instanceof FormData;
    const payload = isForm || body === undefined ? body : JSON.stringify(body);
    const response = await fetch(url, {
        method,
        body: payload,
        // Browsers refuse keepalive requests above 64 KB.
        keepalive: Boolean(options.keepalive) && (payload?.length ?? 0) < 20000,
        signal: AbortSignal.timeout(isForm ? 120000 : 30000),
        headers: {
            Accept: 'application/json',
            'X-XSRF-TOKEN': csrfToken(),
            ...(isForm || body === undefined ? {} : { 'Content-Type': 'application/json' }),
        },
    });
    const data = response.status === 204 ? null : await response.json().catch(() => null);
    if (!response.ok) throw new ApiError(response.status, data);
    return data;
}
