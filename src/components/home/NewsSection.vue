<script setup lang="ts">
import type { Article } from '../../types/api';
import { mediaUrl } from '../../services/api';

defineProps<{
  articles: Article[];
  loading: boolean;
  error: string;
}>();

const emit = defineEmits<{ retry: [] }>();

function publishedDate(value: string): string {
  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? ''
    : new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' }).format(date);
}
</script>

<template>
  <section id="news" class="news-section section-wrap">
    <div class="section-title-row">
      <div>
        <p class="eyebrow eyebrow-dark">Полезное и важное</p>
        <h2>Новости Ястреба</h2>
      </div>
      <RouterLink class="text-link" to="/register">Стать частью сервиса <span>→</span></RouterLink>
    </div>

    <p v-if="loading" class="inline-state" role="status">Загружаем новости…</p>
    <div v-else-if="error" class="inline-state state-error" role="alert">
      <span>{{ error }}</span>
      <button class="text-link" type="button" @click="emit('retry')">Повторить <span>↻</span></button>
    </div>
    <div v-else-if="!articles.length" class="inline-state">Новые публикации появятся здесь.</div>
    <div v-else class="news-grid">
      <article v-for="article in articles.slice(0, 3)" :key="article.id" class="news-card">
        <img
          v-if="mediaUrl(article.image_url)"
          class="news-image"
          :src="mediaUrl(article.image_url) || undefined"
          :alt="article.title"
          loading="lazy"
        />
        <div v-else class="news-image news-image-placeholder">
          <img src="/svgs/cargo.svg" alt="" />
        </div>
        <div class="news-content">
          <span class="news-date">{{ publishedDate(article.published_at) }}</span>
          <h3>{{ article.title }}</h3>
          <p>{{ article.short_text }}</p>
        </div>
      </article>
    </div>
  </section>
</template>
