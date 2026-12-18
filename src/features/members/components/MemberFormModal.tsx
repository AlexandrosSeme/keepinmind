import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Modal, PhoneField, PhotoPicker } from "@/shared/ui";
import { useCameraCapture } from "@/shared/hooks";
import { toDateInput } from "../api";
import { useMemberPhoto } from "../hooks/useMemberPhoto";
import type { MemberInput } from "../types";
import MemberAccessFields from "./MemberAccessFields";

interface MemberFormModalProps {
  title: string;
  initialValues: MemberInput;
  /** Set while editing so the current photo can be loaded with the login token. */
  memberId?: number;
  mode: "create" | "edit";
  error?: string | null;
  onClose: () => void;
  onSubmit: (
    values: MemberInput,
    photoFile: File | null,
  ) => void | Promise<void>;
}

const MemberFormModal: React.FC<MemberFormModalProps> = ({
  title,
  initialValues,
  memberId,
  error,
  onClose,
  onSubmit,
}) => {
  const { t } = useTranslation(["members", "common"]);
  const [formData, setFormData] = useState<MemberInput>({
    ...initialValues,
    dateRegistered: toDateInput(initialValues.dateRegistered),
    packageStart: toDateInput(initialValues.packageStart),
    expiry: toDateInput(initialValues.expiry),
  });
  const [cleared, setCleared] = useState(false);
  const existingPhoto = useMemberPhoto(
    !cleared && initialValues.photo_url ? memberId : undefined,
  );
  const capture = useCameraCapture(existingPhoto);

  const setField = <K extends keyof MemberInput>(
    key: K,
    value: MemberInput[K],
  ) => setFormData((prev) => ({ ...prev, [key]: value }));

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const first = formData.first_name?.trim() ?? "";
    const last = formData.last_name?.trim() ?? "";
    const email = formData.email?.trim() ?? "";
    onSubmit(
      {
        ...formData,
        first_name: first,
        last_name: last,
        name: `${first} ${last}`.trim(),
        email,
        password: undefined,
      },
      capture.photoFile,
    );
  };

  return (
    <Modal
      title={title}
      onClose={onClose}
      onSubmit={handleSubmit}
      footer={
        <>
          <button type="button" className="btn btn-secondary" onClick={onClose}>
            {t("common:actions.cancel")}
          </button>
          <button type="submit" className="btn btn-primary">
            {t("common:actions.save")}
          </button>
        </>
      }
    >
      <PhotoPicker
        label={t("fields.photo")}
        capture={capture}
        onRemove={() => {
          setCleared(true);
          setField("photo_url", undefined);
        }}
      />

      <div className="mb-3">
        <label className="form-label">{t("fields.firstName")}</label>
        <input
          type="text"
          className="form-control"
          value={formData.first_name ?? ""}
          onChange={(e) => setField("first_name", e.target.value)}
          required
        />
      </div>
      <div className="mb-3">
        <label className="form-label">{t("fields.lastName")}</label>
        <input
          type="text"
          className="form-control"
          value={formData.last_name ?? ""}
          onChange={(e) => setField("last_name", e.target.value)}
          required
        />
      </div>
      <div className="mb-3">
        <label className="form-label" htmlFor="member-phone">
          {t("fields.phone")}
        </label>
        <PhoneField
          id="member-phone"
          value={formData.phone}
          onChange={(phone) => setField("phone", phone)}
          required
        />
      </div>
      <div className="mb-3">
        <label className="form-label">{t("fields.email")}</label>
        <input
          type="email"
          className="form-control"
          value={formData.email || ""}
          onChange={(e) => setField("email", e.target.value)}
        />
      </div>
      {error && <div className="alert alert-danger py-2">{error}</div>}
      <div className="mt-3">
      <MemberAccessFields
        idPrefix="modal"
        registered={formData.dateRegistered ?? ""}
        start={formData.packageStart ?? ""}
        expiry={formData.expiry}
        planId={formData.plan_id}
        onRegistered={(value) => setField("dateRegistered", value)}
        onStart={(value) => setField("packageStart", value)}
        onExpiry={(value) => setField("expiry", value)}
        onPlan={(planId) => setField("plan_id", planId)}
      />
      </div>
    </Modal>
  );
};

export default MemberFormModal;
