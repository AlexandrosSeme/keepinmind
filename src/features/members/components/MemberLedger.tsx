import React, { useEffect, useMemo, useState } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { Check, Plus, Trash2 } from "lucide-react";
import { debtKeys, type Debt } from "@/features/debts";
import { paymentKeys, type Payment } from "@/features/payments";
import { ApiError, api, laravelRequest } from "@/shared/api/httpClient";
import { toDateInput } from "../api";
import type { Member } from "../types";

function sameMember(
  memberId: number | undefined,
  name: string,
  member: Member,
): boolean {
  if (memberId != null) return memberId === member.id;
  return name.trim().toLowerCase() === member.name.trim().toLowerCase();
}

export function memberCharges(payments: Payment[], member: Member): Payment[] {
  return payments.filter(
    (payment) =>
      payment.type !== "refund" &&
      sameMember(payment.memberId, payment.memberName, member),
  );
}

export function memberDebts(debts: Debt[], member: Member): Debt[] {
  return debts.filter((debt) => sameMember(debt.memberId, debt.name, member));
}

/** The balance that comes due first. */
export function nextOpenDebt(debts: Debt[]): Debt | undefined {
  const dated = debts.filter((debt) => debt.dueDate);
  const pool = dated.length > 0 ? dated : debts;
  return [...pool].sort((a, b) =>
    toDateInput(a.dueDate).localeCompare(toDateInput(b.dueDate)),
  )[0];
}

