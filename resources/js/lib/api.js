import { getCsrfToken } from './dom';

export async function apiFetch(url, options = {}) {
    const { headers = {}, body, ...rest } = options;
    const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;

    const mergedHeaders = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        ...(!isFormData && body !== undefined ? { 'Content-Type': 'application/json' } : {}),
        ...headers,
    };

    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: mergedHeaders,
        body: !isFormData && body !== undefined && typeof body !== 'string'
            ? JSON.stringify(body)
            : body,
        ...rest,
    });

    const data = await response.json().catch(() => ({}));

    return { response, data, ok: response.ok };
}
