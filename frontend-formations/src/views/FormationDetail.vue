<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useToast } from 'vue-toastification';
import { useAuthStore } from '../stores/auth';
import api from '../services/api';
import favoriteService from '../services/favoriteService';
import type { Formation } from '../types/Formation';
import formationService from '../services/formationService';
import AddCritique from '../components/AddCritique.vue';
import UserAvatar from '../components/UserAvatar.vue';

const route = useRoute();
const router = useRouter();
const toast = useToast();
const authStore = useAuthStore();

const formation = ref<Formation | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);

const fetchFormation = async () => {
  const id = Number(route.params.id);
  if (!id) return;
  try {
    formation.value = await formationService.get(id);
  } catch (e: any) {
    error.value = 'Failed to load formation details.';
    console.error(e);
  }
};

onMounted(async () => {
  loading.value = true;
  await fetchFormation();
  loading.value = false;
});

const handleDelete = async () => {
    if (!formation.value || !confirm("Are you sure you want to delete this formation?")) return;
    try {
        await formationService.delete(formation.value.id);
        toast.success("Formation deleted.");
        router.push('/');
    } catch (e) {
        toast.error("Failed to delete.");
    }
};

const handleCritiqueAdded = () => {
    fetchFormation(); // Reload data to show new critique
};

const toggleFavorite = async () => {
    if (!formation.value || !authStore.user) return;
    try {
        // We need to pass the CURRENT favorites of the user to the service to toggle
        // Ideally we should have the user's favorites in the authStore or fetch them.
        // For now, let's assume we fetch them or they are in the user object
        // The API schema shows User has 'favorites' array.
        // Let's assume authStore.setUser updates it or we fetch fresh user data.
        
        // Simple optimisic UI or just call service
        // Since we don't have the user's full favorite list handy without fetching "me"
        // We might need to fetch the user first.
        const userResponse = await api.get(`/users/${authStore.user.id}`);
        const currentFavorites = userResponse.data.favorites.map((f: any) => f['@id'] || f); // Extract IRIs
        
        await favoriteService.toggleFavorite(currentFavorites, `/api/formations/${formation.value.id}`, authStore.user.id);
        
        toast.success("Favorites updated!");
    } catch (e) {
        console.error(e);
        toast.error("Failed to update favorites.");
    }
};
</script>

<template>
  <div class="container mx-auto px-4 py-8">
    <RouterLink to="/" class="text-blue-600 hover:underline mb-4 inline-block">&larr; Back to Formations</RouterLink>

    <div v-if="loading" class="text-center py-12">Loading...</div>
    <div v-else-if="error" class="text-center text-red-600">{{ error }}</div>
    <div v-else-if="formation" class="bg-white rounded-lg shadow-lg overflow-hidden">
      <!-- Header -->
      <div class="bg-gray-50 p-8 border-b">
          <div class="flex justify-between items-start">
              <div>
                  <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ formation.name }}</h1>
                  <p class="text-gray-600 text-lg">{{ formation.school }}</p>
              </div>
              <div class="flex space-x-3">
                  <button v-if="authStore.isAuthenticated" @click="toggleFavorite" class="text-2xl text-gray-400 hover:text-red-500 transition" title="Add to Favorites">
                      ♥
                  </button>
                  <button v-if="authStore.isAdmin" @click="handleDelete" class="bg-red-100 text-red-700 px-3 py-1 rounded text-sm hover:bg-red-200 transition">
                      Delete (Admin)
                  </button>
              </div>
          </div>
      </div>

      <div class="p-8 grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Main Content -->
        <div class="md:col-span-2 space-y-6">
            <div>
                <h3 class="font-semibold text-gray-700 uppercase tracking-wider mb-2 text-sm">Description</h3>
                <p class="text-gray-700 leading-relaxed">{{ formation.description || 'No description provided.' }}</p>
            </div>
            
            <div class="grid grid-cols-2 gap-4 bg-blue-50 p-4 rounded-lg">
                <div>
                   <span class="block text-xs font-bold text-blue-800 uppercase">Duration</span>
                   <span class="text-blue-900">{{ formation.duration || 'N/A' }}</span>
                </div>
                <div>
                   <span class="block text-xs font-bold text-blue-800 uppercase">Status</span>
                   <span class="text-blue-900">{{ formation.status }}</span>
                </div>
            </div>

            <!-- Reviews Section -->
            <div class="pt-8 border-t">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">Reviews ({{ formation.critiques.length }})</h2>
                </div>
                
                <div v-if="formation.critiques.length === 0" class="text-center py-8 bg-gray-50 rounded text-gray-500 italic">
                    No reviews yet. Be the first to review!
                </div>
                <div v-else class="space-y-4">
                    <div v-for="critique in formation.critiques" :key="critique.id" class="p-4 border rounded-lg bg-gray-50 flex items-start space-x-4">
                        <UserAvatar :email="'user' + critique.id + '@example.com'" :size="40" />
                        <div>
                            <div class="flex items-center mb-1">
                                <span class="font-bold text-gray-900 mr-2">User (Review #{{ critique.id }})</span>
                                <div class="flex text-yellow-400 text-sm">
                                    <span v-for="n in 5" :key="n">{{ n <= critique.rating ? '★' : '☆' }}</span>
                                </div>
                            </div>
                            <p class="text-gray-700">{{ critique.comment }}</p>
                        </div>
                    </div>
                </div>

                <!-- Add Critique Form -->
                <AddCritique v-if="authStore.isAuthenticated" :formationId="`/api/formations/${formation.id}`" @critique-added="handleCritiqueAdded" />
                <div v-else class="mt-8 p-4 bg-gray-100 rounded text-center">
                    <RouterLink to="/login" class="text-blue-600 hover:underline font-medium">Log in</RouterLink> to write a review.
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <div v-if="formation.link" class="bg-gray-50 p-4 rounded-lg border">
                <h3 class="font-bold text-gray-800 mb-2">Createur</h3>
                 <div class="flex items-center space-x-2 mb-4">
                     <UserAvatar :email="formation.author.name + '@example.com'" :size="32" />
                     <span class="text-gray-700">{{ formation.author.name }}</span>
                 </div>
                 <a :href="formation.link" target="_blank" class="block w-full text-center bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                     Visit Website
                 </a>
            </div>
        </div>
      </div>
    </div>
  </div>
</template>
