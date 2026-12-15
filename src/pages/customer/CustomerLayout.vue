<script setup lang="ts">
import CabinetFrame from '../../components/cabinet/CabinetFrame.vue';

const items = [
  { to: '/cabinet/customer', label: 'Обзор' },
  { to: '/cabinet/customer/orders', label: 'Заказы' },
  { to: '/cabinet/customer/wallet', label: 'Избранное' },
  { to: '/driver-search', label: 'Поиск' },
];
</script>

<template>
  <CabinetFrame role="customer" :items="items">
    <RouterView />
  </CabinetFrame>
</template>
