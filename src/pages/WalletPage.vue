<template>
  <section class="workspace-page section-wrap">
    <div class="workspace-heading">
      <div>
        <p class="eyebrow eyebrow-dark">Личный кабинет</p>
        <h1>Кошелёк</h1>
        <p>Баланс, пополнения и выплаты по заказам.</p>
      </div>
      <RouterLink class="button button-outline" to="/orders">Мои заказы</RouterLink>
    </div>

    <div class="wallet-unavailable workspace-card">
      <span class="wallet-symbol">₽</span>
      <h2>Кошелёк пока не подключён к API</h2>
      <p>В текущем бэкенде нет маршрутов для баланса, пополнения и вывода средств. Когда они появятся, подключим операции здесь.</p>
      <div class="wallet-actions">
        <button class="button button-yellow" type="button" disabled>Пополнить</button>
        <button class="button button-outline" type="button" disabled>Вывести</button>
      </div>
      <RouterLink class="text-link" to="/orders">Вернуться к заказам <span>→</span></RouterLink>
    </div>
  </section>
</template>
