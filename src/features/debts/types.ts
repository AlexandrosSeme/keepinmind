export interface Debt {
  id: number;
  memberId?: number;
  name: string;
  amount: number;
  /** DD/MM/YYYY, the day this balance is due. */
  dueDate?: string;
  daysOverdue: number;
  status: "overdue" | "warning" | "critical";
  lastContact?: string;
  phone?: string;
  email?: string;
}

export type DebtInput = Omit<Debt, "id">;
