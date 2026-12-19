import React, { type ReactNode } from "react";

interface SettingsCardProps {
  title: string;
  hint?: string;
  children: ReactNode;
}

const SettingsCard: React.FC<SettingsCardProps> = ({ title, hint, children }) => (
  <div className="col-12 col-lg-6">
    <div className="card border-0 shadow-sm h-100 km-settings-card">
      <div className="card-header border-0 py-3">
        <h5 className="card-title mb-0">{title}</h5>
        {hint && <p className="text-muted small mb-0 mt-1">{hint}</p>}
      </div>
      <div className="card-body">{children}</div>
    </div>
  </div>
);

export default SettingsCard;
