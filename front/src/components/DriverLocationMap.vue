<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import L from 'leaflet';
import type { MapPoint } from '../types/map';

const props = defineProps<{ point: MapPoint | null }>();

const mapElement = ref<HTMLDivElement | null>(null);
let map: L.Map | null = null;
let marker: L.CircleMarker | null = null;

function updateMarker(point: MapPoint | null): void {
  if (!map) return;
  if (!point) {
    marker?.remove();
    marker = null;
    return;
  }

  if (marker) {
    marker.setLatLng([point.lat, point.lng]);
  } else {
    marker = L.circleMarker([point.lat, point.lng], {
      radius: 9,
      color: '#171717',
      weight: 3,
      fillColor: '#ffd400',
      fillOpacity: 1,
    }).addTo(map);
  }
  map.setView([point.lat, point.lng], Math.max(map.getZoom(), 13));
}

watch(() => props.point, updateMarker, { deep: true });

onMounted(() => {
  if (!mapElement.value) return;

  map = L.map(mapElement.value, { scrollWheelZoom: false })
    .setView(props.point ? [props.point.lat, props.point.lng] : [55.751, 37.618], props.point ? 13 : 5);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);
  updateMarker(props.point);
  window.setTimeout(() => map?.invalidateSize(), 100);
});

onBeforeUnmount(() => {
  map?.remove();
  map = null;
});
</script>

<template>
  <div ref="mapElement" class="driver-location-map" role="application" aria-label="Карта местоположения водителя"></div>
</template>
