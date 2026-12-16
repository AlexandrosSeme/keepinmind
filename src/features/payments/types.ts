export interface Payment {
  id: number;
  /** Set when the payment was recorded for a known member. */
  memberId?: number;
  memberName: string;
  /** Package the payment renews (snapshot at payment time). */
  package?: string;
  amount: number;
  date: string;
  status: "completed" | "pending" | "failed";
  method: string;
  /** Charge adds to the member total. A refund subtracts. */
  type?: "charge" | "refund";
  /** Open invoice this charge settles, when the desk applies it to a balance. */
  invoiceId?: number;
}

export type PaymentInput = Omit<Payment, "id">;
