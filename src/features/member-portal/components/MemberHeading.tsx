import type { LucideIcon } from "lucide-react";
import type { FC, ReactNode } from "react";

export const MemberPageTitle: FC<{
  icon: LucideIcon;
  children: ReactNode;
}> = ({ icon: Icon, children }) => (
  <h1 className="mp-page-title">
    <Icon size={22} aria-hidden="true" />
    <span>{children}</span>
  </h1>
);

export const MemberCardTitle: FC<{
  icon: LucideIcon;
  children: ReactNode;
  className?: string;
}> = ({ icon: Icon, children, className = "" }) => (
  <div className={`mp-card-title mp-icon-title ${className}`.trim()}>
    <Icon size={16} aria-hidden="true" />
    <span>{children}</span>
  </div>
);

export const MemberMetaLabel: FC<{
  icon: LucideIcon;
  children: ReactNode;
}> = ({ icon: Icon, children }) => (
  <div className="mp-stat-label mp-icon-label">
    <Icon size={12} aria-hidden="true" />
    <span>{children}</span>
  </div>
);
