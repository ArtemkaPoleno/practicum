<template>
  <section>
    <div class="workspace-heading">
      <div>
        <h2>Смена</h2>
        <p>Заказы на переезд, погрузку и выгрузку приходят отдельно от заказов водителя. Комиссия тоже считается по своим порогам.</p>
      </div>
      <RouterLink class="button button-yellow" to="/cabinet/loader/services">Услуги</RouterLink>
    </div>

    <div class="cabinet-metrics">
      <article class="workspace-card">
        <span>Базовая комиссия</span>
        <strong>15%</strong>
      </article>
      <article class="workspace-card">
        <span>Порог 13%</span>
        <strong>10 зак.</strong>
        <small>или больше 7 000 ₽ за день</small>
      </article>
      <article class="workspace-card">
        <span>Порог 9%</span>
        <strong>20 зак.</strong>
        <small>или больше 13 000 ₽ за день</small>
      </article>
    </div>

    <section class="workspace-card cabinet-block">
      <h2>Что входит в смену</h2>
      <ul class="cabinet-rules">
        <li>Офисный и домашний переезд.</li>
        <li>Загрузка в автомобиль и выгрузка из автомобиля.</li>
        <li>10 заказов или больше 7 000 ₽ — комиссия 13%.</li>
        <li>15 заказов или больше 10 000 ₽ — комиссия 11%.</li>
      </ul>
      <RouterLink class="text-link" to="/cabinet/loader/orders">Открыть заказы</RouterLink>
    </section>
  </section>
</template>
