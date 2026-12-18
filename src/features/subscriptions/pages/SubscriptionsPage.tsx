import React, { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { Plus } from "lucide-react";
import { PageHeader, PageLoader } from "@/shared/ui";
import { useStaffAuth } from "@/features/auth";
import { useMembers } from "@/features/members";
import type { Package, PackageInput } from "../types";
import { usePackageMutations, usePackages } from "../queries";
import {
  matchesDurationFilter,
  packageDurationDays,
  type DurationFilter,
} from "../lib/duration";
import PackageCard from "../components/PackageCard";
import PackageFormModal from "../components/PackageFormModal";
import "./SubscriptionsPage.scss";

type FormState = { pkg: Package | null } | null;

const FILTERS: DurationFilter[] = ["all", "day", "week", "month", "long"];

const SubscriptionsPage: React.FC = () => {
  const { t } = useTranslation("subscriptions");
  const canManage = useStaffAuth().can("packages.manage");
  const { members } = useMembers();
  const { packages, isLoading } = usePackages();
  const { addPackage, editPackage, removePackage } = usePackageMutations();
  const [form, setForm] = useState<FormState>(null);
  const [filter, setFilter] = useState<DurationFilter>("all");

  const activeByPackage = useMemo(() => {
    const counts = new Map<string, number>();
    members
      .filter((m) => m.status !== "expired")
      .forEach((m) => counts.set(m.package, (counts.get(m.package) ?? 0) + 1));
    return counts;
  }, [members]);

  const visible = useMemo(
    () =>
      packages
        .filter((pkg) => matchesDurationFilter(packageDurationDays(pkg), filter))
        .slice()
        .sort((a, b) => packageDurationDays(a) - packageDurationDays(b) || a.name.localeCompare(b.name)),
    [packages, filter],
  );

  const activeMembers = members.filter((m) => m.status !== "expired").length;

  const openAdd = () => setForm({ pkg: null });

  const handleDelete = async (pkg: Package) => {
    if (!window.confirm(t("confirmDelete", { name: pkg.name }))) {
      return;
    }
    const ok = await removePackage(pkg.id);
    if (!ok) alert(t("errors.delete"));
  };

  const handleSubmit = async (editing: Package | null, payload: PackageInput) => {
    if (editing) {
      const updated = await editPackage(editing.id, payload);
      if (!updated) alert(t("errors.update"));
      return Boolean(updated);
    }
    const created = await addPackage(payload);
    if (!created) alert(t("errors.create"));
    return Boolean(created);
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
              activeMembers={activeByPackage.get(pkg.name) ?? 0}
              showPrice
              onEdit={canManage ? (p) => setForm({ pkg: p }) : undefined}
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

      {canManage && form && (
        <PackageFormModal
          pkg={form.pkg}
          onClose={() => setForm(null)}
          onSubmit={(payload) => handleSubmit(form.pkg, payload)}
        />
      )}
    </div>
  );
};

export default SubscriptionsPage;
