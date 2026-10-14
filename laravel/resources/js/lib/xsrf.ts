/** Laravel's CSRF token from the XSRF-TOKEN cookie, for fetch() calls that Inertia doesn't make for us. */
export function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}
