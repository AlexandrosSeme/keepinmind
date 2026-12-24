/** Days from today until a DD/MM/YYYY expiry date. Negative when it has passed. */
export function daysUntilExpiry(expiry: string): number | null {
  const match = expiry.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  if (!match) return null;
  const end = new Date(Number(match[3]), Number(match[2]) - 1, Number(match[1]));
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  return Math.round((end.getTime() - today.getTime()) / 86_400_000);
}
