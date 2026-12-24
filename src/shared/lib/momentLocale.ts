import moment from "moment";
import "moment/locale/el";
import "moment/locale/en-gb";
import i18n from "@/shared/i18n";

function applyMomentLocale(lng?: string) {
  moment.locale(lng === "en" || lng?.startsWith("en") ? "en-gb" : "el");
}

applyMomentLocale(i18n.resolvedLanguage);
i18n.on("languageChanged", applyMomentLocale);

export default moment;
export type { Moment } from "moment";
