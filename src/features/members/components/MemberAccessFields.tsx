import React from "react";
import { useTranslation } from "react-i18next";
import { usePackages } from "@/features/subscriptions";

interface MemberAccessFieldsProps {
  registered: string;
  expiry: string;
  planId?: number;
  idPrefix?: string;
  onRegistered: (value: string) => void;
  onExpiry: (value: string) => void;
  onPlan: (planId: number | undefined) => void;
}

/** Registration date, package and expiry. Dates use the yyyy-mm-dd input format. */
const MemberAccessFields: React.FC<MemberAccessFieldsProps> = ({
  registered,
  expiry,
  planId,
  idPrefix = "member",
  onRegistered,
  onExpiry,
  onPlan,
}) => {
  const { t } = useTranslation("members");
  const { packages } = usePackages();

  return (
    <div className="row g-3">
      <div className="col-12 col-sm-6 col-xl-4">
        <label className="form-label" htmlFor={`${idPrefix}-registered`}>
          {t("fields.dateRegistered")}
        </label>
        <input
          id={`${idPrefix}-registered`}
          type="date"
          lang="el-GR"
          className="form-control"
          value={registered}
          onChange={(event) => onRegistered(event.target.value)}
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
            onPlan(event.target.value ? Number(event.target.value) : undefined)
          }
        >
          <option value="">{t("fields.noPlan")}</option>
          {packages.map((pkg) => (
            <option key={pkg.id} value={pkg.id}>
              {pkg.name}
            </option>
          ))}
        </select>
      </div>
      <div className="col-12 col-sm-6 col-xl-4">
        <label className="form-label" htmlFor={`${idPrefix}-expiry`}>
          {t("fields.expiryDate")}
        </label>
        <input
          id={`${idPrefix}-expiry`}
          type="date"
          lang="el-GR"
          className="form-control"
          value={expiry}
          onChange={(event) => onExpiry(event.target.value)}
        />
      </div>
    </div>
  );
};

export function memberAccessError(error: unknown): "needPackage" | "failed" {
  return error instanceof Error && error.message === "needPackage" ? "needPackage" : "failed";
}

export default MemberAccessFields;
