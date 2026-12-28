import React, { useMemo, useRef } from "react";
import { useTranslation } from "react-i18next";
import { flexRender } from "@tanstack/react-table";
import { Pagination, SortableHeader, ariaSort } from "@/shared/ui";
import {
  byNumber,
  bySurname,
  byText,
  useClientTable,
  type ClientColumnDef,
  type ClientFilterFn,
} from "@/shared/table/useClientTable";
import { daysUntil, parseGRDate } from "@/shared/lib/date";
import { nationalPhone, normalizePhone } from "@/shared/lib/phone";
import { personNameMatches, surnameFirst } from "@/shared/lib/personName";
import { useDebts } from "@/features/debts";
import { usePayments, type Payment } from "@/features/payments";
import { hasPendingExtraPhone, hasPendingFirstPhone, isSignupRequest, memberPackageName, type Member } from "../types";
import type { MemberRowActions } from "./memberActions";
import MemberAvatar from "./MemberAvatar";

const PAGE_SIZES = [10, 20, 50];

/** Column width on desktop. Mobile ignores these and keeps the name. */
const WIDTH: Record<string, string> = {
  aa: "km-w-aa",
  name: "km-w-name",
  packageStart: "km-w-date",
  expiry: "km-w-date",
  daysLeft: "km-w-days",
  package: "km-w-pack",
  dateBirth: "km-w-birth",
  phone: "km-w-phone",
  email: "km-w-email",
  payments: "km-w-pay",
  debts: "km-w-money",
};

/** Hidden until this breakpoint. Mobile keeps the name only. */
const HIDE: Record<string, string> = {
  packageStart: "d-none d-xxl-table-cell",
  expiry: "d-none d-md-table-cell",
  daysLeft: "d-none d-lg-table-cell",
  package: "d-none d-lg-table-cell",
  dateBirth: "d-none d-xl-table-cell",
  phone: "d-none d-md-table-cell",
  email: "d-none d-xl-table-cell",
  payments: "d-none d-xl-table-cell",
  debts: "d-none d-xl-table-cell",
};

interface MoneyRow {
  memberId?: number;
  name: string;
  amount: number;
}

interface MemberTotals {
  byId: Map<number, number>;
  byName: Map<string, number>;
}

const emptyTotals = (): MemberTotals => ({ byId: new Map(), byName: new Map() });

/** Sum amounts once per member. Rows without an id fall back to the name. */
function totalsByMember(rows: MoneyRow[]): MemberTotals {
  const totals = emptyTotals();
  for (const row of rows) {
    if (row.memberId != null) {
      totals.byId.set(row.memberId, (totals.byId.get(row.memberId) ?? 0) + row.amount);
      continue;
    }
    const name = row.name.trim().toLowerCase();
    if (!name) continue;
    totals.byName.set(name, (totals.byName.get(name) ?? 0) + row.amount);
  }
  return totals;
}

function memberAmount(totals: MemberTotals, member: Member): number {
  const named = totals.byName.get(member.name.trim().toLowerCase()) ?? 0;
  return (totals.byId.get(member.id) ?? 0) + named;
}

/** Completed charges add. Completed refunds subtract. */
function signedPayment(payment: Payment): number {
  if (payment.status !== "completed") return 0;
  const amount = Number(payment.amount) || 0;
  return payment.type === "refund" ? -amount : amount;
}

function formatEuro(amount: number): string {
  const rounded = Math.round((amount + Number.EPSILON) * 100) / 100;
  const sign = rounded < 0 ? "-" : "";
  const abs = Math.abs(rounded);
  const text = Number.isInteger(abs) ? String(abs) : abs.toFixed(2);
  return `${sign}€${text}`;
}

interface MembersTableProps extends MemberRowActions {
  members: Member[];
  searchTerm: string;
  statusFilter: Member["status"] | "";
  signupOnly?: boolean;
}

const memberSearch: ClientFilterFn<Member> = (row, _columnId, filterValue) => {
  const query = String(filterValue).trim().toLowerCase();
  if (!query) return true;
  const member = row.original;
  const digits = normalizePhone(String(filterValue));
  return (
    personNameMatches(member.name, query) ||
    (digits.length > 0 && nationalPhone(member.phone).includes(digits)) ||
    (member.email ?? "").toLowerCase().includes(query)
  );
};

const dateValue = (value?: string) => parseGRDate(value ?? "")?.getTime() ?? 0;

type CellTone = "ok" | "soon" | "bad";

/** Negative days are expired. The last 3 days before expiry are the warning window. */
function daysTone(days: number | null): CellTone | undefined {
  if (days == null) return undefined;
  if (days < 0) return "bad";
  if (days <= 3) return "soon";
  return "ok";
}

