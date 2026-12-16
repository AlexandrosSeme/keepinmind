import React, { useEffect, useId, useRef, useState } from "react";
import { Calendar } from "lucide-react";
import { toGreekDate, toIsoDate } from "@/shared/lib/date";
import "./DateField.scss";

interface DateFieldProps {
  id?: string;
  /** `yyyy-mm-dd` when output is iso, `dd/MM/yyyy` when output is gr. */
  value: string;
  onChange: (value: string) => void;
  output?: "iso" | "gr";
  min?: string;
  max?: string;
  required?: boolean;
  disabled?: boolean;
  className?: string;
  placeholder?: string;
  "aria-label"?: string;
}

const mask = (digits: string): string => {
  const d = digits.slice(0, 8);
  if (d.length <= 2) return d;
  if (d.length <= 4) return `${d.slice(0, 2)}/${d.slice(2)}`;
  return `${d.slice(0, 2)}/${d.slice(2, 4)}/${d.slice(4)}`;
};

const shown = (value: string): string => {
  if (!value) return "";
  return toGreekDate(value) || value;
};

/** Date control that always displays and accepts `dd/MM/yyyy`. */
const DateField: React.FC<DateFieldProps> = ({
  id,
  value,
  onChange,
  output = "iso",
  min,
  max,
  required,
  disabled,
  className = "form-control",
  placeholder = "dd/MM/yyyy",
  "aria-label": ariaLabel,
}) => {
  const autoId = useId();
  const inputId = id ?? autoId;
  const pickerRef = useRef<HTMLInputElement>(null);
  const focused = useRef(false);
  const [text, setText] = useState(() => shown(value));

  useEffect(() => {
    if (!focused.current) setText(shown(value));
  }, [value]);

  const emit = (masked: string) => {
    if (!masked) {
      onChange("");
      return;
    }
    if (!/^\d{2}\/\d{2}\/\d{4}$/.test(masked)) return;
    const iso = toIsoDate(masked);
    if (!iso) return;
    if (min && iso < toIsoDate(min)) return;
    if (max && iso > toIsoDate(max)) return;
    onChange(output === "gr" ? masked : iso);
  };

  return (
    <div className="km-date">
      <input
        id={inputId}
        type="text"
        inputMode="numeric"
        autoComplete="off"
        className={className}
        placeholder={placeholder}
        aria-label={ariaLabel}
        value={text}
        required={required}
        disabled={disabled}
        onFocus={() => {
          focused.current = true;
        }}
        onBlur={() => {
          focused.current = false;
          const next = shown(value);
          setText(next);
        }}
        onChange={(event) => {
          const masked = mask(event.target.value.replace(/\D/g, ""));
          setText(masked);
          emit(masked);
        }}
      />
      <button
        type="button"
        className="km-date__button"
        tabIndex={-1}
        disabled={disabled}
        aria-label={placeholder}
        onClick={() => {
          const picker = pickerRef.current;
          if (!picker) return;
          if (typeof picker.showPicker === "function") picker.showPicker();
          else picker.focus();
        }}
      >
        <Calendar size={15} strokeWidth={2} />
      </button>
      <input
        ref={pickerRef}
        type="date"
        className="km-date__picker"
        aria-hidden="true"
        tabIndex={-1}
        value={toIsoDate(value)}
        min={min ? toIsoDate(min) : undefined}
        max={max ? toIsoDate(max) : undefined}
        disabled={disabled}
        onChange={(event) => {
          const iso = event.target.value;
          setText(shown(iso));
          onChange(output === "gr" ? toGreekDate(iso) : iso);
        }}
      />
    </div>
  );
};

export default DateField;
