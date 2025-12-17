<script setup lang="ts">
import { ref, onMounted } from 'vue';
import favoriteService from '../services/favoriteService';
import type { Critique } from '../types/Formation'; // Re-using Critique type
import UserAvatar from '../components/UserAvatar.vue';

const critiques = ref<Critique[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        critiques.value = await favoriteService.getFavoritesCritiques();
    } catch (e) {
        console.error(e);
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">Latest Reviews from Your Favorites</h1>
        
        <div v-if="loading" class="text-center py-12">Loading...</div>
        <div v-else-if="critiques.length === 0" class="text-center py-12 bg-gray-50 rounded">
            You have no reviews in your favorites feed. Try adding some formations to your favorites!
        </div>
        <div v-else class="grid gap-6">
             <div v-for="critique in critiques" :key="critique.id" class="bg-white p-6 rounded-lg shadow border">
                  <div class="flex justify-between items-start mb-4">
                      <div>
                          <h2 class="text-lg font-bold text-gray-800">
                              Review on <RouterLink :to="`/formations/${critique.formation.split('/').pop()}`" class="text-blue-600 hover:underline">Formation</RouterLink>
                          </h2>
                          <div class="flex text-yellow-500 my-1">
                              <span v-for="n in 5" :key="n">{{ n <= critique.rating ? '★' : '☆' }}</span>
                          </div>
                      </div>
                      <span class="text-gray-400 text-sm">#{{ critique.id }}</span>
                  </div>
                  <p class="text-gray-700 italic">"{{ critique.comment }}"</p>
             </div>
        </div>
    </div>
</template>
