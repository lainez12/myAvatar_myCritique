<script setup lang="ts">
import { RouterLink } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import UserAvatar from './UserAvatar.vue';

const authStore = useAuthStore();
</script>

<template>
    <header class="bg-white shadow sticky top-0 z-50">
        <div class="container mx-auto px-4 h-16 flex justify-between items-center">
            <RouterLink to="/" class="text-xl font-bold text-blue-600 flex items-center space-x-2">
                <span>MyAvatar Formations</span>
            </RouterLink>

            <nav class="hidden md:flex items-center space-x-6">
                <RouterLink to="/" class="text-gray-600 hover:text-blue-600">Formations</RouterLink>
                <div v-if="authStore.isAuthenticated" class="flex items-center space-x-4">
                     <RouterLink to="/formations/create" class="bg-blue-600 text-white px-4 py-2 rounded-full hover:bg-blue-700 transition">
                        + New Formation
                     </RouterLink>
                     <div class="relative group">
                        <RouterLink to="/profile" class="flex items-center space-x-2 focus:outline-none">
                            <span class="text-gray-800 font-medium">{{ authStore.user?.username }}</span>
                            <UserAvatar :email="authStore.user?.username + '@example.com'" :size="32" />
                        </RouterLink>
                     </div>
                </div>
                <div v-else class="space-x-4">
                    <RouterLink to="/login" class="text-gray-600 hover:text-blue-600">Login</RouterLink>
                    <RouterLink to="/register" class="text-blue-600 font-medium hover:underline">Register</RouterLink>
                </div>
            </nav>
        </div>
    </header>
</template>
