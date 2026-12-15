<script setup lang="ts">
import CabinetFrame from '../../components/cabinet/CabinetFrame.vue';

const items = [
  { to: '/cabinet/loader', label: 'Обзор' },
  { to: '/cabinet/loader/orders', label: 'Заказы' },
  { to: '/cabinet/loader/services', label: 'Услуги' },
  { to: '/cabinet/loader/wallet', label: 'Кошелёк' },
];
</script>

<template>
  <CabinetFrame role="loader" :items="items">
    <RouterView />
  </CabinetFrame>
</template>
