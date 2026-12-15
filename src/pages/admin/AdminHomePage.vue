<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { getArticles, getPriceLists, getReviews } from '../../services/api';

const prices = ref<number | null>(null);
const news = ref<number | null>(null);
const rating = ref<string>('—');
const errorMessage = ref('');

onMounted(async () => {
  try {
    const [priceRows, articles, reviews] = await Promise.all([
      getPriceLists(),
      getArticles(),
      getReviews(),
    ]);
    prices.value = priceRows.length;
    news.value = articles.length;
    if (reviews.length) {
      const average = reviews.reduce((sum, review) => sum + review.rating, 0) / reviews.length;
      rating.value = average.toFixed(1);
    }
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Сводка не загрузилась.';
  }
});
</script>

<template>
  <section>
    <div class="workspace-heading">
      <div>
        <h2>Сводка</h2>
        <p>Прайс, новости и отзывы читаются с сервера. Заказы всех ролей, комиссия и пользователи откроются в административном доступе.</p>
      </div>
      <RouterLink class="button button-yellow" to="/cabinet/admin/materials">Материалы</RouterLink>
    </div>

    <div class="cabinet-metrics">
      <article class="workspace-card">
        <span>Позиции прайса</span>
        <strong>{{ prices === null ? '—' : prices }}</strong>
      </article>
      <article class="workspace-card">
        <span>Новости</span>
        <strong>{{ news === null ? '—' : news }}</strong>
      </article>
      <article class="workspace-card">
        <span>Средняя оценка</span>
        <strong>{{ rating }}</strong>
      </article>
    </div>
    <p v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>

    <section class="workspace-card cabinet-block">
      <h2>Что считает кабинет</h2>
      <ul class="cabinet-rules">
        <li>Заказы по статусам: поиск, ожидание исполнителя, ожидание заказчика, отмена, выполнен, оплачен.</li>
        <li>Комиссия водителя и грузчика по дневным порогам.</li>
        <li>Скидка заказчика на каждый пятый заказ месяца.</li>
      </ul>
    </section>
  </section>
</template>
