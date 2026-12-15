import { createRouter, createWebHistory } from 'vue-router';
import { authStore } from '../stores/auth';
import { ApiError } from '../services/api';
import SiteLayout from './layouts/SiteLayout.vue';
import HomePage from '../pages/HomePage.vue';
import LoginPage from '../pages/LoginPage.vue';
import RegistrationPage from '../pages/RegistrationPage.vue';
import CalculatorPage from '../pages/CalculatorPage.vue';
import DriverSearchPage from '../pages/DriverSearchPage.vue';
import DriverLinePage from '../pages/DriverLinePage.vue';
import OrdersPage from '../pages/OrdersPage.vue';
import ProfilePage from '../pages/ProfilePage.vue';
import WalletPage from '../pages/WalletPage.vue';

export const router = createRouter({
  history: createWebHistory(),
  scrollBehavior(to, _from, savedPosition) {
    if (savedPosition) return savedPosition;
    if (to.hash) return { el: to.hash, behavior: 'smooth' };
    return { top: 0 };
  },
  routes: [
    {
      path: '/',
      component: SiteLayout,
      children: [
        { path: '', name: 'home', component: HomePage },
        { path: 'login', name: 'login', component: LoginPage },
        { path: 'register', name: 'register', component: RegistrationPage },
        { path: 'calculator', name: 'calculator', component: CalculatorPage },
        {
          path: 'driver-search',
          name: 'driver-search',
          component: DriverSearchPage,
          meta: { requiresAuth: true, requiredRole: 'customer' },
        },
        {
          path: 'driver-line',
          name: 'driver-line',
          component: DriverLinePage,
          meta: { requiresAuth: true, requiredRole: 'driver' },
        },
        {
          path: 'orders',
          name: 'orders',
          component: OrdersPage,
          meta: { requiresAuth: true },
        },
        {
          path: 'profile',
          name: 'profile',
          component: ProfilePage,
          meta: { requiresAuth: true },
        },
        {
          path: 'wallet',
          name: 'wallet',
          component: WalletPage,
          meta: { requiresAuth: true },
        },
      ],
    },
    {
      path: '/:pathMatch(.*)*',
      redirect: '/',
    },
  ],
});

router.beforeEach(async (to) => {
  if (!to.meta.requiresAuth) return true;

  if (!authStore.state.token) {
    return { name: 'login', query: { redirect: to.fullPath } };
  }

  try {
    const user = authStore.state.user || await authStore.loadProfile();
    if (to.meta.requiredRole && user.active_role !== to.meta.requiredRole) {
      return { name: 'profile', query: { role: to.meta.requiredRole } };
    }
    return true;
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) authStore.clear();
    return {
      name: 'login',
      query: {
        redirect: to.fullPath,
        ...(error instanceof Error ? { error: error.message } : {}),
      },
    };
  }
});
