<script setup lang="ts">
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import type { AccountRole } from '../../account/roles';
import { roleLabels } from '../../account/roles';
import { mediaUrl } from '../../services/api';
import { authStore } from '../../stores/auth';

const props = defineProps<{
  role: AccountRole;
  items: Array<{ to: string; label: string }>;
}>();

const route = useRoute();
const user = computed(() => authStore.state.user);
const fullName = computed(() => {
  const account = user.value;
  if (!account) return 'Гость';
  return [account.name, account.surname].filter(Boolean).join(' ');
});
const initials = computed(() => {
  const account = user.value;
  if (!account) return 'Я';
  return `${account.name?.[0] || ''}${account.surname?.[0] || ''}`.toUpperCase() || 'Я';
});
const avatarUrl = computed(() => mediaUrl(user.value?.avatar));
const onLine = computed(() => props.role === 'driver' && Boolean(user.value?.driver_state?.is_online));
const offLine = computed(() => props.role === 'driver' && Boolean(user.value) && !user.value?.driver_state?.is_online);
</script>

<template>
  <div class="cabinet-shell section-wrap">
    <aside class="cabinet-side">
      <RouterLink class="cabinet-identity" :to="user ? '/profile' : '/login'">
        <span class="cabinet-avatar">
          <img v-if="avatarUrl" :src="avatarUrl" alt="" />
          <span v-else>{{ initials }}</span>
        </span>
        <span class="cabinet-identity-copy">
          <span class="cabinet-kicker">Аккаунт</span>
          <strong>{{ fullName }}</strong>
          <span class="cabinet-phone">{{ user?.phone || 'Телефон появится после входа' }}</span>
          <span class="cabinet-badges">
            <span class="cabinet-role">{{ roleLabels[role] }}</span>
            <span v-if="onLine" class="cabinet-role cabinet-role-live">На линии</span>
            <span v-else-if="offLine" class="cabinet-role">Не на линии</span>
          </span>
        </span>
      </RouterLink>
      <nav class="cabinet-menu" :aria-label="`Разделы кабинета`">
        <RouterLink
          v-for="item in items"
          :key="item.to"
          :to="item.to"
          :class="{ 'is-current': route.path === item.to }"
          :aria-current="route.path === item.to ? 'page' : undefined"
        >
          {{ item.label }}
        </RouterLink>
      </nav>
    </aside>
    <div class="cabinet-main">
      <slot />
    </div>
    <nav class="cabinet-dock" :aria-label="`Разделы кабинета`">
      <RouterLink
        v-for="item in items"
        :key="`dock-${item.to}`"
        :to="item.to"
        :class="{ 'is-current': route.path === item.to }"
        :aria-current="route.path === item.to ? 'page' : undefined"
      >
        {{ item.label }}
      </RouterLink>
    </nav>
  </div>
</template>
