import React, { Suspense, lazy, useEffect, useRef, useState } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { useNavigate, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { ArrowLeft, Mail, Package, Trash2, User, XCircle } from "lucide-react";
import { CameraModal, DateField, ImageModal, PageHeader, PageLoader, PhoneField } from "@/shared/ui";
import { debtKeys, useMemberDebts } from "@/features/debts";
import { paymentKeys, useMemberPayments, type Payment } from "@/features/payments";
import { catalogName, membershipWindow, packageDurationDays, usePackages } from "@/features/subscriptions";
import { todayIso } from "@/shared/lib/date";
import { useCameraCapture } from "@/shared/hooks";
import { surnameFirst } from "@/shared/lib/personName";
import { stripAccents } from "@/shared/lib/text";
import { memberToInput, type Member, type MemberInput } from "../types";
import { memberKeys, useMemberMutations } from "../queries";
import { applyMemberAccess, fetchMemberById, toDateInput } from "../api";
import { deleteMemberPhoto, uploadMemberPhoto } from "../photoApi";
import { useMemberAttendance } from "../hooks/useMemberAttendance";
import { useMemberPhoto } from "../hooks/useMemberPhoto";
import { memberAccessError } from "../components/MemberAccessFields";
import MemberLedger, {
  memberCharges,
  memberDebts,
  nextOpenDebt,
} from "../components/MemberLedger";
import MemberProfileCard from "../components/MemberProfileCard";
import "./MemberDetailsPage.scss";

const MemberOnboardingCard = lazy(() => import("../components/MemberOnboardingCard"));
const MemberPortalCard = lazy(() => import("../components/MemberPortalCard"));
const MemberEntranceLogs = lazy(() => import("../components/MemberEntranceLogs"));
const MemberAttendanceChart = lazy(() => import("../components/MemberAttendanceChart"));

type LoadError = "noId" | "notFoundById" | "load";

function Field({
  id,
  label,
  icon,
  children,
}: {
  id: string;
  label: string;
  icon?: React.ReactNode;
  children: React.ReactNode;
}) {
  return (
    <div className="km-member__field">
      <label className="form-label" htmlFor={id}>
        {label}
      </label>
      {icon ? (
        <div className="km-member__icon-input">
          <span className="km-member__icon-input-mark" aria-hidden="true">
            {icon}
          </span>
          {children}
        </div>
      ) : (
        children
      )}
    </div>
  );
}

function formatEuro(amount: number): string {
  const rounded = Math.round((amount + Number.EPSILON) * 100) / 100;
  const sign = rounded < 0 ? "-" : "";
  const abs = Math.abs(rounded);
  const text = Number.isInteger(abs) ? String(abs) : abs.toFixed(2);
  return `${sign}€${text}`;
}

function signedPayment(payment: Payment): number {
  if (payment.status !== "completed") return 0;
  const amount = Number(payment.amount) || 0;
  return payment.type === "refund" ? -amount : amount;
}

function sumForMember(
  rows: { memberId?: number; name: string; amount: number }[],
  member: Member,
): number {
  const name = member.name.trim().toLowerCase();
  return rows.reduce((total, row) => {
    if (row.memberId != null) return row.memberId === member.id ? total + row.amount : total;
    return row.name.trim().toLowerCase() === name ? total + row.amount : total;
  }, 0);
}

/** yyyy-mm-dd from a date input → DD/MM/YYYY. Empty when the value is incomplete. */
function fromDateInput(value: string): string {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
  if (!match) return "";
  return `${match[3]}/${match[2]}/${match[1]}`;
}

const MemberDetailsPage: React.FC = () => {
  const { t } = useTranslation(["members", "common", "subscriptions"]);
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const { packages } = usePackages();
  const routeMemberId = id ? Number.parseInt(id, 10) : Number.NaN;
  const memberId = Number.isFinite(routeMemberId) ? routeMemberId : undefined;
  const { payments, isLoading: paymentsLoading } = useMemberPayments(memberId);
  const { debts, isLoading: debtsLoading } = useMemberDebts(memberId);
  const { editMember, removeMember } = useMemberMutations();
  const [member, setMember] = useState<Member | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<LoadError | null>(null);
  const [birth, setBirth] = useState("");
  const [registered, setRegistered] = useState("");
  const [packageStart, setPackageStart] = useState("");
  const [expiry, setExpiry] = useState("");
  const [planId, setPlanId] = useState<number | undefined>();
  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [phone, setPhone] = useState("");
  const [homePhone, setHomePhone] = useState("");
  const [email, setEmail] = useState("");
  const [photoRemoved, setPhotoRemoved] = useState(false);
  const [saveError, setSaveError] = useState<string | null>(null);
  const [deleteError, setDeleteError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [showPhotoModal, setShowPhotoModal] = useState(false);
  const [detailTab, setDetailTab] = useState<"personal" | "medical" | "portal">("personal");
  const seenMemberId = useRef<number | null>(null);
  const attendance = useMemberAttendance(member?.id);
  const photoSrc = useMemberPhoto(member?.photo_url ? member.id : undefined);
  const capture = useCameraCapture(photoSrc);

  useEffect(() => {
    const loadMember = async () => {
      if (!id) {
        setError("noId");
        setLoading(false);
        return;
      }

      try {
        const data = await fetchMemberById(parseInt(id));
        if (data) {
          setMember(data);
        } else {
          setError("notFoundById");
        }
      } catch {
        setError("load");
      } finally {
        setLoading(false);
      }
    };

    loadMember();
  }, [id]);

  useEffect(() => {
    if (!member || seenMemberId.current === member.id) return;
    seenMemberId.current = member.id;
    const base = memberToInput(member);
    setFirstName(base.first_name ?? "");
    setLastName(base.last_name ?? "");
    setPhone(base.phone);
    setHomePhone(base.homePhone ?? "");
    setEmail(base.email ?? "");
    setBirth(toDateInput(member.dateBirth));
    setRegistered(toDateInput(member.dateRegistered));
    setPackageStart(toDateInput(member.packageStart));
    setExpiry(toDateInput(member.expiry));
    setPlanId(member.planId);
    setPhotoRemoved(false);
    setSaveError(null);
    capture.resetPhoto();
  }, [member, capture.resetPhoto]);

  const handleDelete = async () => {
    if (!member) return;
    if (window.confirm(t("confirmDelete"))) {
      setDeleteError(null);
      const success = await removeMember(member.id);
      if (success) navigate("/members");
      else setDeleteError(t("deleteFailed"));
    }
  };

  const saveMember = async () => {
    if (!member) return;
    const first = firstName.trim();
    const last = lastName.trim();
    if (!first || !last) return;
    setSaving(true);
    setSaveError(null);
    const values: MemberInput = {
      ...memberToInput(member),
      first_name: first,
      last_name: last,
      name: `${first} ${last}`.trim(),
      phone,
      homePhone,
      email: email.trim(),
      dateBirth: birth,
      dateRegistered: registered,
      packageStart,
      expiry,
      plan_id: planId,
    };
    const updated = await editMember(member.id, values);
    if (!updated) {
      setSaveError(t("access.failed"));
      setSaving(false);
      return;
    }
    try {
      if (capture.photoFile) await uploadMemberPhoto(member.id, capture.photoFile);
      else if (photoRemoved && member.photo_url) await deleteMemberPhoto(member.id);
    } catch {
      setSaveError(t("access.failed"));
      setSaving(false);
      return;
    }
    try {
      await applyMemberAccess(member, values);
    } catch (accessFailure) {
      setSaveError(t(`access.${memberAccessError(accessFailure)}`));
      setSaving(false);
      return;
    }
    await Promise.all([
      queryClient.invalidateQueries({ queryKey: memberKeys.all }),
      queryClient.invalidateQueries({ queryKey: paymentKeys.all }),
      queryClient.invalidateQueries({ queryKey: debtKeys.all }),
    ]);
    const fresh = await fetchMemberById(member.id);
    if (fresh) {
      seenMemberId.current = null;
      setMember(fresh);
    }
    setPhotoRemoved(false);
    capture.resetPhoto();
    setSaving(false);
  };

  const profileBase = member ? memberToInput(member) : null;
  const profileDirty =
    profileBase != null &&
    (firstName.trim() !== (profileBase.first_name ?? "") ||
      lastName.trim() !== (profileBase.last_name ?? "") ||
      phone !== profileBase.phone ||
      homePhone !== (profileBase.homePhone ?? "") ||
      email.trim() !== (profileBase.email ?? "") ||
      birth !== toDateInput(member?.dateBirth) ||
      capture.photoFile != null ||
      (photoRemoved && Boolean(member?.photo_url)));

  const accessDirty =
    member != null &&
    (registered !== toDateInput(member.dateRegistered) ||
      packageStart !== toDateInput(member.packageStart) ||
      expiry !== toDateInput(member.expiry) ||
      (planId ?? null) !== (member.planId ?? null));

  const headerPhoto = photoRemoved ? null : capture.photo || photoSrc;
  const dirty = profileDirty || accessDirty;

  if (loading) return <PageLoader />;

  if (error || !member) {
    return (
      <div className="card border-0 shadow-sm">
        <div className="card-body text-center py-5">
          <XCircle size={48} className="text-danger mb-3" />
          <h5 className="mb-2">{t("common:error")}</h5>
          <p className="text-muted mb-4">
            {t(error ? `details.errors.${error}` : "details.errors.notFound")}
          </p>
          <button
            className="btn btn-primary"
            onClick={() => navigate("/members")}
          >
            <ArrowLeft size={16} className="me-2" />
            {t("details.backToList")}
          </button>
        </div>
      </div>
    );
  }

  const draftName = `${firstName.trim()} ${lastName.trim()}`.trim();
  const displayName = stripAccents(surnameFirst(draftName || member.name));
  const expiryText = fromDateInput(expiry);
  const selectedPackage = packages.find((pkg) => pkg.id === planId);
  const packageLabel = selectedPackage
    ? catalogName(selectedPackage)
    : member.package || ((packageStart && expiry) || member.membershipId ? t("fields.customPlan") : t("fields.notSet"));

  const applyPlan = (nextPlanId: number | undefined) => {
    setPlanId(nextPlanId);
    const pkg = packages.find((item) => item.id === nextPlanId);
    if (!pkg) return;
    const window = membershipWindow(packageDurationDays(pkg), todayIso());
    setPackageStart(window.start);
    setExpiry(window.end);
  };

  const applyStart = (value: string) => {
    const previousWindow = selectedPackage && packageStart
      ? membershipWindow(packageDurationDays(selectedPackage), packageStart)
      : null;
    setPackageStart(value);
    if (!selectedPackage || !value) return;
    if (!expiry || (previousWindow && expiry === previousWindow.end)) {
      setExpiry(membershipWindow(packageDurationDays(selectedPackage), value).end);
    }
  };

  return (
    <div className="km-member">
      <PageHeader
        title={t("details.title")}
        subtitle={`#${member.id} · ${displayName}`}
        leading={
          <button
            type="button"
            className="btn btn-outline-secondary btn-sm"
            onClick={() => navigate("/members")}
            aria-label={t("common:actions.back")}
          >
            <ArrowLeft size={16} />
          </button>
        }
        actions={
          <button
            type="button"
            className="btn btn-outline-danger btn-sm"
            onClick={handleDelete}
          >
            <Trash2 size={14} className="me-1" />
            {t("common:actions.delete")}
          </button>
        }
      />

      {deleteError && (
        <div className="alert alert-danger py-2" role="alert">{deleteError}</div>
      )}

      <div className={`card border-0 shadow-sm km-member__sheet${detailTab === "medical" ? " is-medical" : ""}`}>
        <div className="card-body">
          <MemberProfileCard
            member={member}
            displayName={displayName}
            photoSrc={headerPhoto}
            packageLabel={stripAccents(packageLabel)}
            expiryText={expiryText}
            birthText={fromDateInput(birth)}
            paymentsText={
              paymentsLoading
                ? "…"
                : formatEuro(
                  sumForMember(
                    payments.map((payment) => ({
                      memberId: payment.memberId,
                      name: payment.memberName,
                      amount: signedPayment(payment),
                    })),
                    member,
                  ),
                )
            }
            paymentsHint={
              paymentsLoading
                ? undefined
                : t("details.paymentCount", { count: memberCharges(payments, member).length })
            }
            debtsText={
              debtsLoading
                ? "…"
                : formatEuro(
                  sumForMember(
                    debts.map((debt) => ({
                      memberId: debt.memberId,
                      name: debt.name,
                      amount: Number(debt.amount) || 0,
                    })),
                    member,
                  ),
                )
            }
            debtsHint={(() => {
              if (debtsLoading) return undefined;
              const next = nextOpenDebt(memberDebts(debts, member));
              return next?.dueDate ? `${next.dueDate} · ${formatEuro(next.amount)}` : undefined;
            })()}
            moneyReady={!paymentsLoading && !debtsLoading}
            onViewPhoto={() => {
              if (headerPhoto) setShowPhotoModal(true);
            }}
            onTakePhoto={() => void capture.startCamera()}
            onPickPhoto={() => capture.openFileInput()}
            onRemovePhoto={() => {
              setPhotoRemoved(true);
              capture.removePhoto();
            }}
          />

          {saveError && detailTab === "personal" && (
            <div className="alert alert-danger py-2 mb-0 mt-2">{saveError}</div>
          )}
          {capture.cameraError && (
            <div className="alert alert-warning py-2 mb-0 mt-2">{capture.cameraError}</div>
          )}

          <div className="km-member__tabs" role="tablist" aria-label={t("details.title")}>
            <button
              type="button"
              role="tab"
              aria-selected={detailTab === "personal"}
              className={`km-member__tab${detailTab === "personal" ? " is-active" : ""}`}
              onMouseDown={(event) => event.preventDefault()}
              onClick={() => setDetailTab("personal")}
            >
              {t("onboarding.tabPersonal")}
            </button>
            <button
              type="button"
              role="tab"
              aria-selected={detailTab === "medical"}
              className={`km-member__tab${detailTab === "medical" ? " is-active" : ""}`}
              onMouseDown={(event) => event.preventDefault()}
              onClick={() => setDetailTab("medical")}
            >
              {t("onboarding.tabMedical")}
            </button>
            <button
              type="button"
              role="tab"
              aria-selected={detailTab === "portal"}
              className={`km-member__tab${detailTab === "portal" ? " is-active" : ""}`}
              onMouseDown={(event) => event.preventDefault()}
              onClick={() => setDetailTab("portal")}
            >
              {t("onboarding.tabPortal")}
              {(member.portalDevices ?? []).some((device) => device.status === "pending") && (
                <span className="km-member__tab-dot" aria-hidden="true" />
              )}
            </button>
          </div>

          <div className="km-member__tab-stage">
          <div
            className={`km-member__tab-panel${detailTab === "personal" ? " is-active" : ""}`}
            aria-hidden={detailTab !== "personal"}
            inert={detailTab !== "personal"}
          >
          <form
            className="km-member__form"
            onSubmit={(event) => {
              event.preventDefault();
              if (dirty && firstName.trim() && lastName.trim()) void saveMember();
            }}
          >
            <div className="km-member__editor">
              <section className="km-member__block">
                <h2>{t("details.personalSection")}</h2>
                <div className="km-member__fields km-member__fields--person">
                  <Field id="page-first-name" label={t("fields.firstName")} icon={<User size={14} />}>
                    <input
                      id="page-first-name"
                      className="form-control"
                      value={firstName}
                      title={firstName}
                      onChange={(event) => setFirstName(event.target.value)}
                    />
                  </Field>
                  <Field id="page-last-name" label={t("fields.lastName")} icon={<User size={14} />}>
                    <input
                      id="page-last-name"
                      className="form-control"
                      value={lastName}
                      title={lastName}
                      onChange={(event) => setLastName(event.target.value)}
                    />
                  </Field>
                  <Field id="page-email" label={t("fields.email")} icon={<Mail size={14} />}>
                    <input
                      id="page-email"
                      type="email"
                      className="form-control"
                      value={email}
                      title={email}
                      onChange={(event) => setEmail(event.target.value)}
                    />
                  </Field>
                  <Field id="page-birth" label={t("fields.dateBirth")}>
                    <DateField id="page-birth" value={birth} onChange={setBirth} />
                  </Field>
                  <Field id="page-phone" label={t("fields.mobile")}>
                    <PhoneField id="page-phone" value={phone} onChange={setPhone} />
                  </Field>
                  <Field id="page-home-phone" label={t("fields.homePhone")}>
                    <PhoneField
                      id="page-home-phone"
                      value={homePhone}
                      onChange={setHomePhone}
                      placeholder="210xxxxxxx"
                    />
                  </Field>
                </div>
              </section>

              <section className="km-member__block">
                <h2>{t("details.membershipSection")}</h2>
                <div className="km-member__fields km-member__fields--access">
                  <Field id="page-plan" label={t("fields.package")} icon={<Package size={14} />}>
                    <select
                      id="page-plan"
                      className="form-select"
                      value={planId ?? ""}
                      onChange={(event) =>
                        applyPlan(event.target.value ? Number(event.target.value) : undefined)
                      }
                    >
                      <option value="">{t("fields.noPlan")}</option>
                      {planId && !packages.some((pkg) => pkg.id === planId) && (
                        <option value={planId}>{member.package || t("fields.package")}</option>
                      )}
                      {packages.map((pkg) => (
                        <option key={pkg.id} value={pkg.id}>
                          {catalogName(pkg)}
                        </option>
                      ))}
                    </select>
                  </Field>
                  <Field id="page-start" label={t("fields.packageStart")}>
                    <DateField id="page-start" value={packageStart} onChange={applyStart} />
                  </Field>
                  <Field id="page-expiry" label={t("fields.expiry")}>
                    <DateField id="page-expiry" value={expiry} onChange={setExpiry} />
                  </Field>
                </div>
                {selectedPackage && packageStart && expiry && (
                  <p className="km-member__window text-muted small mb-0">
                    {t("access.window", {
                      days: packageDurationDays(selectedPackage),
                      start: fromDateInput(packageStart) || packageStart,
                      end: fromDateInput(expiry) || expiry,
                    })}
                  </p>
                )}
              </section>

              <button
                type="submit"
                className={`btn km-member__save${dirty ? " is-dirty btn-primary" : " btn-outline-secondary"}`}
                disabled={saving || !dirty || !firstName.trim() || !lastName.trim()}
                title={dirty ? t("details.unsavedChanges") : t("details.saveAppliesTo")}
                aria-label={dirty ? t("details.saveChanges") : t("details.saveAppliesTo")}
              >
                <span>{saving ? "..." : dirty ? t("details.saveChanges") : t("access.save")}</span>
                <small>{dirty ? t("details.unsavedShort") : t("details.saveScope")}</small>
              </button>
            </div>
          </form>
          </div>
          {detailTab === "medical" && (
            <div className="km-member__tab-panel is-active">
              <Suspense fallback={<div className="text-muted py-3">…</div>}>
                <MemberOnboardingCard
                  member={member}
                  onDocumentChange={(pages) =>
                    setMember((current) => (current ? { ...current, medicalDocumentPages: pages } : current))
                  }
                />
              </Suspense>
            </div>
          )}
          {detailTab === "portal" && (
            <div className="km-member__tab-panel is-active">
              <Suspense fallback={<div className="text-muted py-3">…</div>}>
                <MemberPortalCard member={member} onChanged={setMember} />
              </Suspense>
            </div>
          )}
          </div>
          <input
            ref={capture.fileInputRef}
            type="file"
            accept="image/*"
            className="d-none"
            onChange={(event) => {
              setPhotoRemoved(false);
              capture.handleFileInputChange(event);
            }}
          />
        </div>
      </div>

      <MemberLedger member={member} payments={payments} debts={debts} />

      <div className="km-member__grid">
        <Suspense fallback={<div className="km-member__panel" />}>
          <MemberEntranceLogs logs={attendance.entranceLogs} />
        </Suspense>
        <Suspense fallback={<div className="km-member__panel" />}>
          <MemberAttendanceChart
            stats={attendance.stats}
            monthly={attendance.monthly}
          />
        </Suspense>
      </div>

      {capture.showCamera && (
        <CameraModal
          videoRef={capture.videoRef}
          canvasRef={capture.canvasRef}
          cameraError={capture.cameraError}
          stopCamera={capture.stopCamera}
          capturePhoto={capture.capturePhoto}
        />
      )}

      {showPhotoModal && headerPhoto && (
        <ImageModal
          title={t("fields.photo")}
          src={headerPhoto}
          alt={t("fields.photo")}
          onClose={() => setShowPhotoModal(false)}
        />
      )}
    </div>
  );
};

export default MemberDetailsPage;
