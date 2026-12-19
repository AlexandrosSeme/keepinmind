import React, { type ReactNode } from "react";
import { useTranslation } from "react-i18next";

interface SettingsToggleProps {
  id: string;
  label: string;
  hint?: string;
  checked: boolean;
  onChange: (checked: boolean) => void;
  children?: ReactNode;
}

const SettingsToggle: React.FC<SettingsToggleProps> = ({
  id,
  label,
  hint,
  checked,
  onChange,
  children,
}) => {
  const { t } = useTranslation("settings");

  return (
    <div className="km-settings-toggle-block">
      <div className="km-settings-toggle">
        <div className="km-settings-toggle-copy">
          <label className="form-check-label fw-semibold" htmlFor={id}>
            {label}
          </label>
          {hint && <div className="text-muted small">{hint}</div>}
        </div>
        <div className="km-settings-toggle-control">
          <span className={`km-settings-status ${checked ? "is-on" : "is-off"}`}>
            {checked ? t("status.enabled") : t("status.disabled")}
          </span>
          <div className="form-check form-switch mb-0">
            <input
              className="form-check-input"
              type="checkbox"
              role="switch"
              id={id}
              checked={checked}
              aria-checked={checked}
              onChange={(e) => onChange(e.target.checked)}
            />
          </div>
        </div>
      </div>
      {checked && children ? <div className="km-settings-toggle-extra">{children}</div> : null}
    </div>
  );
};

export default SettingsToggle;
