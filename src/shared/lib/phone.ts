/** Keeps only the digits of a phone number. */
export function normalizePhone(phone: string): string {
  return phone.replace(/\D/g, "");
}

/** National number length. The prefix lives on the flag, not in these digits. */
export const NATIONAL_LENGTH = 10;

export interface PhoneCountry {
  iso: string;
  dial: string;
  nameEl: string;
  nameEn: string;
}

export const PHONE_COUNTRIES: PhoneCountry[] = [
  { iso: "GR", dial: "30", nameEl: "Ελλάδα", nameEn: "Greece" },
  { iso: "CY", dial: "357", nameEl: "Κύπρος", nameEn: "Cyprus" },
  { iso: "AL", dial: "355", nameEl: "Αλβανία", nameEn: "Albania" },
  { iso: "BG", dial: "359", nameEl: "Βουλγαρία", nameEn: "Bulgaria" },
  { iso: "RO", dial: "40", nameEl: "Ρουμανία", nameEn: "Romania" },
  { iso: "DE", dial: "49", nameEl: "Γερμανία", nameEn: "Germany" },
  { iso: "IT", dial: "39", nameEl: "Ιταλία", nameEn: "Italy" },
  { iso: "GB", dial: "44", nameEl: "Ηνωμένο Βασίλειο", nameEn: "United Kingdom" },
  { iso: "FR", dial: "33", nameEl: "Γαλλία", nameEn: "France" },
  { iso: "US", dial: "1", nameEl: "ΗΠΑ", nameEn: "United States" },
];

export const DEFAULT_PHONE_COUNTRY = PHONE_COUNTRIES[0];

const BY_DIAL = [...PHONE_COUNTRIES].sort((a, b) => b.dial.length - a.dial.length);

export function phoneCountry(iso: string | undefined): PhoneCountry {
  return PHONE_COUNTRIES.find((country) => country.iso === iso) ?? DEFAULT_PHONE_COUNTRY;
}

/** Splits a stored phone into a flag prefix and the 10-digit national number. */
export function splitPhone(phone: string | undefined): { iso: string; national: string } {
  const digits = normalizePhone(phone ?? "");
  if (!digits) return { iso: DEFAULT_PHONE_COUNTRY.iso, national: "" };

  const match = BY_DIAL.find(
    (country) =>
      digits.startsWith(country.dial) && digits.length === country.dial.length + NATIONAL_LENGTH,
  );
  if (match) {
    return { iso: match.iso, national: digits.slice(match.dial.length) };
  }
  if (digits.length <= NATIONAL_LENGTH) {
    return { iso: DEFAULT_PHONE_COUNTRY.iso, national: digits };
  }
  return { iso: DEFAULT_PHONE_COUNTRY.iso, national: digits.slice(-NATIONAL_LENGTH) };
}

/** Value saved and sent to the API. Greece stays 10 digits so +30 is never stored in the number. */
export function storedPhone(iso: string, national: string): string {
  const digits = normalizePhone(national).slice(0, NATIONAL_LENGTH);
  const country = phoneCountry(iso);
  if (!digits) return "";
  if (country.iso === DEFAULT_PHONE_COUNTRY.iso) return digits;
  return `${country.dial}${digits}`;
}

/** The 10 digits shown in lists and on the member card. */
export function nationalPhone(phone: string | undefined): string {
  return splitPhone(phone).national;
}
