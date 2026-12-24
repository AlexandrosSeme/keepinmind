import React, { useMemo, useState } from "react";
import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { Plus } from "lucide-react";
import { PageHeader, PageLoader } from "@/shared/ui";
import { alertError, confirmWarning } from "@/shared/lib/confirm";
import { useStaffAuth } from "@/features/auth";
import { useMembers } from "@/features/members";
import type { PackageInput } from "../types";
import { usePackageMutations, usePackages } from "../queries";
import {
  matchesDurationFilter,
  packageDurationDays,
  type DurationFilter,
} from "../lib/duration";
import { catalogName } from "../lib/catalog";
import { activeMembersOnPackage } from "../lib/membersOnPackage";
import PackageCard from "../components/PackageCard";
import PackageFormModal from "../components/PackageFormModal";
import "./SubscriptionsPage.scss";


const FILTERS: DurationFilter[] = ["all", "day", "week", "month", "long"];

const SubscriptionsPage: React.FC = () => {
  const { t } = useTranslation(["subscriptions", "common"]);
  const navigate = useNavigate();
  const canManage = useStaffAuth().can("packages.manage");
  const { members } = useMembers();
  const { packages, isLoading } = usePackages();
  const { addPackage, removePackage } = usePackageMutations();
  const [creating, setCreating] = useState(false);
  const [filter, setFilter] = useState<DurationFilter>("all");

  const visible = useMemo(
    () =>
      packages
        .filter((pkg) => matchesDurationFilter(packageDurationDays(pkg), filter))
        .slice()
        .sort((a, b) => packageDurationDays(a) - packageDurationDays(b) || a.name.localeCompare(b.name)),
    [packages, filter],
  );

  const activeMembers = members.filter((m) => m.status !== "expired").length;

  const openAdd = () => setCreating(true);

  const handleDelete = async (pkg: (typeof packages)[number]) => {
    const assigned = activeMembersOnPackage(members, pkg).length;
    const confirmed = await confirmWarning({
      title: t("confirmDeleteTitle"),
      text:
        assigned > 0
          ? t("confirmDeleteWithMembers", { name: catalogName(pkg), count: assigned })
          : t("confirmDelete", { name: catalogName(pkg) }),
      confirmText: t("common:actions.delete"),
      cancelText: t("common:actions.cancel"),
    });
    if (!confirmed) return;
    const ok = await removePackage(pkg.id);
    if (!ok) await alertError(t("common:error"), t("errors.delete"));
  };

  const handleSubmit = async (payload: PackageInput) => {
    const created = await addPackage(payload);
    if (!created) {
      await alertError(t("common:error"), t("errors.create"));
      return false;
    }
    navigate(`/subscriptions/${created.id}`);
    return true;
  };

  if (isLoading) return <PageLoader />;

  return (
    <div className="km-subscriptions">
      <PageHeader
        title={t("page.title")}
        subtitle={t("page.subtitle")}
        actions={
          canManage && (
            <button className="btn btn-primary" type="button" onClick={openAdd}>
              <Plus size={16} className="me-2" />
              {t("page.newPackage")}
            </button>
          )
        }
      />

      <div className="km-subscriptions__toolbar">
        <div className="km-subscriptions__stats">
          <span>{t("page.count", { count: packages.length })}</span>
          <span>{t("page.members", { count: activeMembers })}</span>
        </div>
        <div className="km-subscriptions__filters" role="tablist" aria-label={t("fields.duration")}>
          {FILTERS.map((id) => (
            <button
              key={id}
              type="button"
              role="tab"
              aria-selected={filter === id}
              className={`km-subscriptions__filter${filter === id ? " is-active" : ""}`}
              onClick={() => setFilter(id)}
            >
              {t(`filters.${id}`)}
            </button>
          ))}
        </div>
      </div>

      {visible.length > 0 ? (
        <div className="km-subscriptions__grid">
          {visible.map((pkg) => (
            <PackageCard
              key={pkg.id}
              pkg={pkg}
              activeMembers={activeMembersOnPackage(members, pkg).length}
              showPrice
              onDelete={canManage ? handleDelete : undefined}
            />
          ))}
        </div>
      ) : (
        <div className="card border-0 shadow-sm">
          <div className="card-body text-center py-5">
            <div className="km-avatar-soft d-inline-flex mb-3 km-subscriptions__empty-icon">
              <Plus size={32} />
            </div>
            <h5 className="text-muted">{t("page.emptyTitle")}</h5>
            <p className="text-muted mb-4">{t("page.emptyText")}</p>
            {canManage && packages.length === 0 && (
              <button className="btn btn-primary" type="button" onClick={openAdd}>
                <Plus size={16} className="me-2" />
                {t("page.createPackage")}
              </button>
            )}
          </div>
        </div>
      )}

      {canManage && creating && (
        <PackageFormModal
          onClose={() => setCreating(false)}
          onSubmit={handleSubmit}
        />
      )}
    </div>
  );
};

export default SubscriptionsPage;
