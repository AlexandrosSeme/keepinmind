import React, { useMemo } from "react";
import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { flexRender } from "@tanstack/react-table";
import { QrCode } from "lucide-react";
import { Pagination, SortableHeader, StatusBadge, ariaSort } from "@/shared/ui";
import {
  byNumber,
  bySurname,
  useClientTable,
  type ClientColumnDef,
  type ClientFilterFn,
} from "@/shared/table/useClientTable";
import { formatDateTime } from "@/shared/lib/date";
import { personNameMatches, surnameFirst } from "@/shared/lib/personName";
import type { EntranceLog } from "../types";

const PAGE_SIZES = [10, 20, 50];

const logSearch: ClientFilterFn<EntranceLog> = (row, _columnId, filterValue) => {
  const raw = String(filterValue).trim();
  if (!raw) return true;
  const log = row.original;
  return personNameMatches(log.memberName, raw) || log.memberPhone.includes(raw);
};

interface VisitCounts {
  month: number;
  year: number;
}

/** Valid check-ins of each member in the calendar month and year of `day`. */
function countVisits(logs: EntranceLog[], day: Date): Map<number, VisitCounts> {
  const monthStart = new Date(day.getFullYear(), day.getMonth(), 1).getTime();
  const monthEnd = new Date(day.getFullYear(), day.getMonth() + 1, 1).getTime();
  const yearStart = new Date(day.getFullYear(), 0, 1).getTime();
  const yearEnd = new Date(day.getFullYear() + 1, 0, 1).getTime();
  const counts = new Map<number, VisitCounts>();
  for (const log of logs) {
    if (log.validationStatus === "invalid") continue;
    const at = Date.parse(log.timestamp);
    if (Number.isNaN(at) || at < yearStart || at >= yearEnd) continue;
    const current = counts.get(log.memberId) ?? { month: 0, year: 0 };
    current.year += 1;
    if (at >= monthStart && at < monthEnd) current.month += 1;
    counts.set(log.memberId, current);
  }
  return counts;
}

const VisitPill: React.FC<{ count: number; title: string }> = ({ count, title }) => (
  <span className={`km-visit-pill${count > 0 ? " is-active" : ""}`} title={title}>
    {count}
  </span>
);

interface EntranceLogsTableProps {
  logs: EntranceLog[];
  /** Every loaded check-in, so the month and year totals are not limited to the selected day. */
  history: EntranceLog[];
  /** The day on screen. Totals use its calendar month and year. */
  day: Date;
  searchTerm: string;
  statusFilter: "all" | EntranceLog["validationStatus"];
  methodFilter: "all" | EntranceLog["entranceType"];
}

