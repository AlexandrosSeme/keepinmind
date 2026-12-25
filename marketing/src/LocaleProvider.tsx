import { useEffect, useMemo, useState, type ReactNode } from "react";
import { LocaleContext, type Language } from "./locale";
import { el, type Copy } from "./locales/el";
import { en } from "./locales/en";

const STORAGE_KEY = "melos.marketing.lang";

const dictionaries: Record<Language, Copy> = { el, en };

function detectLanguage(): Language {
  const stored = localStorage.getItem(STORAGE_KEY);
  if (stored === "el" || stored === "en") return stored;
  return navigator.language.toLowerCase().startsWith("el") ? "el" : "en";
}

export function LocaleProvider({ children }: { children: ReactNode }) {
  const [language, setLanguageState] = useState<Language>(() => detectLanguage());
  const copy = dictionaries[language];

  useEffect(() => {
    document.documentElement.lang = language;
    document.title = copy.meta.title;
    const description = document.querySelector('meta[name="description"]');
    description?.setAttribute("content", copy.meta.description);
    localStorage.setItem(STORAGE_KEY, language);
  }, [copy, language]);

  const value = useMemo(
    () => ({
      language,
      copy,
      setLanguage: setLanguageState,
    }),
    [copy, language],
  );

  return <LocaleContext.Provider value={value}>{children}</LocaleContext.Provider>;
}
