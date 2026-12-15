<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { apiPost, ApiError } from '../services/api';
import DriverLocationMap from '../components/DriverLocationMap.vue';
import { authStore } from '../stores/auth';
import type { Vehicle } from '../types/api';
import type { MapPoint } from '../types/map';

const vehicles = computed<Vehicle[]>(() => authStore.state.user?.vehicles || []);
const isOnline = ref(Boolean(authStore.state.user?.driver_state?.is_online));
const selectedVehicleId = ref('');
const currentPoint = ref<{ latitude: number; longitude: number } | null>(null);
const mapPoint = computed<MapPoint | null>(() => currentPoint.value
  ? { lat: currentPoint.value.latitude, lng: currentPoint.value.longitude }
  : null);
const errorMessage = ref('');
const locationMessage = ref('');
const isUpdating = ref(false);
let watchId: number | null = null;
let lastGpsUpdate = 0;

const pointLabel = computed(() => currentPoint.value
  ? `${currentPoint.value.latitude.toFixed(5)}, ${currentPoint.value.longitude.toFixed(5)}`
  : 'Местоположение ещё не передано');

async function reportCoordinates(latitude: number, longitude: number): Promise<void> {
  try {
    await apiPost('/driver/update-gps', { latitude, longitude });
    currentPoint.value = { latitude, longitude };
    locationMessage.value = 'Местоположение обновлено.';
    errorMessage.value = '';
  } catch (error) {
    errorMessage.value = error instanceof ApiError ? error.message : 'Не удалось обновить местоположение.';
  }
}

function startLocationWatch(): void {
  if (!navigator.geolocation) {
    locationMessage.value = 'Геолокация не поддерживается браузером.';
    return;
  }

  watchId = navigator.geolocation.watchPosition(
    (position) => {
      const { latitude, longitude } = position.coords;
      currentPoint.value = { latitude, longitude };
      if (Date.now() - lastGpsUpdate < 20000) return;
      lastGpsUpdate = Date.now();
      void reportCoordinates(latitude, longitude);
    },
    (error) => {
      locationMessage.value = error.message || 'Разрешите доступ к местоположению, чтобы обновлять точку на линии.';
    },
    { enableHighAccuracy: true, maximumAge: 10000, timeout: 15000 },
  );
}

function stopLocationWatch(): void {
  if (watchId !== null) navigator.geolocation.clearWatch(watchId);
  watchId = null;
}

async function toggleLine(): Promise<void> {
  errorMessage.value = '';
  locationMessage.value = '';
  if (!isOnline.value && !selectedVehicleId.value) {
    errorMessage.value = 'Выберите транспорт, на котором выходите на линию.';
    return;
  }

  isUpdating.value = true;
  try {
    await apiPost('/driver/toggle-line', {
      is_online: !isOnline.value,
      ...(!isOnline.value ? { vehicle_id: Number(selectedVehicleId.value) } : {}),
    });
    isOnline.value = !isOnline.value;
    await authStore.loadProfile();
    if (isOnline.value) startLocationWatch();
    else {
      stopLocationWatch();
      currentPoint.value = null;
    }
  } catch (error) {
    errorMessage.value = error instanceof ApiError ? error.message : 'Не удалось изменить статус линии.';
  } finally {
    isUpdating.value = false;
  }
}

function updateLocationOnce(): void {
  if (!navigator.geolocation) {
    locationMessage.value = 'Геолокация не поддерживается браузером.';
    return;
  }
  navigator.geolocation.getCurrentPosition(
    (position) => {
      void reportCoordinates(position.coords.latitude, position.coords.longitude);
    },
    (error) => {
      locationMessage.value = error.message || 'Не удалось получить местоположение.';
    },
    { enableHighAccuracy: true, timeout: 15000 },
  );
}

onMounted(() => {
  const state = authStore.state.user?.driver_state;
  if (state?.latitude !== null && state?.latitude !== undefined && state.longitude !== null && state.longitude !== undefined) {
    currentPoint.value = { latitude: state.latitude, longitude: state.longitude };
  }
  if (isOnline.value) startLocationWatch();
});

onBeforeUnmount(stopLocationWatch);
</script>

<template>
  <section class="workspace-page section-wrap">
    <div class="workspace-heading">
      <div>
        <p class="eyebrow eyebrow-dark">Кабинет водителя</p>
        <h1>Линия заказов</h1>
        <p>Управляйте доступностью и передавайте своё местоположение.</p>
      </div>
      <RouterLink class="button button-outline" to="/orders">Список заказов</RouterLink>
    </div>

    <div class="line-layout">
      <section class="workspace-card line-status-card">
        <div class="line-status">
          <span class="line-indicator" :class="{ online: isOnline }"></span>
          <div>
            <strong>{{ isOnline ? 'Вы на линии' : 'Вы не на линии' }}</strong>
            <p>{{ isOnline ? 'Водители на линии могут получать доступные заказы.' : 'Выберите машину и включите линию, чтобы видеть доступные заказы.' }}</p>
          </div>
        </div>
        <label class="form-field">
          <span>Транспорт для смены</span>
          <select v-model="selectedVehicleId" :disabled="isOnline || !vehicles.length">
            <option value="" disabled>{{ vehicles.length ? 'Выберите машину' : 'Сначала добавьте машину в профиле' }}</option>
            <option v-for="vehicle in vehicles" :key="vehicle.id" :value="String(vehicle.id)">
              {{ vehicle.mark }} {{ vehicle.model }} — {{ vehicle.mode_transport?.name || 'спецтехника' }}
            </option>
          </select>
        </label>
        <p v-if="!vehicles.length" class="line-hint">
          <RouterLink to="/profile">Добавить транспорт в профиле →</RouterLink>
        </p>
        <button class="button" :class="isOnline ? 'button-outline' : 'button-yellow'" type="button" :disabled="isUpdating" @click="toggleLine">
          {{ isUpdating ? 'Обновляем…' : isOnline ? 'Завершить смену' : 'Выйти на линию' }}
        </button>
        <p v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>
      </section>

      <section class="workspace-card location-card">
        <div class="form-section-heading">
          <h2>Моё местоположение</h2>
          <span>{{ isOnline ? 'Обновляется во время смены' : 'Доступно на линии' }}</span>
        </div>
        <div class="location-display">
          <DriverLocationMap v-if="mapPoint" :point="mapPoint" />
          <div v-else class="location-map-empty">
            <span>◎</span>
            <p>Точка появится после получения геолокации.</p>
          </div>
          <p>{{ pointLabel }}</p>
        </div>
        <p v-if="locationMessage" class="line-hint" role="status">{{ locationMessage }}</p>
        <button v-if="isOnline" class="location-button" type="button" @click="updateLocationOnce">Обновить сейчас</button>
      </section>
    </div>

    <div class="line-stats">
      <article><span>Заказы</span><strong>Смотрите в разделе «Мои заказы»</strong></article>
      <article><span>Время на смене</span><strong>Статистика в API пока не предусмотрена</strong></article>
      <article><span>Заработок</span><strong>Кошелёк в API пока не предусмотрен</strong></article>
    </div>

    <div class="api-capability-note">
      <strong>Доступные заказы</strong>
      <p>Список заказов появится после выхода на линию. Чат и подробная статистика смены пока не предоставляются API.</p>
    </div>
  </section>
</template>