function todayIso(): string {
  const now = new Date();
  const pad = (n: number) => String(n).padStart(2, "0");
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

function moneyText(amount: number): string {
  const rounded = Math.round((amount + Number.EPSILON) * 100) / 100;
  return Number.isInteger(Math.abs(rounded)) ? String(Math.abs(rounded)) : Math.abs(rounded).toFixed(2);
}

interface Draft {
  date: string;
  amount: string;
}

interface MemberLedgerProps {
  member: Member;
  payments: Payment[];
  debts: Debt[];
}

const MemberLedger: React.FC<MemberLedgerProps> = ({ member, payments, debts }) => {
  const { t } = useTranslation(["members", "payments", "common"]);
  const queryClient = useQueryClient();
  const charges = useMemo(
    () =>
      memberCharges(payments, member).sort((a, b) =>
        toDateInput(b.date).localeCompare(toDateInput(a.date)),
      ),
    [payments, member],
  );
  const refunds = useMemo(
    () =>
      payments.filter(
        (payment) =>
          payment.type === "refund" &&
          sameMember(payment.memberId, payment.memberName, member),
      ),
    [payments, member],
  );
  const openDebts = useMemo(() => memberDebts(debts, member), [debts, member]);
  const next = nextOpenDebt(openDebts);
  const restDebts = openDebts.filter((debt) => debt.id !== next?.id);

  const [paymentDrafts, setPaymentDrafts] = useState<Record<number, Draft>>({});
  const [debtDrafts, setDebtDrafts] = useState<Record<number, Draft>>({});
  const [newPayment, setNewPayment] = useState<Draft>({ date: todayIso(), amount: "" });
  const [newDebt, setNewDebt] = useState<Draft>({ date: todayIso(), amount: "" });
  const [saving, setSaving] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    setPaymentDrafts(
      Object.fromEntries(
        charges.map((row) => [row.id, { date: toDateInput(row.date), amount: moneyText(row.amount) }]),
      ),
    );
  }, [charges]);

  useEffect(() => {
    setDebtDrafts(
      Object.fromEntries(
        openDebts.map((row) => [
          row.id,
          { date: toDateInput(row.dueDate), amount: moneyText(row.amount) },
        ]),
      ),
    );
  }, [openDebts]);

  const refresh = async () => {
    await Promise.all([
      queryClient.invalidateQueries({ queryKey: paymentKeys.all }),
      queryClient.invalidateQueries({ queryKey: debtKeys.all }),
    ]);
  };

  const fail = (reason: unknown) => {
    setError(reason instanceof ApiError ? reason.message : t("details.ledgerFailed"));
  };

  const savePayment = async (payment: Payment) => {
    const draft = paymentDrafts[payment.id];
    if (!draft?.date) return;
    setSaving(`payment-${payment.id}`);
    setError(null);
    try {
      await api.patch<Payment>(`/payments/${payment.id}`, {
        memberId: member.id,
        memberName: member.name,
        amount: Number(draft.amount) || 0,
        date: draft.date,
        status: payment.status,
        method: payment.method,
      });
      await refresh();
    } catch (reason) {
      fail(reason);
    } finally {
      setSaving(null);
    }
  };

  const addPayment = async () => {
    const amount = Number(newPayment.amount) || 0;
    if (!newPayment.date || amount <= 0) return;
    setSaving("payment-new");
    setError(null);
    try {
      await api.post<Payment>("/payments", {
        memberId: member.id,
        memberName: member.name,
        amount,
        date: newPayment.date,
        status: "completed",
        method: "Μετρητα",
        invoiceId: next && amount <= next.amount + 0.001 ? next.id : undefined,
      });
      setNewPayment({ date: todayIso(), amount: "" });
      await refresh();
    } catch (reason) {
      fail(reason);
    } finally {
      setSaving(null);
    }
  };

  const saveDebt = async (debt: Debt) => {
    const draft = debtDrafts[debt.id];
    if (!draft?.date) return;
    setSaving(`debt-${debt.id}`);
    setError(null);
    try {
      await laravelRequest("PUT", `/invoices/${debt.id}`, {
        due_date: draft.date,
        balance: Number(draft.amount) || 0,
      });
      await refresh();
    } catch (reason) {
      fail(reason);
    } finally {
      setSaving(null);
    }
  };

  const addDebt = async () => {
    const amount = Number(newDebt.amount) || 0;
    if (!newDebt.date || amount <= 0) return;
    setSaving("debt-new");
    setError(null);
    try {
      await laravelRequest("POST", "/invoices", {
        member_id: member.id,
        due_date: newDebt.date,
        amount,
      });
      setNewDebt({ date: todayIso(), amount: "" });
      await refresh();
    } catch (reason) {
      fail(reason);
    } finally {
      setSaving(null);
    }
  };

  const removePayment = async (payment: Payment) => {
    if (!window.confirm(t("details.confirmDeletePayment"))) return;
    setSaving(`payment-delete-${payment.id}`);
    setError(null);
    try {
      await api.delete(`/payments/${payment.id}`);
      await refresh();
    } catch (reason) {
      fail(reason);
    } finally {
      setSaving(null);
    }
  };

  const removeDebt = async (debt: Debt) => {
    if (!window.confirm(t("details.confirmDeleteDebt"))) return;
    setSaving(`debt-delete-${debt.id}`);
    setError(null);
    try {
      await laravelRequest("DELETE", `/invoices/${debt.id}`);
      await refresh();
    } catch (reason) {
      fail(reason);
    } finally {
      setSaving(null);
    }
  };

  const paymentDirty = (payment: Payment) => {
    const draft = paymentDrafts[payment.id];
    if (!draft) return false;
    return draft.date !== toDateInput(payment.date) || Number(draft.amount) !== payment.amount;
  };

  const debtDirty = (debt: Debt) => {
    const draft = debtDrafts[debt.id];
    if (!draft) return false;
    return draft.date !== toDateInput(debt.dueDate) || Number(draft.amount) !== debt.amount;
  };

  return (
    <div className="km-member__ledger">
      <section className="card border-0 shadow-sm km-member__ledger-col">
        <div className="km-member__ledger-head">
          <span>{t("fields.payments")}</span>
          <strong>{t("details.paymentCount", { count: charges.length })}</strong>
        </div>
        <div className="km-member__ledger-list">
          {charges.length === 0 && refunds.length === 0 && (
            <p className="km-member__ledger-empty">{t("details.noPayments")}</p>
          )}
          {charges.map((payment) => {
            const draft = paymentDrafts[payment.id] ?? {
              date: toDateInput(payment.date),
              amount: moneyText(payment.amount),
            };
            return (
              <div key={payment.id} className="km-member__ledger-row">
                <input
                  type="date"
                  lang="el-GR"
                  className="form-control"
                  aria-label={t("payments:fields.date")}
                  value={draft.date}
                  onChange={(event) =>
                    setPaymentDrafts((current) => ({
                      ...current,
                      [payment.id]: { ...draft, date: event.target.value },
                    }))
                  }
                />
                <input
                  type="number"
                  min="0"
                  step="0.01"
                  className="form-control"
                  aria-label={t("payments:fields.amount")}
                  value={draft.amount}
                  onChange={(event) =>
                    setPaymentDrafts((current) => ({
                      ...current,
                      [payment.id]: { ...draft, amount: event.target.value },
                    }))
                  }
                />
                <span className="km-member__ledger-actions">
                  {paymentDirty(payment) && (
                    <button
                      type="button"
                      className="btn btn-sm btn-outline-secondary"
                      disabled={saving != null}
                      aria-label={t("access.save")}
                      onClick={() => void savePayment(payment)}
                    >
                      <Check size={15} />
                    </button>
                  )}
                  <button
                    type="button"
                    className="btn btn-sm km-member__ledger-delete"
                    disabled={saving != null}
                    aria-label={t("common:actions.delete")}
                    onClick={() => void removePayment(payment)}
                  >
                    <Trash2 size={15} />
                  </button>
                </span>
              </div>
            );
          })}
          {refunds.map((refund) => (
            <div key={refund.id} className="km-member__ledger-row is-refund">
              <span>{refund.date}</span>
              <span>−€{moneyText(refund.amount)}</span>
              <span className="km-member__ledger-actions">
                <span className="km-member__ledger-tag">{t("details.refund")}</span>
                <button
                  type="button"
                  className="btn btn-sm km-member__ledger-delete"
                  disabled={saving != null}
                  aria-label={t("common:actions.delete")}
                  onClick={() => void removePayment(refund)}
                >
                  <Trash2 size={15} />
                </button>
              </span>
            </div>
          ))}
          <div className="km-member__ledger-row">
            <input
              type="date"
              lang="el-GR"
              className="form-control"
              aria-label={t("payments:fields.date")}
              value={newPayment.date}
              onChange={(event) => setNewPayment((current) => ({ ...current, date: event.target.value }))}
            />
            <input
              type="number"
              min="0"
              step="0.01"
              className="form-control"
              placeholder="€"
              aria-label={t("payments:fields.amount")}
              value={newPayment.amount}
              onChange={(event) => setNewPayment((current) => ({ ...current, amount: event.target.value }))}
            />
            <span className="km-member__ledger-actions">
              <button
                type="button"
                className="btn btn-sm btn-primary km-member__ledger-add"
                disabled={saving != null || !newPayment.amount}
                aria-label={t("payments:page.newPayment")}
                onClick={() => void addPayment()}
              >
                <Plus size={16} strokeWidth={2.75} />
              </button>
            </span>
          </div>
        </div>
      </section>

      <section className="card border-0 shadow-sm km-member__ledger-col">
        <div className="km-member__ledger-head">
          <span>{t("fields.debts")}</span>
          <strong>{t("details.nextPayment")}</strong>
        </div>
        <div className="km-member__ledger-list">
          {next ? (
            <DebtEditor
              draft={
                debtDrafts[next.id] ?? {
                  date: toDateInput(next.dueDate),
                  amount: moneyText(next.amount),
                }
              }
              dirty={debtDirty(next)}
              disabled={saving != null}
              onChange={(draft) =>
                setDebtDrafts((current) => ({ ...current, [next.id]: draft }))
              }
              onSave={() => void saveDebt(next)}
              onDelete={() => void removeDebt(next)}
            />
          ) : (
            <div className="km-member__ledger-row">
              <input
                type="date"
                lang="el-GR"
                className="form-control"
                aria-label={t("payments:fields.date")}
                value={newDebt.date}
                onChange={(event) => setNewDebt((current) => ({ ...current, date: event.target.value }))}
              />
              <input
                type="number"
                min="0"
                step="0.01"
                className="form-control"
                placeholder="€"
                aria-label={t("payments:fields.amount")}
                value={newDebt.amount}
                onChange={(event) => setNewDebt((current) => ({ ...current, amount: event.target.value }))}
              />
              <span className="km-member__ledger-actions">
                <button
                  type="button"
                  className="btn btn-sm btn-primary km-member__ledger-add"
                  disabled={saving != null || !newDebt.amount}
                  aria-label={t("details.nextPayment")}
                  onClick={() => void addDebt()}
                >
                  <Plus size={16} strokeWidth={2.75} />
                </button>
              </span>
            </div>
          )}
          {restDebts.map((debt) => (
            <DebtEditor
              key={debt.id}
              draft={
                debtDrafts[debt.id] ?? {
                  date: toDateInput(debt.dueDate),
                  amount: moneyText(debt.amount),
                }
              }
              dirty={debtDirty(debt)}
              disabled={saving != null}
              onChange={(draft) =>
                setDebtDrafts((current) => ({ ...current, [debt.id]: draft }))
              }
              onSave={() => void saveDebt(debt)}
              onDelete={() => void removeDebt(debt)}
            />
          ))}
        </div>
      </section>
      {error && <div className="alert alert-danger py-2 mb-0 km-member__ledger-error">{error}</div>}
    </div>
  );
};

