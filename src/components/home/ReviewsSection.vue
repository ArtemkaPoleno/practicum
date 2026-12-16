<script setup lang="ts">
import { computed, ref } from 'vue';
import type { Review } from '../../types/api';
import { mediaUrl } from '../../services/api';

const props = defineProps<{
  reviews: Review[];
  loading: boolean;
  error: string;
}>();

const emit = defineEmits<{ retry: [] }>();
const track = ref<HTMLElement | null>(null);

const canScroll = computed(() => props.reviews.length > 1);

function scroll(direction: number): void {
  track.value?.scrollBy({ left: direction * track.value.clientWidth * 0.8, behavior: 'smooth' });
}

function authorName(review: Review): string {
  const author = review.author;
  return [author?.name, author?.surname].filter(Boolean).join(' ') || 'Клиент Ястреба';
}

function avatarFor(review: Review): string | null {
  const avatar = mediaUrl(review.author?.avatar);
  if (avatar) return avatar;
  const name = review.author?.name?.toLowerCase() || '';
  if (name.includes('алекс')) return '/images/alexander.png';
  if (name.includes('анн')) return '/images/anna.png';
  if (name.includes('арсен')) return '/images/arseniy.png';
  return null;
}

function initials(review: Review): string {
  const author = review.author;
  return [author?.name, author?.surname]
    .filter(Boolean)
    .map((part) => part?.[0])
    .join('')
    .toUpperCase() || 'Я';
}
</script>

<template>
  <section id="reviews" class="reviews-section">
    <div class="section-wrap">
      <div class="section-title-row">
        <div>
          <p class="eyebrow">Нам доверяют</p>
          <h2>Отзывы клиентов</h2>
        </div>
        <div class="carousel-controls">
          <button type="button" aria-label="Предыдущие отзывы" :disabled="!canScroll" @click="scroll(-1)">←</button>
          <button type="button" aria-label="Следующие отзывы" :disabled="!canScroll" @click="scroll(1)">→</button>
        </div>
      </div>

      <p v-if="loading" class="inline-state inline-state-dark" role="status">Загружаем отзывы…</p>
      <div v-else-if="error" class="inline-state inline-state-dark state-error" role="alert">
        <span>{{ error }}</span>
        <button class="text-link text-link-light" type="button" @click="emit('retry')">Повторить <span>↻</span></button>
      </div>
      <p v-else-if="!reviews.length" class="inline-state inline-state-dark">Здесь появятся отзывы клиентов о выполненных заказах.</p>
      <div v-else ref="track" class="review-track" aria-label="Отзывы клиентов">
        <article v-for="review in reviews" :key="review.id" class="review-card">
          <div class="review-person">
            <img v-if="avatarFor(review)" :src="avatarFor(review) || undefined" :alt="authorName(review)" loading="lazy" />
            <span v-else class="review-initials" aria-hidden="true">{{ initials(review) }}</span>
          </div>
          <div class="review-copy">
            <div class="review-rating" :aria-label="`Оценка ${review.rating} из 5`">
              <span v-for="star in 5" :key="star" :class="{ 'star-muted': star > review.rating }">★</span>
            </div>
            <h3>{{ authorName(review) }}</h3>
            <p>{{ review.comment || 'Клиент оставил оценку выполненному заказу.' }}</p>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>
