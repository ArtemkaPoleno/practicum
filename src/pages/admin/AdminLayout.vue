<script setup lang="ts">
import CabinetFrame from '../../components/cabinet/CabinetFrame.vue';

const items = [
  { to: '/cabinet/admin', label: 'Сводка' },
  { to: '/cabinet/admin/orders', label: 'Техника' },
  { to: '/cabinet/admin/materials', label: 'Материалы' },
];
</script>

<template>
  <CabinetFrame role="admin" :items="items">
    <RouterView />
  </CabinetFrame>
</template>
