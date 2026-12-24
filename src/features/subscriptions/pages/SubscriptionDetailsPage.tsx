import React, { useEffect, useMemo, useState } from "react";
import { Link, useNavigate, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { ArrowLeft, Search, Trash2, XCircle } from "lucide-react";
import { PageLoader, StatusBadge } from "@/shared/ui";
import { alertError, confirmWarning } from "@/shared/lib/confirm";
import { personInitials, personNameMatches, surnameFirst } from "@/shared/lib/personName";
import { useStaffAuth } from "@/features/auth";
import { useMembers, type Member } from "@/features/members";
import { usePackageMutations, usePackages } from "../queries";
import { daysFromUnit, packageDurationDays, splitDuration } from "../lib/duration";
import { membersOnPackage } from "../lib/membersOnPackage";
import {
  packageToForm,
  parsePackagePrice,
  type PackageFormState,
} from "../lib/packageForm";
import PackageFormFields from "../components/PackageFormFields";
import "./SubscriptionDetailsPage.scss";

type MemberTab = "active" | "expired";

const SubscriptionDetailsPage: React.FC = () => {
  const { t } = useTranslation(["subscriptions", "common"]);
  const { id } = useParams();
  const navigate = useNavigate();
  const canManage = useStaffAuth().can("packages.manage");
  const { packages, isLoading } = usePackages();
  const { members } = useMembers();
  const { editPackage, removePackage } = usePackageMutations();
  const packageId = Number(id);
  const pkg = packages.find((item) => item.id === packageId) ?? null;
  const [formData, setFormData] = useState<PackageFormState | null>(null);
  const [saving, setSaving] = useState(false);
  const [saved, setSaved] = useState(false);
  const [memberTab, setMemberTab] = useState<MemberTab>("active");
  const [memberQuery, setMemberQuery] = useState("");
  const fields = formData ?? (pkg ? packageToForm(pkg) : null);

  useEffect(() => {
    if (!pkg) {
      setFormData(null);
      return;
    }
    setFormData(packageToForm(pkg));
  }, [pkg?.id, pkg?.name, pkg?.category, pkg?.durationDays, pkg?.price]);

  const assigned = useMemo(
    () => (pkg ? membersOnPackage(members, pkg) : []),
    [members, pkg],
  );
  const activeAssigned = assigned.filter((member) => member.status !== "expired");
  const expiredAssigned = assigned.filter((member) => member.status === "expired");
  const tabMembers = memberTab === "active" ? activeAssigned : expiredAssigned;
  const visibleMembers = tabMembers.filter((member) =>
    personNameMatches(member.name, memberQuery),
  );

  const handleDelete = async () => {
    if (!pkg) return;
    const confirmed = await confirmWarning({
      title: t("confirmDeleteTitle"),
      text:
        activeAssigned.length > 0
          ? t("confirmDeleteWithMembers", {
              name: pkg.name,
              count: activeAssigned.length,
            })
          : t("confirmDelete", { name: pkg.name }),
      confirmText: t("common:actions.delete"),
      cancelText: t("common:actions.cancel"),
    });
    if (!confirmed) return;
    const ok = await removePackage(pkg.id);
    if (!ok) {
      await alertError(t("common:error"), t("errors.delete"));
      return;
    }
    navigate("/subscriptions");
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!pkg || !fields) return;
    setSaving(true);
    setSaved(false);
    try {
      const updated = await editPackage(pkg.id, {
        name: fields.name.trim(),
        category: fields.category,
        durationDays: daysFromUnit(fields.amount, fields.unit),
        price: parsePackagePrice(fields.price),
      });
      if (!updated) {
        await alertError(t("common:error"), t("errors.update"));
        return;
      }
      setSaved(true);
    } finally {
      setSaving(false);
    }
  };

  if (isLoading) return <PageLoader />;

  if (!pkg || !Number.isFinite(packageId)) {
    return (
      <div className="card border-0 shadow-sm">
        <div className="card-body text-center py-5">
          <XCircle size={48} className="text-danger mb-3" />
          <h5 className="mb-2">{t("common:error")}</h5>
          <p className="text-muted mb-4">{t("details.notFound")}</p>
          <button
            className="btn btn-primary"
            type="button"
            onClick={() => navigate("/subscriptions")}
          >
            <ArrowLeft size={16} className="me-2" />
            {t("details.backToList")}
          </button>
        </div>
      </div>
    );
  }

  const previewName = fields?.name.trim() || pkg.name;
  const previewDays = fields
    ? daysFromUnit(fields.amount, fields.unit)
    : packageDurationDays(pkg);
  const previewPrice = fields ? parsePackagePrice(fields.price) : pkg.price;
  const split = splitDuration(previewDays);
  const unitLabel = t(`units.${split.unit}_${split.amount === 1 ? "one" : "other"}`);

  return (
    <div className="km-subscription">
      <div className="km-subscription__toolbar">
        <button
          type="button"
          className="km-subscription__back"
          onClick={() => navigate("/subscriptions")}
        >
          <ArrowLeft size={16} />
          {t("details.backToList")}
        </button>
        {canManage && (
          <button
            type="button"
            className="km-subscription__delete"
            onClick={handleDelete}
          >
            <Trash2 size={15} />
            {t("common:actions.delete")}
          </button>
        )}
      </div>

      <section className="km-subscription__hero">
        <div className="km-subscription__rate">
          <span className="km-subscription__price">€{previewPrice}</span>
          <span className="km-subscription__term">
            {split.amount} {unitLabel}
          </span>
        </div>
        <div className="km-subscription__hero-body">
          <p className="km-subscription__kicker">{t(`common:status.${fields?.category ?? pkg.category}`)}</p>
          <h2 className="km-subscription__title">{previewName}</h2>
          <p className="km-subscription__meta">
            {t("fields.durationDays", { count: previewDays })}
          </p>
        </div>
        <div className="km-subscription__stats">
          <button
            type="button"
            className={`km-subscription__stat${memberTab === "active" ? " is-active" : ""}`}
            onClick={() => setMemberTab("active")}
          >
            <strong>{activeAssigned.length}</strong>
            <span>{t("details.activeStat")}</span>
          </button>
          <button
            type="button"
            className={`km-subscription__stat${memberTab === "expired" ? " is-active" : ""}`}
            onClick={() => setMemberTab("expired")}
          >
            <strong>{expiredAssigned.length}</strong>
            <span>{t("details.expiredStat")}</span>
          </button>
        </div>
      </section>

      {canManage && fields && (
        <form className="km-subscription__panel" onSubmit={handleSubmit}>
          <div className="km-subscription__panel-head">
            <h3>{t("form.detailsTitle")}</h3>
            <p>{t("form.detailsHint")}</p>
          </div>
          <PackageFormFields
            formData={fields}
            onChange={(next) => {
              setFormData(next);
              setSaved(false);
            }}
            idPrefix="subscription"
            compact
          />
          <div className="km-subscription__form-actions">
            {saved && <span className="km-subscription__saved">{t("details.saved")}</span>}
            <button type="submit" className="btn btn-primary" disabled={saving}>
              {saving ? t("common:actions.saving") : t("common:actions.save")}
            </button>
          </div>
        </form>
      )}

      <section className="km-subscription__panel km-subscription__roster">
        <div className="km-subscription__panel-head">
          <h3>{t("details.rosterTitle")}</h3>
          <div className="km-subscription__tabs" role="tablist" aria-label={t("details.rosterTitle")}>
            <button
              type="button"
              role="tab"
              aria-selected={memberTab === "active"}
              className={`km-subscription__tab${memberTab === "active" ? " is-active" : ""}`}
              onClick={() => setMemberTab("active")}
            >
              {t("details.activeTab", { count: activeAssigned.length })}
            </button>
            <button
              type="button"
              role="tab"
              aria-selected={memberTab === "expired"}
              className={`km-subscription__tab${memberTab === "expired" ? " is-active" : ""}`}
              onClick={() => setMemberTab("expired")}
            >
              {t("details.expiredTab", { count: expiredAssigned.length })}
            </button>
          </div>
        </div>

        <label className="km-subscription__search">
          <Search size={15} aria-hidden />
          <input
            type="search"
            value={memberQuery}
            onChange={(e) => setMemberQuery(e.target.value)}
            placeholder={t("details.searchMembers")}
            aria-label={t("details.searchMembers")}
          />
        </label>

        {visibleMembers.length === 0 ? (
          <p className="km-subscription__empty">
            {memberQuery.trim()
              ? t("details.searchEmpty")
              : memberTab === "active"
                ? t("details.membersEmpty")
                : t("details.expiredEmpty")}
          </p>
        ) : (
          <ul className="km-subscription__members">
            {visibleMembers.map((member) => (
              <MemberRow
                key={member.id}
                member={member}
                expiryLabel={
                  member.expiry
                    ? t("details.memberExpiry", { date: member.expiry })
                    : t("details.memberNoExpiry")
                }
              />
            ))}
          </ul>
        )}
      </section>
    </div>
  );
};

function MemberRow({
  member,
  expiryLabel,
}: {
  member: Member;
  expiryLabel: string;
}) {
  return (
    <li>
      <Link to={`/members/${member.id}`} className="km-subscription__member">
        <span className="km-subscription__avatar" aria-hidden>
          {personInitials(member.name)}
        </span>
        <span className="km-subscription__member-copy">
          <strong>{surnameFirst(member.name)}</strong>
          <small>{expiryLabel}</small>
        </span>
        <StatusBadge status={member.status} />
      </Link>
    </li>
  );
}

export default SubscriptionDetailsPage;
