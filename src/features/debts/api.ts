import { createCollection } from "@/shared/api/collection";
import { logger } from "@/shared/lib/logger";
import type { Debt, DebtInput } from "./types";

const debts = createCollection<Debt, DebtInput>("debts");

export const fetchDebts = (params: { memberId?: number } = {}): Promise<Debt[]> =>
  debts.list({
    _sort: "id",
    _order: "asc",
    ...(params.memberId != null ? { memberId: params.memberId } : {}),
  });

/** Debts of one member. */
export async function fetchMemberDebts(memberId: number): Promise<Debt[]> {
  try {
    return await fetchDebts({ memberId });
  } catch (error) {
    logger.error("[API] Error fetching member debts:", error);
    return [];
  }
}

export const createDebt = (debt: DebtInput): Promise<Debt | null> =>
  debts.create(debt);

export const updateDebt = (
  id: number,
  updates: Partial<DebtInput>,
): Promise<Debt | null> => debts.update(id, updates);

export const deleteDebt = (id: number): Promise<boolean> => debts.remove(id);