function DebtEditor({
  draft,
  dirty,
  disabled,
  onChange,
  onSave,
  onDelete,
}: {
  draft: Draft;
  dirty: boolean;
  disabled: boolean;
  onChange: (draft: Draft) => void;
  onSave: () => void;
  onDelete: () => void;
}) {
  const { t } = useTranslation(["members", "payments", "common"]);
  return (
    <div className="km-member__ledger-row">
      <input
        type="date"
        lang="el-GR"
        className="form-control"
        aria-label={t("payments:fields.date")}
        value={draft.date}
        onChange={(event) => onChange({ ...draft, date: event.target.value })}
      />
      <input
        type="number"
        min="0"
        step="0.01"
        className="form-control"
        aria-label={t("payments:fields.amount")}
        value={draft.amount}
        onChange={(event) => onChange({ ...draft, amount: event.target.value })}
      />
      <span className="km-member__ledger-actions">
        {dirty && (
          <button
            type="button"
            className="btn btn-sm btn-outline-secondary"
            disabled={disabled}
            aria-label={t("access.save")}
            onClick={onSave}
          >
            <Check size={15} />
          </button>
        )}
        <button
          type="button"
          className="btn btn-sm km-member__ledger-delete"
          disabled={disabled}
          aria-label={t("common:actions.delete")}
          onClick={onDelete}
        >
          <Trash2 size={15} />
        </button>
      </span>
    </div>
  );
}

export default MemberLedger;
