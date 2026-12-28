import React, { Suspense, lazy, useEffect, useState } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { useNavigate, useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { Download, FileSpreadsheet, Plus, QrCode, Search, UserPlus } from "lucide-react";
import { ImageModal, PageHeader, Select } from "@/shared/ui";
import { debtKeys } from "@/features/debts";
import { paymentKeys } from "@/features/payments";
import {
  EMPTY_MEMBER_INPUT,
  memberToInput,
  type Member,
  type MemberInput,
  type MemberStatus,
  isSignupRequest,
} from "../types";
import { applyMemberAccess, importMembers, type MemberImportResult } from "../api";
import { memberKeys, useMemberMutations, useMembers } from "../queries";
import { deleteMemberPhoto, uploadMemberPhoto } from "../photoApi";
import { useToggleCardLost } from "../hooks/useToggleCardLost";
import { memberAccessError } from "../components/MemberAccessFields";
import MembersTable from "../components/MembersTable";
import type { MemberRowActions } from "../components/memberActions";
import "./MembersPage.scss";

const MemberFormModal = lazy(() => import("../components/MemberFormModal"));

type FormState = { mode: "add" } | { mode: "edit"; member: Member } | null;

const MembersPage: React.FC = () => {
  const { t } = useTranslation(["members", "common"]);
  const queryClient = useQueryClient();
  const { members } = useMembers();
  const { addMember, editMember, removeMember } = useMemberMutations();
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();
  const [searchTerm, setSearchTerm] = useState("");
  const [statusFilter, setStatusFilter] = useState<MemberStatus | "">("");
  const [signupOnly, setSignupOnly] = useState(false);
  const signupCount = members.filter(isSignupRequest).length;
  const [form, setForm] = useState<FormState>(null);
  const [photoPreview, setPhotoPreview] = useState<string | null>(null);
  const [importing, setImporting] = useState(false);
  const [importResult, setImportResult] = useState<MemberImportResult | null>(null);
  const [importError, setImportError] = useState<string | null>(null);
  const [formError, setFormError] = useState<string | null>(null);
  const [deleteError, setDeleteError] = useState<string | null>(null);

  useEffect(() => {
    const openNew = searchParams.get("new") === "1";
    const showSignups = searchParams.get("signups") === "1";
    if (!openNew && !showSignups) return;
    if (openNew) setForm({ mode: "add" });
    if (showSignups) setSignupOnly(true);
    const next = new URLSearchParams(searchParams);
    next.delete("new");
    next.delete("signups");
    setSearchParams(next, { replace: true });
  }, [searchParams, setSearchParams]);

  const handleDelete = async (member: Member) => {
    if (window.confirm(t("confirmDelete"))) {
      setDeleteError(null);
      const success = await removeMember(member.id);
      if (!success) setDeleteError(t("deleteFailed"));
    }
  };

  const handleToggleCardLost = useToggleCardLost();

  const handleSubmitAdd = async (
    values: MemberInput,
    photoFile: File | null,
  ) => {
    const created = await addMember(values);
    if (!created) return;
    try {
      if (photoFile) await uploadMemberPhoto(created.id, photoFile);
    } catch {
      setFormError(t("access.failed"));
      await queryClient.invalidateQueries({ queryKey: memberKeys.all });
      return;
    }
    try {
      await applyMemberAccess(
        { id: created.id, membershipId: undefined, expiry: "" },
        values,
      );
    } catch (error) {
      setFormError(t(`access.${memberAccessError(error)}`));
      await queryClient.invalidateQueries({ queryKey: memberKeys.all });
      return;
    }
    await Promise.all([
      queryClient.invalidateQueries({ queryKey: memberKeys.all }),
      queryClient.invalidateQueries({ queryKey: paymentKeys.all }),
      queryClient.invalidateQueries({ queryKey: debtKeys.all }),
    ]);
    setFormError(null);
    setForm(null);
  };

  const handleSubmitEdit = async (
    member: Member,
    values: MemberInput,
    photoFile: File | null,
  ) => {
    const updated = await editMember(member.id, values);
    if (!updated) return;
    try {
      if (photoFile) await uploadMemberPhoto(member.id, photoFile);
      else if (member.photo_url && values.photo_url === undefined) {
        await deleteMemberPhoto(member.id);
      }
    } catch {
      setFormError(t("access.failed"));
      return;
    }
    try {
      await applyMemberAccess(member, values);
    } catch (error) {
      setFormError(t(`access.${memberAccessError(error)}`));
      return;
    }
    await Promise.all([
      queryClient.invalidateQueries({ queryKey: memberKeys.all }),
      queryClient.invalidateQueries({ queryKey: paymentKeys.all }),
      queryClient.invalidateQueries({ queryKey: debtKeys.all }),
    ]);
    setFormError(null);
    setForm(null);
  };

  const handleImport = async (file: File | undefined) => {
    if (!file) return;
    setImporting(true);
    setImportError(null);
    setImportResult(null);
    try {
      const result = await importMembers(file);
      setImportResult(result);
      await queryClient.invalidateQueries({ queryKey: memberKeys.all });
    } catch {
      setImportError(t("page.importFailed"));
    } finally {
      setImporting(false);
    }
  };

  const rowActions: MemberRowActions = {
    onView: (member) => navigate(`/members/${member.id}`),
    onEdit: (member) => setForm({ mode: "edit", member }),
    onToggleCardLost: handleToggleCardLost,
    onPrintCard: (member) => navigate(`/print-qr-codes?id=${member.id}`),
    onDelete: handleDelete,
    onPhotoClick: setPhotoPreview,
  };

  return (
    <div>
      <PageHeader
        title={t("page.title")}
        actions={
          <div className="d-flex flex-wrap gap-2">
            <button
              type="button"
              className={`km-signup-btn${signupCount > 0 ? " is-pending" : ""}${signupOnly ? " is-on" : ""}`}
              aria-pressed={signupOnly}
              title={signupOnly ? t("page.signupShowAll") : t("page.signupRequests")}
              onClick={() => setSignupOnly((on) => !on)}
            >
              <UserPlus size={16} />
              {signupOnly ? t("page.signupShowAll") : t("page.signupRequests")}
              <b>{signupCount}</b>
            </button>
            <button
              type="button"
              className="btn btn-outline-secondary"
              onClick={() => navigate("/portal-qr")}
            >
              <QrCode size={16} className="me-2" />
              {t("page.portalQr")}
            </button>
            <label className={`btn btn-outline-secondary mb-0 ${importing ? "disabled" : ""}`}>
              <FileSpreadsheet size={16} className="me-2" />
              {importing ? t("page.importing") : t("page.import")}
              <input
                type="file"
                accept=".xlsx,.xls,.csv,text/csv"
                className="d-none"
                disabled={importing}
                onChange={(event) => {
                  const file = event.target.files?.[0];
                  event.target.value = "";
                  void handleImport(file);
                }}
              />
            </label>
            <button
              className="btn btn-primary"
              onClick={() => setForm({ mode: "add" })}
            >
              <Plus size={16} className="me-2" />
              {t("page.newMember")}
            </button>
          </div>
        }
      />

      {deleteError && (
        <div className="alert alert-danger border-0 shadow-sm" role="alert">
          {deleteError}
        </div>
      )}

      {(importResult || importError) && (
        <div className={`alert ${importError ? "alert-danger" : "alert-success"} border-0 shadow-sm`} role="alert">
          {importError && <div>{importError}</div>}
          {importResult && (
            <>
              <div>
                {t("page.importDone", {
                  created: importResult.created,
                  skipped: importResult.skipped,
                  errors: importResult.errors.length,
                })}
              </div>
              <div className="small text-muted mt-1">{t("page.importHint")}</div>
              {importResult.errors.length > 0 && (
                <ul className="mb-0 mt-2">
                  {importResult.errors.map((item) => (
                    <li key={`${item.row}-${item.code}`}>
                      {t("page.importErrorRow", {
                        row: item.row,
                        reason: t(`page.importReasons.${item.code}`, { defaultValue: item.code }),
                      })}
                    </li>
                  ))}
                </ul>
              )}
            </>
          )}
        </div>
      )}

      {/* Filters */}
      <div className="card border-0 shadow-sm mb-4 km-toolbar-card">
        <div className="card-body">
          <div className="row g-3">
            <div className="col-12 col-md-6 col-lg-8">
              <div className="position-relative">
                <Search
                  size={16}
                  className="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"
                />
                <input
                  type="text"
                  className="form-control ps-5"
                  placeholder={t("page.searchPlaceholder")}
                  value={searchTerm}
                  onChange={(e) => setSearchTerm(e.target.value)}
                />
              </div>
            </div>
            <div className="col-6 col-md-3 col-lg-2">
              <Select
                ariaLabel={t("page.filters")}
                value={statusFilter}
                onChange={(value) => setStatusFilter(value as MemberStatus | "")}
                options={[
                  { value: "", label: t("page.allStatuses") },
                  { value: "active", label: t("common:status.active") },
                  { value: "expiring_soon", label: t("common:status.expiring_soon") },
                  { value: "expired", label: t("common:status.expired") },
                ]}
              />
            </div>
            <div className="col-6 col-md-3 col-lg-2">
              <button className="btn btn-outline-secondary w-100">
                <Download size={16} className="me-2" />
                {t("page.export")}
              </button>
            </div>
          </div>
        </div>
      </div>

      <MembersTable
        members={members}
        searchTerm={searchTerm}
        statusFilter={statusFilter}
        signupOnly={signupOnly}
        {...rowActions}
      />

      {form && (
        <Suspense fallback={null}>
          {form.mode === "add" ? (
            <MemberFormModal
              title={t("page.addTitle")}
              mode="create"
              error={formError}
              initialValues={EMPTY_MEMBER_INPUT}
              onClose={() => {
                setFormError(null);
                setForm(null);
              }}
              onSubmit={handleSubmitAdd}
            />
          ) : (
            <MemberFormModal
              title={t("page.editTitle")}
              mode="edit"
              error={formError}
              memberId={form.member.id}
              initialValues={memberToInput(form.member)}
              onClose={() => {
                setFormError(null);
                setForm(null);
              }}
              onSubmit={(values, photoFile) =>
                handleSubmitEdit(form.member, values, photoFile)
              }
            />
          )}
        </Suspense>
      )}

      {photoPreview && (
        <ImageModal
          title={t("fields.photo")}
          src={photoPreview}
          alt={t("fields.photo")}
          onClose={() => setPhotoPreview(null)}
        />
      )}
    </div>
  );
};

export default MembersPage;
