import { createContext, useContext } from "react";
import type { Copy } from "./locales/el";

export type Language = "el" | "en";

export type LocaleContextValue = {
  language: Language;
  copy: Copy;
  setLanguage: (language: Language) => void;
};

export const LocaleContext = createContext<LocaleContextValue | null>(null);

export function useLocale() {
  const value = useContext(LocaleContext);
  if (!value) {
    throw new Error("useLocale must be used inside LocaleProvider");
  }
  return value;
}
