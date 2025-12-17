<script setup lang="ts">
import { computed } from 'vue';
import CryptoJS from 'crypto-js';

const props = defineProps<{
    email?: string;
    size?: number;
}>();

const avatarUrl = computed(() => {
    // If no email, return a default placeholder or empty
    // MyAvatar logic: https://www.gravatar.com/avatar/HASH?d=identicon usually, assuming MyAvatar works similarly or redirect to a specific service
    // The prompt says: "use their address email (information that you give the API). It suffices to hash its address email and access the file with a link to the site of MyAvatar."
    // Assuming MyAvatar is hosted at localhost:8888 based on docker-compose apache port.
    // Let's assume URL pattern: http://localhost:8888/avatar/[HASH]
    
    if (!props.email) return 'https://via.placeholder.com/150';
    
    const hash = CryptoJS.SHA256(props.email.trim().toLowerCase()).toString();
    return `http://localhost:8888/avatar/${hash}`;
});

const sizeClass = computed(() => {
    const s = props.size || 40;
    return `width: ${s}px; height: ${s}px;`;
});
</script>

<template>
    <img :src="avatarUrl" alt="User Avatar" class="rounded-full object-cover border border-gray-200" :style="sizeClass" @error="($event.target as HTMLImageElement).src = 'https://via.placeholder.com/150'">
</template>
