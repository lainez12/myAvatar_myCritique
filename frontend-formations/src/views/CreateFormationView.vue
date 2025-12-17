<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useToast } from 'vue-toastification';
import formationService from '../services/formationService';

const router = useRouter();
const toast = useToast();

const form = ref({
    name: '',
    school: '',
    description: '',
    duration: '',
    link: ''
});
const loading = ref(false);

const submit = async () => {
    loading.value = true;
    try {
        await formationService.create(form.value);
        toast.success("Formation created successfully!");
        router.push('/');
    } catch (e: any) {
        toast.error("Failed to create formation. Please check your inputs.");
        console.error(e);
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div class="container mx-auto px-4 py-8 max-w-2xl">
        <h1 class="text-3xl font-bold mb-6 text-gray-800">Create New Formation</h1>
        <div class="bg-white rounded-lg shadow p-6">
            <form @submit.prevent="submit" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                    <input v-model="form.name" type="text" required class="w-full border rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">School</label>
                    <input v-model="form.school" type="text" required class="w-full border rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea v-model="form.description" rows="4" class="w-full border rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Duration</label>
                        <input v-model="form.duration" type="text" placeholder="e.g. 3 years" class="w-full border rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Website Link</label>
                        <input v-model="form.link" type="url" placeholder="https://..." class="w-full border rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
                <div class="flex justify-end pt-4">
                    <button type="submit" :disabled="loading" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition disabled:opacity-50">
                        {{ loading ? 'Creating...' : 'Create Formation' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
