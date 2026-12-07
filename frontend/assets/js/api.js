class ApiError extends Error {
    constructor(message, status, data = null) {
        super(message);

        this.name = 'ApiError';
        this.status = status;
        this.data = data;
    }
}

const API = {

    csrfToken: null,

    async getCsrfToken() {
        if (this.csrfToken) {
            return this.csrfToken;
        }

        const response = await fetch('/api/auth/csrf', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        });

        const result = await response.json();

        if (!response.ok) {
            throw new ApiError(
                result.message || 'Could not obtain CSRF token.',
                response.status,
                result
            );
        }

        this.csrfToken = result.data.csrf_token;

        return this.csrfToken;
    },

    async request(url, options = {}) {

        const method = (options.method || 'GET').toUpperCase();

        const headers = {
            'Accept': 'application/json',
            ...options.headers
        };

        const requestOptions = {
            ...options,
            method,
            headers,
            credentials: 'same-origin'
        };

        // Automatically prepare request body.
        if (
            requestOptions.body &&
            typeof requestOptions.body !== 'string' &&
            !(requestOptions.body instanceof FormData)
        ) {
            requestOptions.body = JSON.stringify(requestOptions.body);
        }

        if (
            requestOptions.body &&
            !(requestOptions.body instanceof FormData)
        ) {
            headers['Content-Type'] = 'application/json';
        }

        // Automatically attach CSRF token to state-changing requests.
        if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
            const token = await this.getCsrfToken();
            headers['X-CSRF-Token'] = token;
        }

        const response = await fetch(url, requestOptions);

        const result = await response.json();

        if (!response.ok) {
            throw new ApiError(
                result.message || 'API request failed.',
                response.status,
                result
            );
        }

        // Login may return a newly generated CSRF token.
        if (result.data?.csrf_token) {
            this.csrfToken = result.data.csrf_token;
        }

        return result;
    },

    async logout() {

        const result = await this.request('/api/auth/logout', {
            method: 'POST'
        });

        // The backend has destroyed the PHP session.
        this.csrfToken = null;

        return result;
    }
};