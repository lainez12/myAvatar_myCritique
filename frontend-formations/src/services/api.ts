import axios from 'axios';

const api = axios.create({
    baseURL: 'http://localhost:8081/api',
    withCredentials: true, // Important for cookies
    headers: {
        'Content-Type': 'application/ld+json',
        'Accept': 'application/ld+json',
    },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem('token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

export default api;