const dataCell = (value: string | undefined, tone?: CellTone) => (
  <span className={`km-cell${tone ? ` is-${tone}` : ""}`} title={value || undefined}>
    {value || "—"}
  </span>
);

const MembersTable: React.FC<MembersTableProps> = ({
  members,
  searchTerm,
  statusFilter,
  signupOnly = false,
  onView,
  onPhotoClick,
}) => {
  const { t } = useTranslation(["members", "common"]);
  const actionsRef = useRef({ onView, onPhotoClick });
  actionsRef.current = { onView, onPhotoClick };
  const { payments, isLoading: paymentsLoading } = usePayments();
  const { debts, isLoading: debtsLoading } = useDebts();

  const paymentTotals = useMemo(
    () =>
      totalsByMember(
        payments.map((payment) => ({
          memberId: payment.memberId,
          name: payment.memberName,
          amount: signedPayment(payment),
        })),
      ),
    [payments],
  );

  const debtTotals = useMemo(
    () =>
      totalsByMember(
        debts.map((debt) => ({
          memberId: debt.memberId,
          name: debt.name,
          amount: Number(debt.amount) || 0,
        })),
      ),
    [debts],
  );

  const rows = useMemo(
    () =>
      members.filter((member) => {
        if (signupOnly && !isSignupRequest(member)) return false;
        if (statusFilter && (isSignupRequest(member) || member.status !== statusFilter)) return false;
        return true;
      }),
    [members, statusFilter, signupOnly],
  );

  const columns = useMemo<ClientColumnDef<Member>[]>(
    () => [
      {
        id: "aa",
        enableSorting: false,
        header: () => t("fields.aa"),
        cell: () => null,
      },
      {
        accessorKey: "name",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.name")} />
        ),
        sortFn: bySurname<Member>((member) => member.name),
        cell: ({ row }) => {
          const member = row.original;
          return (
            <div className="d-flex align-items-center min-w-0">
              <span
                onClick={(event) => {
                  if (member.photo_url) event.stopPropagation();
                }}
              >
                <MemberAvatar
                  member={member}
                  onPhotoClick={(src) => actionsRef.current.onPhotoClick(src)}
                />
              </span>
              <div className="min-w-0">
                <div className="d-flex align-items-center gap-2 min-w-0">
                  <div className="km-member-name" title={surnameFirst(member.name)}>
                    {surnameFirst(member.name)}
                  </div>
                  {isSignupRequest(member) && (
                    <span className="km-signup-chip">{t("status.notEnabled")}</span>
                  )}
                  {hasPendingExtraPhone(member) && (
                    <span className="km-phone-chip is-extra">{t("status.extraPhone")}</span>
                  )}
                  {hasPendingFirstPhone(member) && !isSignupRequest(member) && (
                    <span className="km-phone-chip is-first">{t("status.firstPhone")}</span>
                  )}
                </div>
                <div className="d-md-none km-member-meta">
                  <span
                    className="text-muted text-truncate"
                    title={`${nationalPhone(member.phone)} · ${memberPackageName(member, t("fields.customPlan"))} · ${member.expiry}`}
                  >
                    {nationalPhone(member.phone)} · {memberPackageName(member, t("fields.customPlan"))} · {member.expiry}
                  </span>
                </div>
              </div>
            </div>
          );
        },
      },
      {
        accessorKey: "packageStart",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.packageStart")} />
        ),
        sortFn: byNumber<Member>((member) => dateValue(member.packageStart)),
        cell: ({ row }) => dataCell(row.original.packageStart),
      },
      {
        accessorKey: "expiry",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.expiry")} />
        ),
        sortFn: byNumber<Member>((member) => dateValue(member.expiry)),
        cell: ({ row }) => dataCell(row.original.expiry),
      },
      {
        id: "daysLeft",
        accessorFn: (member) => daysUntil(member.expiry) ?? Number.NEGATIVE_INFINITY,
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.daysLeft")} />
        ),
        sortFn: byNumber<Member>((member) => daysUntil(member.expiry) ?? Number.NEGATIVE_INFINITY),
        cell: ({ row }) => {
          const days = daysUntil(row.original.expiry);
          return dataCell(
            days == null ? undefined : `${days} ${t("fields.daysUnit")}`,
            daysTone(days),
          );
        },
      },
      {
        accessorKey: "package",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.package")} />
        ),
        cell: ({ row }) => dataCell(memberPackageName(row.original, t("fields.customPlan"))),
      },
      {
        id: "dateBirth",
        accessorFn: (member) => dateValue(member.dateBirth),
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.dateBirth")} />
        ),
        sortFn: byNumber<Member>((member) => dateValue(member.dateBirth)),
        cell: ({ row }) => dataCell(row.original.dateBirth),
      },
      {
        accessorKey: "phone",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.phone")} />
        ),
        cell: ({ row }) => dataCell(nationalPhone(row.original.phone)),
      },
      {
        accessorKey: "email",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.email")} />
        ),
        sortFn: byText<Member>((member) => member.email ?? ""),
        cell: ({ row }) => dataCell(row.original.email),
      },
      {
        id: "payments",
        accessorFn: (member) => memberAmount(paymentTotals, member),
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.payments")} />
        ),
        sortFn: byNumber<Member>((member) => memberAmount(paymentTotals, member)),
        cell: ({ row }) =>
          dataCell(
            paymentsLoading ? undefined : formatEuro(memberAmount(paymentTotals, row.original)),
            paymentsLoading ? undefined : "ok",
          ),
      },
      {
        id: "debts",
        accessorFn: (member) => memberAmount(debtTotals, member),
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.debts")} />
        ),
        sortFn: byNumber<Member>((member) => memberAmount(debtTotals, member)),
        cell: ({ row }) =>
          dataCell(
            debtsLoading ? undefined : formatEuro(memberAmount(debtTotals, row.original)),
            debtsLoading ? undefined : "bad",
          ),
      },
    ],
    [t, paymentTotals, debtTotals, paymentsLoading, debtsLoading],
  );

  const table = useClientTable({
    data: rows,
    columns,
    globalFilter: searchTerm,
    globalFilterFn: memberSearch,
    initialSorting: [{ id: "name", desc: false }],
  });

  const pageMembers = table.getRowModel().rows;
  const total = table.getFilteredRowModel().rows.length;
  const { pageIndex, pageSize } = table.getState().pagination;

  return (
    <>
      <div className="card border-0 shadow-sm km-table-card">
        <div className="card-body p-0">
          <div className="table-responsive">
            <table className="table table-hover mb-0 km-table km-table-rows km-members">
              <thead className="table-light">
                {table.getHeaderGroups().map((headerGroup) => (
                  <tr key={headerGroup.id}>
                    {headerGroup.headers.map((header) => {
                      const hide = HIDE[header.column.id] ?? "";
                      const width = WIDTH[header.column.id] ?? "";
                      const edge =
                        header.column.id === "aa"
                          ? "ps-3"
                          : header.column.id === "debts"
                            ? "pe-3"
                            : "";
                      return (
                        <th
                          key={header.id}
                          className={`border-0 ${width} ${edge} ${hide}`.trim()}
                          aria-sort={ariaSort(header.column)}
                        >
                          {header.isPlaceholder
                            ? null
                            : flexRender(
                                header.column.columnDef.header,
                                header.getContext(),
                              )}
                        </th>
                      );
                    })}
                  </tr>
                ))}
              </thead>
              <tbody>
                {pageMembers.length === 0 ? (
                  <tr>
                    <td colSpan={columns.length} className="text-center text-muted py-4">
                      {t("page.empty")}
                    </td>
                  </tr>
                ) : (
                  pageMembers.map((row, index) => (
                    <tr
                      key={row.id}
                      className={
                        isSignupRequest(row.original)
                          ? "km-row-signup"
                          : hasPendingExtraPhone(row.original)
                            ? "km-row-phone-extra"
                            : hasPendingFirstPhone(row.original)
                              ? "km-row-phone-first"
                              : row.original.status === "expired"
                                ? "km-row-expired"
                                : undefined
                      }
                      onClick={() => actionsRef.current.onView(row.original)}
                    >
                      {row.getVisibleCells().map((cell) => {
                        const hide = HIDE[cell.column.id] ?? "";
                        const width = WIDTH[cell.column.id] ?? "";
                        const edge =
                          cell.column.id === "aa"
                            ? "ps-3"
                            : cell.column.id === "debts"
                              ? "pe-3"
                              : "";
                        return (
                          <td key={cell.id} className={`${width} ${edge} ${hide}`.trim()}>
                            {cell.column.id === "aa" ? (
                              <span className="km-cell">{pageIndex * pageSize + index + 1}</span>
                            ) : (
                              flexRender(cell.column.columnDef.cell, cell.getContext())
                            )}
                          </td>
                        );
                      })}
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <Pagination
        className="mt-3"
        page={pageIndex + 1}
        pageSize={pageSize}
        total={total}
        pageSizeOptions={PAGE_SIZES}
        onPageChange={(page) => table.setPageIndex(page - 1)}
        onPageSizeChange={(size) => table.setPageSize(size)}
      />
    </>
  );
};

export default MembersTable;
