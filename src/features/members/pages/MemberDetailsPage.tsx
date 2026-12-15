import React, { useEffect, useState } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { useNavigate, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { ArrowLeft, Edit, Trash2, XCircle } from "lucide-react";
import { ImageModal, PageHeader, PageLoader } from "@/shared/ui";
import { surnameFirst } from "@/shared/lib/personName";
import { stripAccents } from "@/shared/lib/text";
import { memberToInput, type Member, type MemberInput } from "../types";
import { memberKeys, useMemberMutations, useMembers } from "../queries";
import { applyMemberAccess, fetchMemberById, toDateInput } from "../api";
import { deleteMemberPhoto, uploadMemberPhoto } from "../photoApi";
import { useMemberAttendance } from "../hooks/useMemberAttendance";
import { useMemberPhoto } from "../hooks/useMemberPhoto";
import MemberAccessFields, { memberAccessError } from "../components/MemberAccessFields";
import MemberFormModal from "../components/MemberFormModal";
import MemberProfileCard from "../components/MemberProfileCard";
import MemberEntranceLogs from "../components/MemberEntranceLogs";
import MemberAttendanceChart from "../components/MemberAttendanceChart";
import "./MemberDetailsPage.scss";

type LoadError = "noId" | "notFoundById" | "load";

const MemberDetailsPage: React.FC = () => {
  const { t } = useTranslation(["members", "common"]);
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const { members } = useMembers();
  const { editMember, removeMember } = useMemberMutations();
  const [member, setMember] = useState<Member | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<LoadError | null>(null);
  const [showEditModal, setShowEditModal] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);
  const [registered, setRegistered] = useState("");
  const [expiry, setExpiry] = useState("");
  const [planId, setPlanId] = useState<number | undefined>();
  const [accessError, setAccessError] = useState<string | null>(null);
  const [savingAccess, setSavingAccess] = useState(false);
  const [showPhotoModal, setShowPhotoModal] = useState(false);
  const attendance = useMemberAttendance(member?.id);
  const photoSrc = useMemberPhoto(member?.photo_url ? member.id : undefined);

  useEffect(() => {
    const loadMember = async () => {
      if (!id) {
        setError("noId");
        setLoading(false);
        return;
      }

      const cached = members.find((m) => m.id === parseInt(id));
      if (cached) {
        setMember(cached);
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
  }, [id, members]);

  useEffect(() => {
    if (!member) return;
    setRegistered(toDateInput(member.dateRegistered));
    setExpiry(toDateInput(member.expiry));
    setPlanId(member.planId);
  }, [member]);

  const handleDelete = async () => {
    if (!member) return;
    if (window.confirm(t("confirmDelete"))) {
      const success = await removeMember(member.id);
      if (success) navigate("/members");
    }
  };

  const handleSubmitEdit = async (
    values: MemberInput,
    photoFile: File | null,
  ) => {
    if (!member) return;

    const updated = await editMember(member.id, values);
    if (!updated) return;

    if (photoFile) {
      await uploadMemberPhoto(member.id, photoFile);
    } else if (member.photo_url && values.photo_url === undefined) {
      await deleteMemberPhoto(member.id);
    }

    try {
      await applyMemberAccess(member, values);
    } catch (accessFailure) {
      setFormError(t(`access.${memberAccessError(accessFailure)}`));
      return;
    }

    await queryClient.invalidateQueries({ queryKey: memberKeys.all });
    const fresh = await fetchMemberById(member.id);
    setMember(fresh ?? updated);
    setFormError(null);
    setShowEditModal(false);
  };

  const saveAccess = async () => {
    if (!member) return;
    setSavingAccess(true);
    setAccessError(null);
    const values: MemberInput = {
      ...memberToInput(member),
      dateRegistered: registered,
      expiry,
      plan_id: planId,
    };
    const updated = await editMember(member.id, values);
    if (!updated) {
      setAccessError(t("access.failed"));
      setSavingAccess(false);
      return;
    }
    try {
      await applyMemberAccess(member, values);
    } catch (accessFailure) {
      setAccessError(t(`access.${memberAccessError(accessFailure)}`));
      setSavingAccess(false);
      return;
    }
    await queryClient.invalidateQueries({ queryKey: memberKeys.all });
    const fresh = await fetchMemberById(member.id);
    if (fresh) setMember(fresh);
    setSavingAccess(false);
  };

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

  return (
    <div className="km-member">
      <PageHeader
        title={t("details.title")}
        subtitle={`#${member.id} · ${stripAccents(surnameFirst(member.name))}`}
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
          <>
            <button
              type="button"
              className="btn btn-outline-secondary btn-sm"
              onClick={() => setShowEditModal(true)}
            >
              <Edit size={14} className="me-1" />
              {t("common:actions.edit")}
            </button>
            <button
              type="button"
              className="btn btn-outline-danger btn-sm"
              onClick={handleDelete}
            >
              <Trash2 size={14} className="me-1" />
              {t("common:actions.delete")}
            </button>
          </>
        }
      />

      <MemberProfileCard
        member={member}
        yearAttendance={attendance.stats.thisYear}
        onPhotoClick={() => setShowPhotoModal(true)}
      />

      <div className="card border-0 shadow-sm">
        <div className="card-body p-3">
          {accessError && <div className="alert alert-danger py-2">{accessError}</div>}
          <MemberAccessFields
            idPrefix="page"
            registered={registered}
            expiry={expiry}
            planId={planId}
            onRegistered={setRegistered}
            onExpiry={setExpiry}
            onPlan={setPlanId}
          />
          <div className="mt-3">
            <button
              type="button"
              className="btn btn-primary"
              disabled={savingAccess}
              onClick={() => void saveAccess()}
            >
              {t("access.save")}
            </button>
          </div>
        </div>
      </div>

      <div className="km-member__grid">
        <MemberEntranceLogs
          logs={attendance.entranceLogs}
          refreshing={attendance.refreshing}
          onRefresh={() => attendance.reload(true)}
        />
        <MemberAttendanceChart
          stats={attendance.stats}
          monthly={attendance.monthly}
        />
      </div>

      {showEditModal && (
        <MemberFormModal
          title={t("page.editTitle")}
          mode="edit"
          error={formError}
          memberId={member.id}
          initialValues={memberToInput(member)}
          onClose={() => {
            setFormError(null);
            setShowEditModal(false);
          }}
          onSubmit={handleSubmitEdit}
        />
      )}

      {showPhotoModal && photoSrc && (
        <ImageModal
          title={t("fields.photo")}
          src={photoSrc}
          alt={t("fields.photo")}
          onClose={() => setShowPhotoModal(false)}
        />
      )}
    </div>
  );
};

export default MemberDetailsPage;
