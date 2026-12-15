import React, { useEffect, useId, useRef, useState } from "react";
import { useTranslation } from "react-i18next";
import {
  NATIONAL_LENGTH,
  PHONE_COUNTRIES,
  phoneCountry,
  splitPhone,
  storedPhone,
} from "@/shared/lib/phone";
import {
  AlbaniaFlag,
  BulgariaFlag,
  CyprusFlag,
  FranceFlag,
  GermanyFlag,
  GreekFlag,
  ItalyFlag,
  RomaniaFlag,
  UkFlag,
  UsFlag,
} from "./Flags";
import "./PhoneField.scss";

const FLAG: Record<string, React.FC<{ className?: string }>> = {
  GR: GreekFlag,
  CY: CyprusFlag,
  AL: AlbaniaFlag,
  BG: BulgariaFlag,
  RO: RomaniaFlag,
  DE: GermanyFlag,
  IT: ItalyFlag,
  GB: UkFlag,
  FR: FranceFlag,
  US: UsFlag,
};

const CountryFlag: React.FC<{ iso: string }> = ({ iso }) => {
  const Icon = FLAG[iso] ?? GreekFlag;
  return <Icon className="km-phone__flag" />;
};

interface PhoneFieldProps {
  id: string;
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
  required?: boolean;
  /** Portal login uses the member-portal field chrome. Staff forms use Bootstrap. */
  variant?: "portal" | "staff";
}

const PhoneField: React.FC<PhoneFieldProps> = ({
  id,
  value,
  onChange,
  placeholder = "69xxxxxxxx",
  required = false,
  variant = "staff",
}) => {
  const { i18n } = useTranslation();
  const listId = useId();
  const rootRef = useRef<HTMLDivElement>(null);
  const parsed = splitPhone(value);
  const [iso, setIso] = useState(parsed.iso);
  const [national, setNational] = useState(parsed.national);
  const [open, setOpen] = useState(false);
  const greek = i18n.resolvedLanguage?.startsWith("el") ?? true;
  const country = phoneCountry(iso);

  useEffect(() => {
    const next = splitPhone(value);
    setIso(next.iso);
    setNational(next.national);
  }, [value]);

  useEffect(() => {
    if (!open) return;
    const close = (event: MouseEvent) => {
      if (!rootRef.current?.contains(event.target as Node)) setOpen(false);
    };
    document.addEventListener("mousedown", close);
    return () => document.removeEventListener("mousedown", close);
  }, [open]);

  const emit = (nextIso: string, nextNational: string) => {
    setIso(nextIso);
    setNational(nextNational);
    onChange(storedPhone(nextIso, nextNational));
  };

  return (
    <div
      ref={rootRef}
      className={`km-phone ${variant === "portal" ? "km-phone--portal" : "km-phone--staff"}`}
    >
      <button
        type="button"
        className="km-phone__prefix"
        aria-haspopup="listbox"
        aria-expanded={open}
        aria-controls={listId}
        onClick={() => setOpen((current) => !current)}
      >
        <CountryFlag iso={country.iso} />
        <span>+{country.dial}</span>
      </button>
      {open && (
        <ul id={listId} className="km-phone__menu" role="listbox">
          {PHONE_COUNTRIES.map((item) => (
            <li key={item.iso} role="presentation">
              <button
                type="button"
                role="option"
                aria-selected={item.iso === iso}
                className={`km-phone__option ${item.iso === iso ? "is-active" : ""}`}
                onClick={() => {
                  emit(item.iso, national);
                  setOpen(false);
                }}
              >
                <CountryFlag iso={item.iso} />
                <span className="km-phone__name">{greek ? item.nameEl : item.nameEn}</span>
                <span className="km-phone__dial">+{item.dial}</span>
              </button>
            </li>
          ))}
        </ul>
      )}
      <input
        id={id}
        className={variant === "staff" ? "form-control" : undefined}
        inputMode="numeric"
        autoComplete="tel-national"
        placeholder={placeholder}
        maxLength={NATIONAL_LENGTH}
        pattern={`\\d{${NATIONAL_LENGTH}}`}
        title={placeholder}
        value={national}
        required={required}
        onChange={(event) => {
          const digits = event.target.value.replace(/\D/g, "").slice(0, NATIONAL_LENGTH);
          emit(iso, digits);
        }}
      />
    </div>
  );
};

export default PhoneField;
