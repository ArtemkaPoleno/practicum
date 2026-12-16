<script setup lang="ts">
const benefits = [
  { icon: '/svgs/time.svg', title: 'Быстро находим', text: 'Подбираем исполнителя под ваш маршрут и задачу.' },
  { icon: '/svgs/man.svg', title: 'Проверенные водители', text: 'Исполнители и транспорт проходят проверку.' },
  { icon: '/svgs/price.svg', title: 'Честная стоимость', text: 'Цена и условия известны до подтверждения заказа.' },
  { icon: '/svgs/map.svg', title: 'Контроль маршрута', text: 'Статусы заказа помогают следить за перевозкой.' },
  { icon: '/svgs/cargo.svg', title: 'Любой тип груза', text: 'Техника для переезда, доставки и спецработ.' },
  { icon: '/svgs/card.svg', title: 'Заказ в одном месте', text: 'Следите за текущими заявками и их статусами в личном кабинете.' },
];
</script>

<template>
  <section class="benefits-section">
    <div class="section-wrap">
      <div class="centered-heading">
        <p class="eyebrow eyebrow-dark">Сервис Ястреб</p>
        <h2>Преимущества</h2>
      </div>
      <div class="benefit-grid">
        <article v-for="benefit in benefits" :key="benefit.title" class="benefit-card">
          <div class="benefit-icon"><img :src="benefit.icon" alt="" /></div>
          <h3>{{ benefit.title }}</h3>
          <p>{{ benefit.text }}</p>
        </article>
      </div>
    </div>
  </section>
</template>
