<template>
  <section>
    <div class="workspace-heading">
      <div>
        <h2>Кошелёк</h2>
        <p>На сервере нет методов баланса, пополнения и вывода. Комиссия дня считается отдельно и в этот API ещё не входит.</p>
      </div>
    </div>
    <section class="workspace-card cabinet-block">
      <h2>Что уже есть у водителя</h2>
      <ul class="cabinet-rules">
        <li>Выход на линию и координаты.</li>
        <li>Своя техника.</li>
        <li>Заказы, когда смена открыта.</li>
      </ul>
      <RouterLink class="text-link" to="/cabinet/driver/orders">Открыть заказы</RouterLink>
    </section>
  </section>
</template>
