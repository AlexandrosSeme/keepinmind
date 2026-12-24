import React from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { Trash2, Users } from "lucide-react";
import { packageDurationDays } from "../lib/duration";
import { catalogTerm } from "../lib/catalog";
import type { Package } from "../types";

interface PackageCardProps {
  pkg: Package;
  /** Members currently on this package (derived from the members list). */
  activeMembers: number;
  showPrice: boolean;
  onDelete?: (pkg: Package) => void;
}

const PackageCard: React.FC<PackageCardProps> = ({
  pkg,
  activeMembers,
  showPrice,
  onDelete,
}) => {
  const { t } = useTranslation(["subscriptions", "common"]);
  const days = packageDurationDays(pkg);
  const name = pkg.name;

  return (
    <article className="km-plan-card">
      <Link
        to={`/subscriptions/${pkg.id}`}
        className="km-plan-card__link"
        aria-label={t("card.open", { name })}
      >
        {showPrice && (
          <div className="km-plan-card__rate">
            <span className="km-plan-card__price">€{pkg.price}</span>
            <span className="km-plan-card__term">{catalogTerm(days)}</span>
          </div>
        )}

        <div className="km-plan-card__body">
          <div className="km-plan-card__heading">
            <h3 className="km-plan-card__name">{name}</h3>
            <span className="km-plan-card__category">
              {t("fields.durationDays", { count: days })}
            </span>
          </div>
          <p className="km-plan-card__meta">
            <span className="km-plan-card__members">
              <Users size={13} aria-hidden />
              {t("card.members", { count: activeMembers })}
            </span>
          </p>
        </div>
      </Link>

      {onDelete && (
        <button
          type="button"
          className="km-plan-card__delete"
          onClick={() => onDelete(pkg)}
          aria-label={t("common:actions.delete")}
          title={t("common:actions.delete")}
        >
          <Trash2 size={15} aria-hidden />
        </button>
      )}
    </article>
  );
};

export default PackageCard;
