export type AccountRole = 'customer' | 'driver' | 'loader' | 'admin';

export const roleLabels: Record<AccountRole, string> = {
  customer: 'Заказчик',
  driver: 'Водитель',
  loader: 'Грузчик',
  admin: 'Администратор',
};

export function isAccountRole(value: string | null | undefined): value is AccountRole {
  return value === 'customer' || value === 'driver' || value === 'loader' || value === 'admin';
}

export function roleHome(role: AccountRole): string {
  return `/cabinet/${role}`;
}

export function formatMoney(value: number): string {
  return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 }).format(value);
}
