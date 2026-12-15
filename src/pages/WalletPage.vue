<script setup lang="ts">
import { onBeforeMount } from 'vue';
import { useRouter } from 'vue-router';
import { roleHome } from '../account/roles';
import { sessionRole } from '../account/session';

const router = useRouter();

onBeforeMount(() => {
  const role = sessionRole();
  if (role === 'customer' || role === 'driver' || role === 'loader') {
    void router.replace(`${roleHome(role)}/wallet`);
    return;
  }
  void router.replace(role === 'admin' ? roleHome('admin') : { name: 'login', query: { redirect: '/wallet' } });
});
</script>

<template>
  <p class="section-wrap cabinet-copy">Открываем кошелёк вашей роли…</p>
</template>
