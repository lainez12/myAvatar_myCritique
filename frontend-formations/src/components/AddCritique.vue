<script setup lang="ts">
import { ref } from 'vue';
import { useToast } from 'vue-toastification';
import critiqueService from '../services/critiqueService';

const props = defineProps<{
    formationId: string; // The IRI or ID depending on API expectation. Usually IRI for relations in API Platform unless using ID writes.
    // If standard Hydra/API Platform: "formation": "/api/formations/1"
}>();

const emit = defineEmits(['critique-added']);

const toast = useToast();
const rating = ref(5);
const comment = ref('');
const loading = ref(false);

const submit = async () => {
    loading.value = true;
    try {
        await critiqueService.create({
            rating: rating.value,
            comment: comment.value,
            formation: props.formationId // Needs to be IRI usually: /api/formations/{id}
        });
        toast.success("Review added!");
        comment.value = '';
        rating.value = 5;
        emit('critique-added');
    } catch (e: any) {
        toast.error("Failed to add review.");
        console.error(e);
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div class="bg-white rounded-lg shadow p-6 mt-6 border-t-4 border-blue-500">
        <h3 class="text-xl font-bold mb-4">Add a Review</h3>
        <form @submit.prevent="submit">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Rating</label>
                <div class="flex space-x-2">
                    <button v-for="star in 5" :key="star" type="button" 
                            @click="rating = star"
                            class="text-2xl focus:outline-none transition-colors"
                            :class="star <= rating ? 'text-yellow-400' : 'text-gray-300'">
                        ★
                    </button>
                </div>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Comment</label>
                <textarea v-model="comment" rows="3" required class="w-full border rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
            </div>
            <div class="flex justify-end">
                <button type="submit" :disabled="loading" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition disabled:opacity-50">
                    {{ loading ? 'Submitting...' : 'Submit Review' }}
                </button>
            </div>
        </form>
    </div>
</template>
