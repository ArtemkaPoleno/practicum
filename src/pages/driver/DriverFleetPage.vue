<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { apiDelete, apiPost, ApiError, getTransportTypes, mediaUrl } from '../../services/api';
import { authStore } from '../../stores/auth';
import type { TransportType, Vehicle } from '../../types/api';

const router = useRouter();
const transports = ref<TransportType[]>([]);
const errorMessage = ref('');
const notice = ref('');
const saving = ref(false);
const vehicles = computed<Vehicle[]>(() => authStore.state.user?.vehicles || []);
const draft = reactive({
  modeTransportId: '',
  mark: '',
  model: '',
  vin: '',
  photo: null as File | null,
});

function onPhoto(event: Event): void {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0] || null;
  if (file && file.size > 2 * 1024 * 1024) {
    errorMessage.value = 'Фото не больше 2 МБ.';
    input.value = '';
    return;
  }
  draft.photo = file;
}

async function addVehicle(): Promise<void> {
  errorMessage.value = '';
  notice.value = '';
  if (!authStore.state.token) {
    await router.push({ name: 'login', query: { redirect: '/cabinet/driver/fleet' } });
    return;
  }
  saving.value = true;
  const payload = new FormData();
  payload.set('mode_transports_id', draft.modeTransportId);
  payload.set('mark', draft.mark.trim());
  payload.set('model', draft.model.trim());
  payload.set('vin_or_body_number', draft.vin.trim());
  if (draft.photo) payload.set('photo', draft.photo);
  try {
    await apiPost('/vehicles', payload);
    await authStore.loadProfile();
    Object.assign(draft, { modeTransportId: '', mark: '', model: '', vin: '', photo: null });
    notice.value = 'Техника добавлена к вашему аккаунту.';
  } catch (error) {
    errorMessage.value = error instanceof ApiError ? error.message : 'Не удалось сохранить технику.';
  } finally {
    saving.value = false;
  }
}

async function removeVehicle(vehicle: Vehicle): Promise<void> {
  errorMessage.value = '';
  try {
    await apiDelete(`/vehicles/${vehicle.id}`);
    await authStore.loadProfile();
    notice.value = 'Техника удалена.';
  } catch (error) {
    errorMessage.value = error instanceof ApiError ? error.message : 'Не удалось удалить технику.';
  }
}

onMounted(async () => {
  if (authStore.state.token && !authStore.state.user) {
    try {
      await authStore.loadProfile();
    } catch {
      errorMessage.value = 'Профиль водителя не загрузился.';
    }
  }
  try {
    transports.value = await getTransportTypes();
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Каталог техники недоступен.';
  }
});
</script>

<template>
  <section>
    <div class="workspace-heading">
      <div>
        <h2>Моя техника</h2>
        <p>Газель, тоннаж, трал и остальная техника закрепляются за водителем и выбираются в предложении по заказу.</p>
      </div>
    </div>
    <p v-if="notice" class="success-banner" role="status">{{ notice }}</p>
    <p v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>

    <div v-if="!vehicles.length" class="empty-state">В аккаунте пока нет техники.</div>
    <div v-else class="profile-vehicle-list">
      <article v-for="vehicle in vehicles" :key="vehicle.id" class="profile-vehicle workspace-card">
        <img v-if="vehicle.photo_path" :src="mediaUrl(vehicle.photo_path) || undefined" :alt="`${vehicle.mark} ${vehicle.model}`" />
        <div class="profile-vehicle-info">
          <strong>{{ vehicle.mark }} {{ vehicle.model }}</strong>
          <span>{{ vehicle.mode_transport?.name || 'Техника' }} · {{ vehicle.vin_or_body_number }}</span>
        </div>
        <button class="inline-button remove-vehicle" type="button" @click="removeVehicle(vehicle)">Удалить</button>
      </article>
    </div>

    <form class="workspace-card cabinet-block" @submit.prevent="addVehicle">
      <h2>Добавить единицу</h2>
      <div class="form-grid">
        <label class="form-field">
          <span>Вид</span>
          <select v-model="draft.modeTransportId" required>
            <option value="" disabled>Выберите</option>
            <option v-for="transport in transports" :key="transport.id" :value="String(transport.id)">{{ transport.name }}</option>
          </select>
        </label>
        <label class="form-field"><span>Марка</span><input v-model="draft.mark" required /></label>
        <label class="form-field"><span>Модель</span><input v-model="draft.model" required /></label>
        <label class="form-field"><span>VIN или номер кузова</span><input v-model="draft.vin" required /></label>
        <label class="form-field"><span>Фото</span><input type="file" accept="image/jpeg,image/png" @change="onPhoto" /></label>
      </div>
      <button class="button button-yellow" type="submit" :disabled="saving">{{ saving ? 'Сохраняем…' : 'Сохранить технику' }}</button>
    </form>
  </section>
</template>
