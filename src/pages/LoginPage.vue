<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { isAccountRole, roleHome } from '../account/roles';
import { ApiError } from '../services/api';
import { authStore } from '../stores/auth';
import { formatPhoneInput, toE164 } from '../utils/phone';

const route = useRoute();
const router = useRouter();
const phone = ref('+7 ');
const password = ref('');
const remember = ref(true);
const isSubmitting = ref(false);
const errorMessage = ref(typeof route.query.error === 'string' ? route.query.error : '');
const phoneInput = computed({
  get: () => phone.value,
  set: (value: string) => { phone.value = formatPhoneInput(value); },
});

async function submit(): Promise<void> {
  errorMessage.value = '';
  isSubmitting.value = true;
  try {
    await authStore.login({
      phone: toE164(phone.value),
      password: password.value,
      remember: remember.value,
    });

    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '';
    const role = authStore.state.user?.active_role;
    const fallback = isAccountRole(role) ? roleHome(role) : '/profile';
    const destination = redirect.startsWith('/') ? redirect : fallback;
    await router.replace(destination);
  } catch (error) {
    errorMessage.value = error instanceof ApiError
      ? error.message
      : 'Не удалось связаться с сервером. Проверьте подключение и повторите попытку.';
  } finally {
    isSubmitting.value = false;
  }
}
</script>

<template>
  <section class="auth-stage">
    <div class="auth-card">
      <img class="auth-logo" src="/svgs/favicon.svg" alt="" />
      <p class="eyebrow eyebrow-dark">Личный кабинет</p>
      <h1>Вход в Ястреб</h1>
      <p class="auth-lead">Введите номер телефона и пароль от аккаунта.</p>

      <form class="auth-form" @submit.prevent="submit">
        <label class="form-field auth-field">
          <span>Телефон</span>
          <input
            v-model="phoneInput"
            type="tel"
            inputmode="numeric"
            autocomplete="tel"
            placeholder="+7 999 999 99 99"
            required
            pattern="\+7\s\d{3}\s\d{3}\s\d{2}\s\d{2}"
          />
        </label>
        <label class="form-field auth-field">
          <span>Пароль</span>
          <input v-model="password" type="password" autocomplete="current-password" minlength="6" required />
        </label>

        <p v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>

        <label class="remember-row">
          <input v-model="remember" type="checkbox" />
          <span>Запомнить меня</span>
        </label>

        <button class="button button-yellow auth-submit" type="submit" :disabled="isSubmitting">
          {{ isSubmitting ? 'Входим…' : 'Войти' }}
          <span aria-hidden="true">→</span>
        </button>
      </form>

      <p class="auth-switch">
        Нет аккаунта?
        <RouterLink to="/register">Зарегистрироваться</RouterLink>
      </p>
      <p class="auth-footnote">Восстановление пароля пока недоступно: у API нет соответствующего маршрута.</p>
    </div>
  </section>
</template>
