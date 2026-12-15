export function formatPhoneInput(value: string): string {
  let digits = value.replace(/\D/g, '');
  if (digits.startsWith('7') || digits.startsWith('8')) digits = digits.slice(1);
  digits = digits.slice(0, 10);

  const groups = [
    digits.slice(0, 3),
    digits.slice(3, 6),
    digits.slice(6, 8),
    digits.slice(8, 10),
  ].filter(Boolean);

  return `+7${groups.length ? ` ${groups.join(' ')}` : ' '}`;
}

export function toE164(value: string): string {
  const digits = value.replace(/\D/g, '');
  const localDigits = digits.startsWith('7') || digits.startsWith('8') ? digits.slice(1) : digits;
  return `+7${localDigits.slice(0, 10)}`;
}

export function formatLicenseNumber(value: string): string {
  const digits = value.replace(/\D/g, '').slice(0, 10);
  return [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4, 10)]
    .filter(Boolean)
    .join(' ');
}
