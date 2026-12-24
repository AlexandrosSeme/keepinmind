import i18n from "i18next";
import LanguageDetector from "i18next-browser-languagedetector";
import { initReactI18next } from "react-i18next";
import elCommon from "./locales/el/common";
import enCommon from "./locales/en/common";
import { LANGUAGES, type Language } from "./languages";

export { LANGUAGES, type Language };
export {
  ensureNamespaces,
  ensurePortalLocales,
  ensureQrLocales,
  ensureStaffLocales,
} from "./loadNamespaces";

const INTL_LOCALES: Record<Language, string> = { el: "el-GR", en: "en-GB" };

/** BCP-47 locale for `Intl` / `toLocale*String` matching the active language. */
export const intlLocale = (): string =>
  INTL_LOCALES[(i18n.resolvedLanguage as Language) ?? "el"] ?? "el-GR";

const syncDocument = (lng: string) => {
  document.documentElement.lang = lng;
};

i18n
  .use(LanguageDetector)
  .use(initReactI18next)
  .init({
    resources: {
      el: { common: elCommon },
      en: { common: enCommon },
    },
    partialBundledLanguages: true,
    fallbackLng: "el",
    supportedLngs: LANGUAGES,
    nonExplicitSupportedLngs: true,
    ns: ["common"],
    defaultNS: "common",
    interpolation: { escapeValue: false },
    detection: {
      order: ["localStorage", "navigator"],
      lookupLocalStorage: "km-lang",
      caches: ["localStorage"],
    },
  });

syncDocument(i18n.resolvedLanguage ?? "el");
i18n.on("languageChanged", syncDocument);

export default i18n;
