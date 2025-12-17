import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import HomeView from '../views/HomeView.vue';
import FormationDetail from '../views/FormationDetail.vue';
import LoginView from '../views/LoginView.vue';
import RegisterView from '../views/RegisterView.vue';
import ProfileView from '../views/ProfileView.vue';
import CreateFormationView from '../views/CreateFormationView.vue';

const router = createRouter({
    history: createWebHistory(import.meta.env.BASE_URL),
    routes: [
        {
            path: '/',
            name: 'home',
            component: HomeView
        },
        {
            path: '/login',
            name: 'login',
            component: LoginView
        },
        {
            path: '/register',
            name: 'register',
            component: RegisterView
        },
        {
            path: '/profile',
            name: 'profile',
            component: ProfileView,
            meta: { requiresAuth: true }
        },
        {
            path: '/formations/create',
            name: 'create-formation',
            component: CreateFormationView,
            meta: { requiresAuth: true }
        },
        {
            path: '/favorites',
            name: 'favorites',
            // Dynamic import to avoid circular dependency issues if any
            component: () => import('../views/FavoritesView.vue'),
            meta: { requiresAuth: true }
        },
        {
            path: '/admin/users',
            name: 'admin-users',
            component: () => import('../views/AdminUsersView.vue'),
            meta: { requiresAuth: true, requiresAdmin: true }
        },
        {
            path: '/formations/:id',
            name: 'formation-detail',
            component: FormationDetail
        }
    ]
});

router.beforeEach((to, from, next) => {
    const authStore = useAuthStore();
    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        next('/login');
        // Simple admin check
    } else if (to.meta.requiresAdmin && !authStore.isAdmin) {
        next('/');
    } else {
        next();
    }
});
export default router;
