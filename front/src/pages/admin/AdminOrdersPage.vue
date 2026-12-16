<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { getTransportTypes } from '../../services/api';
import type { TransportType } from '../../types/api';

const transports = ref<TransportType[]>([]);
const errorMessage = ref('');
const loading = ref(true);

onMounted(async () => {
  try {
    transports.value = await getTransportTypes();
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Каталог техники не загрузился.';
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <section>
    <div class="workspace-heading">
      <div>
        <h2>Виды техники</h2>
        <p>Администратор на сервере управляет видами техники. Общего списка всех заказов в API нет.</p>
      </div>
    </div>
    <p v-if="loading" class="inline-state">Загружаем каталог…</p>
    <p v-else-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>
    <p v-else-if="!transports.length" class="empty-state">Видов техники пока нет.</p>
    <ul v-else class="cabinet-rules">
      <li v-for="transport in transports" :key="transport.id">{{ transport.name }}</li>
    </ul>
  </section>
</template>
