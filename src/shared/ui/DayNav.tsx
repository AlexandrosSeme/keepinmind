import React from "react";
import { ChevronLeft, ChevronRight } from "lucide-react";

interface DayNavProps {
  /** Days back from today. 0 is today. */
  offset: number;
  /** Furthest day the control can reach. */
  max: number;
  label: string;
  groupLabel: string;
  olderLabel: string;
  newerLabel: string;
  onChange: (offset: number) => void;
}

/** Steps one calendar day at a time, older to the left and back toward today on the right. */
const DayNav: React.FC<DayNavProps> = ({
  offset,
  max,
  label,
  groupLabel,
  olderLabel,
  newerLabel,
  onChange,
}) => (
  <div className="km-day-nav" role="group" aria-label={groupLabel}>
    <button
      type="button"
      className="km-day-nav__btn"
      aria-label={olderLabel}
      disabled={offset >= max}
      onClick={() => onChange(Math.min(max, offset + 1))}
    >
      <ChevronLeft size={16} />
    </button>
    <span className="km-day-nav__label">{label}</span>
    <button
      type="button"
      className="km-day-nav__btn"
      aria-label={newerLabel}
      disabled={offset === 0}
      onClick={() => onChange(Math.max(0, offset - 1))}
    >
      <ChevronRight size={16} />
    </button>
  </div>
);

export default DayNav;
