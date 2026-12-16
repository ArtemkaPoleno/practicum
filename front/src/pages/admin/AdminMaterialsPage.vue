<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { formatMoney } from '../../account/roles';
import { getArticles, getPriceLists, getReviews } from '../../services/api';
import type { Article, PriceList, Review } from '../../types/api';

const prices = ref<PriceList[]>([]);
const articles = ref<Article[]>([]);
const reviews = ref<Review[]>([]);
const errorMessage = ref('');

onMounted(async () => {
  try {
    [prices.value, articles.value, reviews.value] = await Promise.all([
      getPriceLists(),
      getArticles(),
      getReviews(),
    ]);
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Материалы не загрузились.';
  }
});

function amount(value: string | number | null): string {
  const number = typeof value === 'number' ? value : Number(value);
  return Number.isFinite(number) ? formatMoney(number) : '—';
}
</script>

<template>
  <section>
    <div class="workspace-heading">
      <div>
        <h2>Материалы сайта</h2>
        <p>Прайс, новости и отзывы приходят с сервера и ими же обновляются. На главной остаётся то, что сервер отдаёт как опубликованное.</p>
      </div>
    </div>
    <p v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>

    <section class="workspace-card cabinet-block">
      <h2>Прайс</h2>
      <p v-if="!prices.length" class="empty-state">Позиций нет.</p>
      <ul v-else class="cabinet-rules">
        <li v-for="price in prices" :key="price.id">{{ price.name }} — {{ amount(price.minimal_price ?? price.landing_price ?? price.price_per_km) }}</li>
      </ul>
    </section>

    <section class="workspace-card cabinet-block">
      <h2>Новости</h2>
      <p v-if="!articles.length" class="empty-state">Новостей нет.</p>
      <ul v-else class="cabinet-rules">
        <li v-for="article in articles" :key="article.id">{{ article.title }}</li>
      </ul>
    </section>

    <section class="workspace-card cabinet-block">
      <h2>Отзывы</h2>
      <p v-if="!reviews.length" class="empty-state">Отзывов нет.</p>
      <ul v-else class="cabinet-rules">
        <li v-for="review in reviews" :key="review.id">{{ review.rating }} / 5 — {{ review.comment || 'Без текста' }}</li>
      </ul>
    </section>
  </section>
</template>
