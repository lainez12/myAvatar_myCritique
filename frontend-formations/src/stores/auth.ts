import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { jwtDecode } from 'jwt-decode';
import axios from 'axios';
import { useToast } from 'vue-toastification';
import type { User } from '@/types/User';
import router from '@/router';
import api from '@/services/api';

export const useAuthStore = defineStore('auth', () => {
    const token = ref<string | null>(localStorage.getItem('token'));
    const user = ref<User | null>(null);
    const toast = useToast();

    // Initialize user from existing token
    if (token.value) {
        try {
            const decoded: any = jwtDecode(token.value);
            // Verify expiration
            if (decoded.exp * 1000 < Date.now()) {
                throw new Error("Expired");
            }
            user.value = {
                id: decoded.id || 0, // Fallback, though backend usually sends it in body now
                username: decoded.username,
                email: decoded.email || '',
                roles: decoded.roles || []
            };
        } catch (e) {
            token.value = null;
            localStorage.removeItem('token');
        }
    }

    const isAuthenticated = computed(() => !!token.value);
    const isAdmin = computed(() => user.value?.roles.includes('ROLE_ADMIN') || false);

    async function login(credentials: any) {
        try {
            const response = await api.post('/login_check', credentials);

            console.log("Login Response:", response.data);

            // Standard Token Auth: expecting { token: "..." } plus our custom fields
            const newToken = response.data.token;
            if (!newToken) {
                throw new Error("Token missing in response!");
            }

            setToken(newToken, response.data);
            toast.success("Login successful!");
            router.push('/');
        } catch (e: any) {
            console.error("Login Error:", e.response?.data || e.message);
            toast.error("Login failed. Check your credentials.");
            throw e;
        }
    }

    async function register(userData: any) {
        try {
            await api.post('/users', userData);
            toast.success("Registration successful! Please login.");
            router.push('/login');
        } catch (e: any) {
            toast.error("Registration failed: " + (e.response?.data?.['hydra:description'] || e.message));
            console.error("Registration Error:", e.response?.data || e);
            throw e;
        }
    }

    function logout() {
        token.value = null;
        user.value = null;
        localStorage.removeItem('token');
        toast.info("Logged out.");
        router.push('/login');
    }

    function setToken(newToken: string, extraData: any = {}) {
        token.value = newToken;
        localStorage.setItem('token', newToken);

        // Decode token to get roles/username if not provided in extraData
        // But our custom listener ensures valid data in response.
        const decoded: any = jwtDecode(newToken);

        user.value = {
            id: extraData.id || 0,
            username: extraData.username || decoded.username,
            email: extraData.email || '',
            roles: extraData.roles || decoded.roles
        };
    }

    return {
        token,
        user,
        isAuthenticated,
        isAdmin,
        login,
        register,
        logout
    };
});
