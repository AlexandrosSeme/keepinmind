import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Modal, PhotoPicker } from "@/shared/ui";
import { useCameraCapture } from "@/shared/hooks";
import { usePackages } from "@/features/subscriptions";
import { useMemberPhoto } from "../hooks/useMemberPhoto";
import type { MemberInput } from "../types";

const PASSWORD_MIN = 8;

interface MemberFormModalProps {
  title: string;
  initialValues: MemberInput;
  /** Set while editing so the current photo can be loaded with the login token. */
  memberId?: number;
  mode: "create" | "edit";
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
  mode,
  onClose,
  onSubmit,
}) => {
  const { t } = useTranslation(["members", "common"]);
  const { packages } = usePackages();
  const [formData, setFormData] = useState<MemberInput>(initialValues);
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
    const password = formData.password?.trim() ?? "";
    onSubmit(
      {
        ...formData,
        first_name: first,
        last_name: last,
        name: `${first} ${last}`.trim(),
        email,
        password: password || undefined,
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
        <label className="form-label">{t("fields.phone")}</label>
        <input
          type="text"
          className="form-control"
          value={formData.phone}
          onChange={(e) => setField("phone", e.target.value)}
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
      <div className="mb-3">
        <label className="form-label">{t("fields.password")}</label>
        <input
          type="password"
          className="form-control"
          autoComplete="new-password"
          minLength={PASSWORD_MIN}
          value={formData.password ?? ""}
          onChange={(e) => setField("password", e.target.value)}
        />
        <div className="form-text">{t("fields.passwordHint", { min: PASSWORD_MIN })}</div>
      </div>
      {mode === "create" && (
        <>
          <div className="mb-3">
            <label className="form-label">{t("fields.package")}</label>
            <select
              className="form-select"
              value={formData.plan_id ?? ""}
              onChange={(e) =>
                setField("plan_id", e.target.value ? Number(e.target.value) : undefined)
              }
              required={packages.length > 0}
            >
              <option value="">{t("fields.noPlan")}</option>
              {packages.map((pkg) => (
                <option key={pkg.id} value={pkg.id}>
                  {pkg.name}
                </option>
              ))}
            </select>
          </div>
          <div className="mb-3">
            <label className="form-label">{t("fields.expiryDate")}</label>
            <input
              type="text"
              className="form-control"
              placeholder="DD/MM/YYYY"
              value={formData.expiry}
              onChange={(e) => setField("expiry", e.target.value)}
            />
          </div>
        </>
      )}
    </Modal>
  );
};

export default MemberFormModal;
