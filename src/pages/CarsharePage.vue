<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import CarshareMap from '../components/carshare/CarshareMap.vue';
import { vehicleKinds } from '../carshare/catalog';
import { cityCenter } from '../carshare/routes';
import { fleet } from '../carshare/remoteFleet';
import { statusLabels, type VehicleKind, type VehicleStatus } from '../carshare/types';

const mapRef = ref<InstanceType<typeof CarshareMap> | null>(null);
const query = ref('');
const status = ref<'all' | VehicleStatus>('all');
const kind = ref<'all' | VehicleKind>('all');
const selectedId = ref<string | null>(null);
const revision = ref(0);
const geoNote = ref('');

const visibleCars = computed(() => {
  revision.value;
  const text = query.value.trim().toLowerCase();
  return fleet.cars().filter((car) => {
    if (status.value !== 'all' && car.status !== status.value) return false;
    if (kind.value !== 'all' && car.kind !== kind.value) return false;
    if (!text) return true;
    return `${car.model} ${car.plate} ${car.kindLabel}`.toLowerCase().includes(text);
  });
});

const visibleIds = computed(() => visibleCars.value.map((car) => car.id));
const freeOnMap = computed(() => {
  revision.value;
  return fleet.cars().filter((car) => car.status === 'free').length;
});

function kindCount(id: VehicleKind): number {
  revision.value;
  return fleet.cars().filter((car) => car.kind === id).length;
}

function selectCar(id: string): void {
  if (!id) {
    selectedId.value = null;
    return;
  }
  selectedId.value = id;
  const car = fleet.cars().find((item) => item.id === id);
  if (car) mapRef.value?.panTo(car.lat, car.lon, 16);
}

async function showFree(): Promise<void> {
  status.value = 'free';
  await nextTick();
  mapRef.value?.fit(fleet.cars().filter((car) => car.status === 'free'));
}

function showCity(): void {
  geoNote.value = '';
  mapRef.value?.panTo(cityCenter[0], cityCenter[1], 15);
}

async function locate(): Promise<void> {
  geoNote.value = (await mapRef.value?.focusUser()) || '';
}

onMounted(() => {
  fleet.start();
  const unsubscribe = fleet.subscribe(() => {
    revision.value += 1;
  });
  const timer = window.setInterval(() => {
    revision.value += 1;
  }, 500);
  onBeforeUnmount(() => {
    unsubscribe();
    window.clearInterval(timer);
    fleet.stop();
  });
});
</script>

<template>
  <section class="carshare-page">
    <div class="carshare-stage">
      <aside class="carshare-panel">
        <div class="carshare-tools">
          <p class="eyebrow eyebrow-dark">{{ fleet.fromServer() ? 'Ижевск' : 'Ижевск · демо' }}</p>
          <h1>Техника</h1>
          <p class="carshare-lead">{{ freeOnMap }} свободных из {{ fleet.cars().length }}. {{ fleet.fromServer() ? 'Координаты и статусы приходят с сервера.' : 'Сервер ещё не отдаёт список техники, поэтому на карте учебный парк.' }}</p>
          <label class="carshare-field">
            <span>Поиск</span>
            <input v-model="query" type="search" placeholder="Газель, КамАЗ или номер" />
          </label>
          <div class="carshare-chips" role="group" aria-label="Статус">
            <button type="button" :class="{ 'is-on': status === 'all' }" @click="status = 'all'">Все</button>
            <button type="button" :class="{ 'is-on': status === 'free' }" @click="status = 'free'"><i data-status="free"></i>Свободна</button>
            <button type="button" :class="{ 'is-on': status === 'busy' }" @click="status = 'busy'"><i data-status="busy"></i>Занята</button>
          </div>
          <button class="button button-yellow carshare-wide" type="button" @click="showFree">Показать свободные</button>
        </div>

        <nav class="kind-nav" aria-label="Виды техники">
          <button type="button" :class="{ 'is-on': kind === 'all' }" @click="kind = 'all'">
            <span>Вся техника</span>
            <em>{{ fleet.cars().length }}</em>
          </button>
          <button
            v-for="item in vehicleKinds"
            :key="item.kind"
            type="button"
            :class="{ 'is-on': kind === item.kind }"
            @click="kind = item.kind"
          >
            <img :src="item.image" alt="" />
            <span>{{ item.kindLabel }}</span>
            <em>{{ kindCount(item.kind) }}</em>
          </button>
        </nav>

        <div class="carshare-scroll">
          <p v-if="!visibleCars.length" class="carshare-empty">Нет такой техники.</p>
          <button
            v-for="car in visibleCars"
            :key="car.id"
            class="car-row"
            :class="{ 'is-selected': car.id === selectedId }"
            type="button"
            @click="selectCar(car.id)"
          >
            <img :src="car.image" :alt="car.kindLabel" />
            <span class="car-row-copy">
              <strong>{{ car.model }}</strong>
              <small>{{ car.plate }} · {{ statusLabels[car.status] }}</small>
            </span>
          </button>
        </div>
      </aside>

      <CarshareMap
        ref="mapRef"
        :feed="fleet"
        :visible-ids="visibleIds"
        :selected-id="selectedId"
        @select="selectCar"
      >
        <button class="button button-outline" type="button" @click="locate">Моё место</button>
        <button class="button button-outline" type="button" @click="showCity">Ижевск</button>
        <p v-if="geoNote" class="carshare-geo" role="status">{{ geoNote }}</p>
      </CarshareMap>
    </div>
  </section>
</template>
