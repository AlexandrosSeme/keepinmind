import React from "react";
import { useTranslation } from "react-i18next";
import { Edit, Trash2 } from "lucide-react";
import { StatusBadge } from "@/shared/ui";
import { packageDurationDays, splitDuration } from "../lib/duration";
import type { Package } from "../types";

interface PackageCardProps {
  pkg: Package;
  /** Members currently on this package (derived from the members list). */
  activeMembers: number;
  showPrice: boolean;
  /** Edit/delete actions are rendered only when both handlers are given. */
  onEdit?: (pkg: Package) => void;
  onDelete?: (pkg: Package) => void;
}

const PackageCard: React.FC<PackageCardProps> = ({
  pkg,
  activeMembers,
  showPrice,
  onEdit,
  onDelete,
}) => {
  const { t } = useTranslation(["subscriptions", "common"]);
  const days = packageDurationDays(pkg);
  const split = splitDuration(days);
  const unitLabel = t(`units.${split.unit}_${split.amount === 1 ? "one" : "other"}`);

  return (
    <article className="km-plan-card">
      <div className="km-plan-card__top">
        <div>
          <h3 className="km-plan-card__name">{pkg.name}</h3>
          <StatusBadge status={pkg.category} />
        </div>
        {showPrice && <div className="km-plan-card__price">€{pkg.price}</div>}
      </div>

      <dl className="km-plan-card__meta">
        <div>
          <dt>{t("fields.duration")}</dt>
          <dd>
            {split.amount} {unitLabel}
            <span>{t("fields.durationDays", { count: days })}</span>
          </dd>
        </div>
        <div>
          <dt>{t("fields.activeMembers")}</dt>
          <dd>{activeMembers}</dd>
        </div>
      </dl>

      {onEdit && onDelete && (
        <div className="km-plan-card__actions">
          <button type="button" className="btn btn-outline-secondary btn-sm" onClick={() => onEdit(pkg)}>
            <Edit size={14} className="me-1" />
            {t("common:actions.edit")}
          </button>
          <button type="button" className="btn btn-outline-danger btn-sm" onClick={() => onDelete(pkg)}>
            <Trash2 size={14} className="me-1" />
            {t("common:actions.delete")}
          </button>
        </div>
      )}
    </article>
  );
};

export default PackageCard;