const EntranceLogsTable: React.FC<EntranceLogsTableProps> = ({
  logs,
  history,
  day,
  searchTerm,
  statusFilter,
  methodFilter,
}) => {
  const { t } = useTranslation("attendance");
  const navigate = useNavigate();
  const visits = useMemo(() => countVisits(history, day), [history, day]);
  const visibleLogs = useMemo(
    () =>
      logs.filter((log) => {
        if (statusFilter !== "all" && log.validationStatus !== statusFilter) return false;
        if (methodFilter !== "all" && log.entranceType !== methodFilter) return false;
        return true;
      }),
    [logs, statusFilter, methodFilter],
  );

  const columns = useMemo<ClientColumnDef<EntranceLog>[]>(
    () => [
      {
        id: "timestamp",
        accessorFn: (log) => log.timestamp,
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.dateTime")} />
        ),
        sortFn: byNumber<EntranceLog>((log) => Date.parse(log.timestamp) || 0),
        cell: ({ row }) => (
          <span className="km-cell">{formatDateTime(row.original.timestamp)}</span>
        ),
      },
      {
        accessorKey: "memberName",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.member")} />
        ),
        sortFn: bySurname<EntranceLog>((log) => log.memberName),
        cell: ({ row }) => (
          <span className="km-cell">{surnameFirst(row.original.memberName)}</span>
        ),
      },
      {
        accessorKey: "memberPhone",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.phone")} />
        ),
        cell: ({ row }) => <span className="km-cell">{row.original.memberPhone || "—"}</span>,
      },
      {
        accessorKey: "memberStatus",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.subscriptionStatus")} />
        ),
        cell: ({ row }) => <StatusBadge status={row.original.memberStatus} />,
      },
      {
        accessorKey: "entranceType",
        header: ({ column }) => (
          <SortableHeader column={column} label={t("fields.type")} />
        ),
        cell: ({ row }) => (
          <StatusBadge
            status={row.original.entranceType}
            icon={row.original.entranceType === "qr_scan" ? <QrCode size={12} /> : undefined}
            showDot={row.original.entranceType !== "qr_scan"}
          />
        ),
      },
      {
        id: "month",
        accessorFn: (log) => visits.get(log.memberId)?.month ?? 0,
        header: ({ column }) => <SortableHeader column={column} label={t("fields.month")} />,
        sortFn: byNumber<EntranceLog>((log) => visits.get(log.memberId)?.month ?? 0),
        cell: ({ row }) => {
          const total = visits.get(row.original.memberId)?.month ?? 0;
          return <VisitPill count={total} title={t("entrance.monthHint", { count: total })} />;
        },
      },
      {
        id: "year",
        accessorFn: (log) => visits.get(log.memberId)?.year ?? 0,
        header: ({ column }) => <SortableHeader column={column} label={t("fields.year")} />,
        sortFn: byNumber<EntranceLog>((log) => visits.get(log.memberId)?.year ?? 0),
        cell: ({ row }) => {
          const total = visits.get(row.original.memberId)?.year ?? 0;
          return <VisitPill count={total} title={t("entrance.yearHint", { count: total })} />;
        },
      },
    ],
    [t, visits],
  );

  const table = useClientTable({
    data: visibleLogs,
    columns,
    globalFilter: searchTerm,
    globalFilterFn: logSearch,
    initialSorting: [{ id: "timestamp", desc: true }],
  });

  const rows = table.getRowModel().rows;
  const total = table.getFilteredRowModel().rows.length;
  const { pageIndex, pageSize } = table.getState().pagination;

  return (
    <>
      <div className="card border-0 shadow-sm km-table-card">
        <div className="card-body p-0">
          <div className="table-responsive">
            <table className="table table-hover mb-0 km-table km-table-rows km-table-scroll">
              <thead className="table-light">
                {table.getHeaderGroups().map((headerGroup) => (
                  <tr key={headerGroup.id}>
                    {headerGroup.headers.map((header) => (
                      <th
                        key={header.id}
                        className={`border-0 ${
                          header.column.id === "timestamp"
                            ? "ps-3"
                            : header.column.id === "year"
                              ? "pe-3"
                              : ""
                        }`}
                        aria-sort={ariaSort(header.column)}
                      >
                        {flexRender(header.column.columnDef.header, header.getContext())}
                      </th>
                    ))}
                  </tr>
                ))}
              </thead>
              <tbody>
                {rows.length === 0 ? (
                  <tr>
                    <td colSpan={columns.length} className="text-center text-muted py-4">
                      {t("page.dayEmpty")}
                    </td>
                  </tr>
                ) : (
                  rows.map((row) => (
                    <tr
                      key={row.id}
                      className={
                        row.original.validationStatus === "invalid" ? "km-row-expired" : undefined
                      }
                      onClick={() => {
                        if (row.original.memberId) navigate(`/members/${row.original.memberId}`);
                      }}
                    >
                      {row.getVisibleCells().map((cell) => (
                        <td
                          key={cell.id}
                          className={
                            cell.column.id === "timestamp"
                              ? "ps-3"
                              : cell.column.id === "year"
                                ? "pe-3"
                                : undefined
                          }
                        >
                          {flexRender(cell.column.columnDef.cell, cell.getContext())}
                        </td>
                      ))}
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

export default EntranceLogsTable;
