import React, { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { FormActions, Modal } from "@/shared/ui";
import { daysFromUnit, splitDuration } from "../lib/duration";
import type { DurationUnit, Package, PackageInput } from "../types";

const emptyForm = {
  name: "",
  category: "subscription" as const,
  amount: 1,
  unit: "month" as DurationUnit,
  price: "",
};

const toForm = (pkg: Package) => {
  const split = splitDuration(pkg.durationDays);
  return {
    name: pkg.name,
    category: pkg.category,
    amount: split.amount,
    unit: split.unit,
    price: pkg.price ? String(pkg.price) : "",
  };
};

const parsePrice = (value: string): number => {
  const normalised = value.replace(",", ".").replace(/[^\d.]/g, "");
  const amount = Number.parseFloat(normalised);
  return Number.isFinite(amount) && amount >= 0 ? Math.round(amount * 100) / 100 : 0;
};

interface PackageFormModalProps {
  pkg: Package | null;
  onClose: () => void;
  /** Resolves to true when saved, so the modal can close. */
  onSubmit: (payload: PackageInput) => Promise<boolean>;
}

const PackageFormModal: React.FC<PackageFormModalProps> = ({
  pkg,
  onClose,
  onSubmit,
}) => {
  const { t } = useTranslation(["subscriptions", "common"]);
  const [formData, setFormData] = useState(pkg ? toForm(pkg) : emptyForm);
  const [saving, setSaving] = useState(false);
  const durationDays = useMemo(
    () => daysFromUnit(formData.amount, formData.unit),
    [formData.amount, formData.unit],
  );

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);
    try {
      const saved = await onSubmit({
        name: formData.name.trim(),
        category: formData.category,
        durationDays,
        price: parsePrice(formData.price),
      });
      if (saved) onClose();
    } finally {
      setSaving(false);
    }
  };

  return (
    <Modal
      title={pkg ? t("form.editTitle") : t("form.newTitle")}
      onClose={onClose}
      closeDisabled={saving}
      onSubmit={handleSubmit}
      footer={
        <FormActions saving={saving} isEdit={Boolean(pkg)} onCancel={onClose} />
      }
    >
      <p className="text-muted small mb-3">{t("form.hint")}</p>
      <div className="mb-3">
        <label className="form-label" htmlFor="package-name">
          {t("fields.name")}
        </label>
        <input
          id="package-name"
          type="text"
          className="form-control"
          value={formData.name}
          onChange={(e) => setFormData((prev) => ({ ...prev, name: e.target.value }))}
          placeholder={t("fields.namePlaceholder")}
          required
        />
      </div>
      <div className="mb-3">
        <label className="form-label" htmlFor="package-category">
          {t("fields.category")}
        </label>
        <select
          id="package-category"
          className="form-select"
          value={formData.category}
          onChange={(e) =>
            setFormData((prev) => ({
              ...prev,
              category: e.target.value as Package["category"],
            }))
          }
          required
        >
          <option value="subscription">{t("common:status.subscription")}</option>
          <option value="hourly">{t("common:status.hourly")}</option>
          <option value="kids">{t("common:status.kids")}</option>
        </select>
      </div>
      <div className="row g-2 mb-2">
        <div className="col-5">
          <label className="form-label" htmlFor="package-duration-amount">
            {t("fields.durationAmount")}
          </label>
          <input
            id="package-duration-amount"
            type="number"
            min={1}
            max={365}
            className="form-control"
            value={formData.amount}
            onChange={(e) =>
              setFormData((prev) => ({
                ...prev,
                amount: Math.max(1, Number(e.target.value) || 1),
              }))
            }
            required
          />
        </div>
        <div className="col-7">
          <label className="form-label" htmlFor="package-duration-unit">
            {t("fields.durationUnit")}
          </label>
          <select
            id="package-duration-unit"
            className="form-select"
            value={formData.unit}
            onChange={(e) =>
              setFormData((prev) => ({
                ...prev,
                unit: e.target.value as DurationUnit,
              }))
            }
          >
            <option value="day">{t("units.day_other")}</option>
            <option value="week">{t("units.week_other")}</option>
            <option value="month">{t("units.month_other")}</option>
            <option value="year">{t("units.year_other")}</option>
          </select>
        </div>
      </div>
      <p className="text-muted small mb-3">{t("fields.durationPreview", { count: durationDays })}</p>
      <div className="mb-0">
        <label className="form-label" htmlFor="package-price">
          {t("fields.price")}
        </label>
        <input
          id="package-price"
          type="text"
          inputMode="decimal"
          className="form-control"
          value={formData.price}
          onChange={(e) => setFormData((prev) => ({ ...prev, price: e.target.value }))}
          required
        />
      </div>
    </Modal>
  );
};

export default PackageFormModal;
