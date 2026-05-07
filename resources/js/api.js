import axios from 'axios';

const client = axios.create({
    baseURL: '/v1',
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

export function setAuthToken(token) {
    if (token) {
        client.defaults.headers.common.Authorization = `Bearer ${token}`;
        localStorage.setItem('auth_token', token);
    } else {
        delete client.defaults.headers.common.Authorization;
        localStorage.removeItem('auth_token');
    }
}

const stored = localStorage.getItem('auth_token');
if (stored) {
    setAuthToken(stored);
}

export { client };
