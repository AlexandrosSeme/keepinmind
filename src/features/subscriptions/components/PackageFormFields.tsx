import React, { useMemo } from "react";
import { useTranslation } from "react-i18next";
import { daysFromUnit, maxAmountForUnit } from "../lib/duration";
import type { PackageFormState } from "../lib/packageForm";
import type { DurationUnit, Package, PackageCategory } from "../types";

interface PackageFormFieldsProps {
  formData: PackageFormState;
  onChange: (next: PackageFormState) => void;
  idPrefix?: string;
  compact?: boolean;
}

const CATEGORIES: PackageCategory[] = ["subscription", "hourly", "kids"];

const PackageFormFields: React.FC<PackageFormFieldsProps> = ({
  formData,
  onChange,
  idPrefix = "package",
  compact = false,
}) => {
  const { t } = useTranslation(["subscriptions", "common"]);
  const durationDays = useMemo(
    () => daysFromUnit(formData.amount, formData.unit),
    [formData.amount, formData.unit],
  );

  return (
    <div className={compact ? "km-plan-form km-plan-form--compact" : "km-plan-form"}>
      {!compact && <p className="text-muted small mb-3">{t("form.hint")}</p>}
      <div className="mb-3">
        <label className="form-label" htmlFor={`${idPrefix}-name`}>
          {t("fields.name")}
        </label>
        <input
          id={`${idPrefix}-name`}
          type="text"
          className="form-control"
          value={formData.name}
          onChange={(e) => onChange({ ...formData, name: e.target.value })}
          placeholder={t("fields.namePlaceholder")}
          required
        />
      </div>

      {compact ? (
        <div className="km-plan-form__block">
          <span className="form-label" id={`${idPrefix}-category-label`}>
            {t("fields.category")}
          </span>
          <div
            className="km-plan-form__pills"
            role="radiogroup"
            aria-labelledby={`${idPrefix}-category-label`}
          >
            {CATEGORIES.map((category) => (
              <button
                key={category}
                type="button"
                role="radio"
                aria-checked={formData.category === category}
                className={`km-plan-form__pill${formData.category === category ? " is-active" : ""}`}
                onClick={() => onChange({ ...formData, category })}
              >
                {t(`common:status.${category}`)}
              </button>
            ))}
          </div>
        </div>
      ) : (
        <div className="mb-3">
          <label className="form-label" htmlFor={`${idPrefix}-category`}>
            {t("fields.category")}
          </label>
          <select
            id={`${idPrefix}-category`}
            className="form-select"
            value={formData.category}
            onChange={(e) =>
              onChange({
                ...formData,
                category: e.target.value as Package["category"],
              })
            }
            required
          >
            <option value="subscription">{t("common:status.subscription")}</option>
            <option value="hourly">{t("common:status.hourly")}</option>
            <option value="kids">{t("common:status.kids")}</option>
          </select>
        </div>
      )}

      {compact ? (
        <div className="km-plan-form__rate-row">
          <div>
            <label className="form-label" htmlFor={`${idPrefix}-duration-amount`}>
              {t("fields.durationAmount")}
            </label>
            <input
              id={`${idPrefix}-duration-amount`}
              type="number"
              min={1}
              max={maxAmountForUnit(formData.unit)}
              step={1}
              className="form-control"
              value={formData.amount}
              onChange={(e) =>
                onChange({
                  ...formData,
                  amount: Math.min(
                    maxAmountForUnit(formData.unit),
                    Math.max(1, Number.parseInt(e.target.value, 10) || 1),
                  ),
                })
              }
              required
            />
          </div>
          <div>
            <label className="form-label" htmlFor={`${idPrefix}-duration-unit`}>
              {t("fields.durationUnit")}
            </label>
            <select
              id={`${idPrefix}-duration-unit`}
              className="form-select"
              value={formData.unit}
              onChange={(e) => {
                const unit = e.target.value as DurationUnit;
                onChange({
                  ...formData,
                  unit,
                  amount: Math.min(formData.amount, maxAmountForUnit(unit)),
                });
              }}
            >
              <option value="day">{t("units.day_other")}</option>
              <option value="week">{t("units.week_other")}</option>
              <option value="month">{t("units.month_other")}</option>
              <option value="year">{t("units.year_other")}</option>
            </select>
          </div>
          <div>
            <label className="form-label" htmlFor={`${idPrefix}-price`}>
              {t("fields.price")}
            </label>
            <input
              id={`${idPrefix}-price`}
              type="number"
              min={0}
              step="0.01"
              className="form-control"
              value={formData.price}
              onChange={(e) => onChange({ ...formData, price: e.target.value })}
              required
            />
          </div>
        </div>
      ) : (
        <>
          <div className="row g-2 mb-2">
            <div className="col-5">
              <label className="form-label" htmlFor={`${idPrefix}-duration-amount`}>
                {t("fields.durationAmount")}
              </label>
              <input
                id={`${idPrefix}-duration-amount`}
                type="number"
                min={1}
                max={maxAmountForUnit(formData.unit)}
                step={1}
                className="form-control"
                value={formData.amount}
                onChange={(e) =>
                  onChange({
                    ...formData,
                    amount: Math.min(
                      maxAmountForUnit(formData.unit),
                      Math.max(1, Number.parseInt(e.target.value, 10) || 1),
                    ),
                  })
                }
                required
              />
            </div>
            <div className="col-7">
              <label className="form-label" htmlFor={`${idPrefix}-duration-unit`}>
                {t("fields.durationUnit")}
              </label>
              <select
                id={`${idPrefix}-duration-unit`}
                className="form-select"
                value={formData.unit}
                onChange={(e) => {
                  const unit = e.target.value as DurationUnit;
                  onChange({
                    ...formData,
                    unit,
                    amount: Math.min(formData.amount, maxAmountForUnit(unit)),
                  });
                }}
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
            <label className="form-label" htmlFor={`${idPrefix}-price`}>
              {t("fields.price")}
            </label>
            <input
              id={`${idPrefix}-price`}
              type="number"
              min={0}
              step="0.01"
              className="form-control"
              value={formData.price}
              onChange={(e) => onChange({ ...formData, price: e.target.value })}
              required
            />
          </div>
        </>
      )}

      {compact && (
        <p className="km-plan-form__preview">
          {t("fields.durationPreview", { count: durationDays })}
        </p>
      )}
    </div>
  );
};

export default PackageFormFields;
