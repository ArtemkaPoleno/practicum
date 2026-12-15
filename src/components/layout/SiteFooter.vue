<template>
  <footer id="contacts" class="site-footer">
    <div class="header-container footer-main">
      <div class="footer-brand">
        <RouterLink class="brand brand-footer" to="/">
          <img src="/svgs/favicon.svg" alt="" />
          <span>ЯСТРЕБ</span>
        </RouterLink>
        <p>Грузоперевозки и услуги спецтехники</p>
      </div>

      <nav class="footer-nav" aria-label="Разделы сайта">
        <a href="/#vehicles">Найти спецтехнику</a>
        <a href="/#news">Новости</a>
        <a href="/#reviews">Отзывы</a>
        <a href="/#prices">Цены</a>
      </nav>

      <div class="footer-contact">
        <span class="footer-label">Контакты</span>
        <a class="footer-phone" href="tel:776453">77-64-53</a>
        <a href="https://vk.com/gruzyastreb" target="_blank" rel="noreferrer">vk.com/gruzyastreb</a>
        <a href="https://t.me/gruzyastreb" target="_blank" rel="noreferrer">t.me/gruzyastreb</a>
      </div>

      <div class="footer-account">
        <span class="footer-label">Личный кабинет</span>
        <RouterLink to="/orders">Мои заказы</RouterLink>
        <RouterLink to="/profile">Профиль</RouterLink>
        <RouterLink to="/wallet">Кошелёк</RouterLink>
      </div>
    </div>
    <div class="header-container footer-bottom">
      <span>© Ястреб, 2026</span>
      <span>Сервис грузоперевозок и спецтехники</span>
    </div>
  </footer>
</template>
