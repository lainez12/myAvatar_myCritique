<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import type { Formation } from '../types/Formation';
import formationService from '../services/formationService';

const formations = ref<Formation[]>([]);
const loading = ref(true);
const error = ref<string | null>(null);
const searchTerm = ref('');
const statusFilter = ref<'ALL' | 'PUBLISHED' | 'PENDING'>('PUBLISHED');

onMounted(async () => {
  try {
    const response = await formationService.getAll();
    formations.value = response['hydra:member'] || [];
  } catch (e: any) {
    error.value = 'Failed to load formations.';
    console.error(e);
  } finally {
    loading.value = false;
  }
});

const filteredFormations = computed(() => {
    return formations.value.filter(f => {
        const matchesSearch = f.name.toLowerCase().includes(searchTerm.value.toLowerCase()) || 
                              f.school.toLowerCase().includes(searchTerm.value.toLowerCase());
        const matchesStatus = statusFilter.value === 'ALL' || f.status === statusFilter.value;
        return matchesSearch && matchesStatus;
    });
});
</script>

<template>
  <main class="container mx-auto px-4 py-8">
    <div class="flex flex-col md:flex-row justify-between items-center mb-8">
        <h1 class="text-4xl font-bold text-gray-800 mb-4 md:mb-0">Explore Formations</h1>
        <div class="flex space-x-4">
            <input v-model="searchTerm" type="text" placeholder="Search..." class="border rounded px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500">
            <select v-model="statusFilter" class="border rounded px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500">
                <option value="ALL">All Status</option>
                <option value="PUBLISHED">Published</option>
                <option value="PENDING">Pending</option>
            </select>
        </div>
    </div>

    <div v-if="loading" class="text-center text-gray-600 py-12">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
        <p>Loading formations...</p>
    </div>
    <div v-else-if="error" class="bg-red-100 text-red-700 p-4 rounded text-center">{{ error }}</div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-for="formation in filteredFormations" :key="formation.id" class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
        <div class="p-6">
          <div class="flex justify-between items-start mb-2">
               <h2 class="text-xl font-bold text-gray-900 line-clamp-1" :title="formation.name">{{ formation.name }}</h2>
               <span class="text-xs font-bold px-2 py-1 rounded uppercase tracking-wide" 
                     :class="formation.status === 'PUBLISHED' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'">
                   {{ formation.status }}
               </span>
          </div>
          <p class="text-gray-600 mb-4 text-sm"><span class="font-semibold">School:</span> {{ formation.school }}</p>
          <p class="text-gray-500 mb-4 line-clamp-2">{{ formation.description || 'No description available.' }}</p>
          
          <div class="flex justify-end pt-4 border-t border-gray-100">
            <RouterLink :to="`/formations/${formation.id}`" class="text-blue-600 hover:text-blue-800 font-medium text-sm flex items-center group">
                View Details 
                <span class="ml-1 group-hover:translate-x-1 transition-transform">&rarr;</span>
            </RouterLink>
          </div>
        </div>
      </div>
    </div>
    <div v-if="!loading && !error && filteredFormations.length === 0" class="text-center py-12 text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-300">
        No formations found matching your criteria.
    </div>
  </main>
</template>
