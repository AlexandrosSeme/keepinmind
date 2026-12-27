import type { LucideIcon } from "lucide-react";
import {
  Activity,
  Ban,
  CreditCard,
  Eye,
  Globe,
  Hash,
  History,
  Laptop,
  Lock,
  LogIn,
  MousePointerClick,
  ShieldAlert,
  Smartphone,
  Tablet,
  Timer,
  UserRound,
  Users,
} from "lucide-react";
import type { ReactNode } from "react";

const metricIcons: Record<string, LucideIcon> = {
  sessions: History,
  views: Eye,
  pageviews: Eye,
  people: Users,
  visitors: Users,
  accounts: Users,
  returning: Users,
  new: UserRound,
  per_session: Activity,
  duration: Timer,
  active: Timer,
  totaltime: Timer,
  success: LogIn,
  failed: ShieldAlert,
  rejected: Ban,
  locked: Lock,
  cards: CreditCard,
  pending: Smartphone,
  mobile: Smartphone,
  desktop: Laptop,
  tablet: Tablet,
  ips: Hash,
  paths: MousePointerClick,
  hosts: Globe,
  bounces: MousePointerClick,
};

export function MetricGrid({
  items,
}: {
  items: {
    key: string;
    value: ReactNode;
    label: string;
    icon?: LucideIcon;
  }[];
}) {
  return (
    <div className="metric-grid">
      {items.map(({ key, value, label, icon }) => {
        const Icon = icon ?? metricIcons[key] ?? Hash;
        return (
          <article key={key}>
            <Icon size={16} aria-hidden="true" />
            <strong>{value}</strong>
            <span>{label}</span>
          </article>
        );
      })}
    </div>
  );
}

export function MetricIcon({ name }: { name: string }) {
  const Icon = metricIcons[name] ?? Hash;
  return <Icon size={14} aria-hidden="true" />;
}

export function CardTitle({
  icon: Icon,
  children,
}: {
  icon: LucideIcon;
  children: ReactNode;
}) {
  return (
    <h3 className="card-title">
      <Icon size={15} aria-hidden="true" />
      <span>{children}</span>
    </h3>
  );
}
