<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { apiGet, apiPost, ApiError } from '../../services/api';
import { authStore } from '../../stores/auth';
import type { AuthUser } from '../../types/api';

const drivers = ref<AuthUser[]>([]);
const errorMessage = ref('');
const notice = ref('');
const loading = ref(false);

async function load(): Promise<void> {
  if (!authStore.state.token) return;
  loading.value = true;
  errorMessage.value = '';
  try {
    const response = await apiGet<{ data: AuthUser[] }>('/drivers');
    drivers.value = response.data || [];
  } catch (error) {
    errorMessage.value = error instanceof ApiError ? error.message : 'Не удалось загрузить избранных водителей.';
  } finally {
    loading.value = false;
  }
}

async function toggle(driver: AuthUser): Promise<void> {
  notice.value = '';
  errorMessage.value = '';
  try {
    const response = await apiPost<{ message?: string }>(`/drivers/${driver.id}/toggle`);
    notice.value = response.message || 'Список избранного обновлён.';
    await load();
  } catch (error) {
    errorMessage.value = error instanceof ApiError ? error.message : 'Не удалось изменить избранное.';
  }
}

onMounted(() => {
  void load();
});
</script>

<template>
  <section>
    <div class="workspace-heading">
      <div>
        <h2>Избранные водители</h2>
        <p>Список приходит из аккаунта заказчика. Повторное нажатие убирает водителя из избранного.</p>
      </div>
    </div>
    <p v-if="!authStore.state.token" class="cabinet-copy">Войдите как заказчик, чтобы увидеть своих водителей.</p>
    <p v-else-if="loading" class="inline-state">Загружаем избранное…</p>
    <p v-if="notice" class="success-banner" role="status">{{ notice }}</p>
    <p v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>
    <p v-if="authStore.state.token && !loading && !drivers.length && !errorMessage" class="empty-state">В избранном пока никого нет.</p>
    <div v-else class="orders-list">
      <article v-for="driver in drivers" :key="driver.id" class="order-card">
        <div class="order-card-top">
          <strong>{{ driver.name }} {{ driver.surname }}</strong>
          <span>{{ driver.phone }}</span>
        </div>
        <button class="button button-outline" type="button" @click="toggle(driver)">Убрать из избранного</button>
      </article>
    </div>
  </section>
</template>
