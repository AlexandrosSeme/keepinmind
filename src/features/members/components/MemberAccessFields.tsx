import React from "react";
import { useTranslation } from "react-i18next";
import { catalogName, membershipWindow, packageDurationDays, usePackages } from "@/features/subscriptions";
import { DateField } from "@/shared/ui";
import { todayIso, toGreekDate } from "@/shared/lib/date";

interface MemberAccessFieldsProps {
  registered: string;
  start: string;
  expiry: string;
  planId?: number;
  idPrefix?: string;
  onRegistered: (value: string) => void;
  onStart: (value: string) => void;
  onExpiry: (value: string) => void;
  onPlan: (planId: number | undefined) => void;
}

/** Registration date, package, start and expiry. Dates stay `yyyy-mm-dd`. */
const MemberAccessFields: React.FC<MemberAccessFieldsProps> = ({
  registered,
  start,
  expiry,
  planId,
  idPrefix = "member",
  onRegistered,
  onStart,
  onExpiry,
  onPlan,
}) => {
  const { t } = useTranslation(["members", "subscriptions"]);
  const { packages } = usePackages();
  const selected = packages.find((pkg) => pkg.id === planId);

  const applyPlan = (nextPlanId: number | undefined) => {
    onPlan(nextPlanId);
    const pkg = packages.find((item) => item.id === nextPlanId);
    if (!pkg) return;
    const window = membershipWindow(packageDurationDays(pkg), todayIso());
    onStart(window.start);
    onExpiry(window.end);
  };

  const applyStart = (value: string) => {
    const previousWindow = selected && start
      ? membershipWindow(packageDurationDays(selected), start)
      : null;
    onStart(value);
    if (!selected || !value) return;
    if (!expiry || (previousWindow && expiry === previousWindow.end)) {
      onExpiry(membershipWindow(packageDurationDays(selected), value).end);
    }
  };

  return (
    <div className="row g-3">
      <div className="col-12 col-sm-6 col-xl-4">
        <label className="form-label" htmlFor={`${idPrefix}-registered`}>
          {t("fields.dateRegistered")}
        </label>
        <DateField
          id={`${idPrefix}-registered`}
          value={registered}
          onChange={onRegistered}
        />
      </div>
      <div className="col-12 col-sm-6 col-xl-4">
        <label className="form-label" htmlFor={`${idPrefix}-plan`}>
          {t("fields.package")}
        </label>
        <select
          id={`${idPrefix}-plan`}
          className="form-select"
          value={planId ?? ""}
          onChange={(event) =>
            applyPlan(event.target.value ? Number(event.target.value) : undefined)
          }
        >
          <option value="">{t("fields.noPlan")}</option>
          {planId && !packages.some((pkg) => pkg.id === planId) && (
            <option value={planId}>{t("fields.package")}</option>
          )}
          {packages.map((pkg) => (
            <option key={pkg.id} value={pkg.id}>
              {catalogName(pkg)}
            </option>
          ))}
        </select>
      </div>
      <div className="col-12 col-sm-6 col-xl-4">
        <label className="form-label" htmlFor={`${idPrefix}-start`}>
          {t("fields.packageStart")}
        </label>
        <DateField id={`${idPrefix}-start`} value={start} onChange={applyStart} />
      </div>
      <div className="col-12 col-sm-6 col-xl-4">
        <label className="form-label" htmlFor={`${idPrefix}-expiry`}>
          {t("fields.expiryDate")}
        </label>
        <DateField id={`${idPrefix}-expiry`} value={expiry} onChange={onExpiry} />
      </div>
      {selected && start && expiry && (
        <div className="col-12">
          <p className="text-muted small mb-0">
            {t("access.window", {
              days: packageDurationDays(selected),
              start: toGreekDate(start) || start,
              end: toGreekDate(expiry) || expiry,
            })}
          </p>
        </div>
      )}
    </div>
  );
};

export function memberAccessError(error: unknown): "needPackage" | "needDates" | "failed" {
  if (error instanceof Error && error.message === "needDates") return "needDates";
  if (error instanceof Error && error.message === "needPackage") return "needPackage";
  return "failed";
}

export default MemberAccessFields;
