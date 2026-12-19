import { useQuery } from "@tanstack/react-query";
import { api } from "@/shared/api/httpClient";

export const expiringSoonKeys = {
  days: ["portal", "config", "expiring_soon_days"] as const,
};

/** Days before expiry that count as "expiring soon". 0 means the rule is off. */
export async function fetchExpiringSoonDays(): Promise<number> {
  try {
    const data = await api.get<{ expiring_soon_days?: number }>("/portal/config");
    const days = Number(data?.expiring_soon_days);
    return Number.isFinite(days) ? Math.max(0, Math.floor(days)) : 14;
  } catch {
    return 14;
  }
}

export function useExpiringSoonDays(): number {
  const query = useQuery({
    queryKey: expiringSoonKeys.days,
    queryFn: fetchExpiringSoonDays,
    staleTime: 15_000,
  });
  return query.data ?? 14;
}
