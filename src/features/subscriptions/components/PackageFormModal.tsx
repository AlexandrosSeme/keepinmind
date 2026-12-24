import React, { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { Modal } from "@/shared/ui";
import { daysFromUnit, maxAmountForUnit, splitDuration } from "../lib/duration";
import {
  emptyPackageForm,
  parsePackagePrice,
  type PackageFormState,
} from "../lib/packageForm";
import type { DurationUnit, PackageCategory, PackageInput } from "../types";
import "./PackageFormModal.scss";

interface PackageFormModalProps {
  onClose: () => void;
  /** Resolves to true when saved, so the modal can close. */
  onSubmit: (payload: PackageInput) => Promise<boolean>;
}

const CATEGORIES: PackageCategory[] = ["subscription", "hourly", "kids"];

const PackageFormModal: React.FC<PackageFormModalProps> = ({
  onClose,
  onSubmit,
}) => {
  const { t } = useTranslation(["subscriptions", "common"]);
  const [formData, setFormData] = useState<PackageFormState>(emptyPackageForm);
  const [saving, setSaving] = useState(false);
  const durationDays = useMemo(
    () => daysFromUnit(formData.amount, formData.unit),
    [formData.amount, formData.unit],
  );
  const split = splitDuration(durationDays);
  const canCreate = Boolean(formData.name.trim() && formData.price.trim());

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!canCreate) return;
    setSaving(true);
    try {
      const saved = await onSubmit({
        name: formData.name.trim(),
        category: formData.category,
        durationDays,
        price: parsePackagePrice(formData.price),
      });
      if (saved) onClose();
    } finally {
      setSaving(false);
    }
  };

  return (
    <Modal
      title={t("form.newTitle")}
      onClose={onClose}
      closeDisabled={saving}
      onSubmit={handleSubmit}
      className="km-plan-modal"
      footer={
        <>
          <button
            type="button"
            className="btn btn-outline-secondary"
            disabled={saving}
            onClick={onClose}
          >
            {t("common:actions.cancel")}
          </button>
          <button type="submit" className="btn btn-primary" disabled={saving || !canCreate}>
            {saving ? t("common:actions.saving") : t("common:actions.create")}
          </button>
        </>
      }
    >
      <p className="km-plan-modal__lead">{t("form.createHint")}</p>

      <label className="km-plan-modal__field">
        <span>{t("fields.name")}</span>
        <input
          type="text"
          value={formData.name}
          onChange={(e) => setFormData({ ...formData, name: e.target.value })}
          placeholder={t("fields.namePlaceholder")}
          required
          disabled={saving}
        />
      </label>

      <div className="km-plan-modal__field">
        <span id="package-category-label">{t("fields.category")}</span>
        <div className="km-plan-modal__pills" role="radiogroup" aria-labelledby="package-category-label">
          {CATEGORIES.map((category) => (
            <button
              key={category}
              type="button"
              role="radio"
              aria-checked={formData.category === category}
              className={`km-plan-modal__pill${formData.category === category ? " is-active" : ""}`}
              disabled={saving}
              onClick={() => setFormData({ ...formData, category })}
            >
              {t(`common:status.${category}`)}
            </button>
          ))}
        </div>
      </div>

      <div className="km-plan-modal__row">
        <label className="km-plan-modal__field">
          <span>{t("fields.durationAmount")}</span>
          <input
            type="number"
            min={1}
            max={maxAmountForUnit(formData.unit)}
            step={1}
            value={formData.amount}
            onChange={(e) =>
              setFormData({
                ...formData,
                amount: Math.min(
                  maxAmountForUnit(formData.unit),
                  Math.max(1, Number.parseInt(e.target.value, 10) || 1),
                ),
              })
            }
            required
            disabled={saving}
          />
        </label>
        <label className="km-plan-modal__field">
          <span>{t("fields.durationUnit")}</span>
          <select
            value={formData.unit}
            onChange={(e) => {
              const unit = e.target.value as DurationUnit;
              setFormData({
                ...formData,
                unit,
                amount: Math.min(formData.amount, maxAmountForUnit(unit)),
              });
            }}
            disabled={saving}
          >
            <option value="day">{t("units.day_other")}</option>
            <option value="week">{t("units.week_other")}</option>
            <option value="month">{t("units.month_other")}</option>
            <option value="year">{t("units.year_other")}</option>
          </select>
        </label>
        <label className="km-plan-modal__field">
          <span>{t("fields.price")}</span>
          <input
            type="number"
            min={0}
            step="0.01"
            value={formData.price}
            onChange={(e) => setFormData({ ...formData, price: e.target.value })}
            required
            disabled={saving}
          />
        </label>
      </div>

      <div className="km-plan-modal__preview">
        <div className="km-plan-modal__preview-rate">
          <span>€{formData.price.trim() ? parsePackagePrice(formData.price) : "—"}</span>
          <small>
            {split.amount} {t(`units.${split.unit}_${split.amount === 1 ? "one" : "other"}`)}
          </small>
        </div>
        <div>
          <strong>{formData.name.trim() || t("form.previewName")}</strong>
          <p>{t("fields.durationDays", { count: durationDays })}</p>
        </div>
      </div>
    </Modal>
  );
};

export default PackageFormModal;
