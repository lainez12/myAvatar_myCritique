<script setup lang="ts">
import { useAuthStore } from '../stores/auth';
import UserAvatar from '../components/UserAvatar.vue';

const authStore = useAuthStore();
const user = authStore.user;

const handleDeleteAccount = () => {
    if (confirm("Are you sure you want to delete your account? This cannot be undone.")) {
        // TODO: Implement delete API call via store
        alert("Delete account functionality to be implemented in store/service");
    }
};
</script>

<template>
    <div class="container mx-auto px-4 py-8" v-if="user">
        <div class="bg-white rounded-lg shadow p-8 max-w-2xl mx-auto">
            <div class="flex items-center space-x-6 mb-8">
                <UserAvatar :email="user.username + '@example.com'" :size="100" /> <!-- Placeholder email composition if email missing in token -->
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">{{ user.username }}</h1>
                    <p class="text-gray-500">{{ user.roles.includes('ROLE_ADMIN') ? 'Administrator' : 'User' }}</p>
                </div>
            </div>

            <div class="border-t pt-6 space-y-4">
                <h2 class="text-xl font-semibold">Account Actions</h2>
                <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-4">
                    <button @click="authStore.logout()" class="px-4 py-2 border border-blue-600 text-blue-600 rounded hover:bg-blue-50">
                        Logout
                    </button>
                    <button @click="handleDeleteAccount" class="px-4 py-2 border border-red-600 text-red-600 rounded hover:bg-red-50">
                        Delete Account
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div v-else class="text-center py-12">
        <p>Please log in.</p>
    </div>
</template>
