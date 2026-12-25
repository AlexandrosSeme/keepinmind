import { CalendarDays, DoorOpen, Monitor } from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import { useCountUp } from "../hooks/useCountUp";
import { useLocale } from "../locale";
import { Icon } from "./Icon";

function Stat({ value, label }: { value: number; label: string }) {
  const shown = useCountUp(value);
  return (
    <div>
      <b>{shown}</b>
      <span>{label}</span>
    </div>
  );
}

const tabs = ["desk", "floor", "classes"] as const;
type Tab = (typeof tabs)[number];

const tabIcons = {
  desk: Monitor,
  floor: DoorOpen,
  classes: CalendarDays,
} as const;

export function LiveDesk() {
  const { copy } = useLocale();
  const [tab, setTab] = useState<Tab>("desk");
  const [paused, setPaused] = useState(false);
  const rows = copy.live[tab];

  useEffect(() => {
    if (paused) return;
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) return;

    const timer = window.setInterval(() => {
      setTab((current) => tabs[(tabs.indexOf(current) + 1) % tabs.length]);
    }, 3800);

    return () => window.clearInterval(timer);
  }, [paused]);

  const stats = useMemo(() => copy.live.stats, [copy.live.stats]);

  return (
    <aside
      className="live"
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
    >
      <div className="live-top">
        <span>{copy.live.title}</span>
        <span className="live-pill">
          <i />
          {copy.live.live}
        </span>
      </div>
      <div className="live-stats">
        {stats.map((stat) => (
          <Stat key={stat.label} value={stat.value} label={stat.label} />
        ))}
      </div>
      <div className="live-tabs" role="tablist">
        {tabs.map((item) => (
          <button
            key={item}
            type="button"
            role="tab"
            aria-selected={tab === item}
            className={tab === item ? "is-active" : undefined}
            onClick={() => {
              setPaused(true);
              setTab(item);
            }}
          >
            <Icon icon={tabIcons[item]} size={15} />
            {copy.live.tabs[item]}
          </button>
        ))}
      </div>
      <div className="live-rows" key={tab}>
        {rows.slice(0, 2).map((row) => (
          <div className="live-row" key={row.name}>
            <div>
              <strong>{row.name}</strong>
              <small>{row.detail}</small>
            </div>
            <span>{row.status}</span>
          </div>
        ))}
      </div>
    </aside>
  );
}
