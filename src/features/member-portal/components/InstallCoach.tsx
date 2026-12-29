import { createPortal } from "react-dom";
import { useTranslation } from "react-i18next";
import { ChevronDown, ChevronUp, X } from "lucide-react";
import {
  installBrowser,
  installCoachAnchor,
  iosMajorVersion,
} from "../pwa/installPrompt";

/** Points at the real browser control the member must tap to install. */
const InstallCoach: React.FC<{ onClose: () => void }> = ({ onClose }) => {
  const { t } = useTranslation("memberPortal");
  const anchor = installCoachAnchor();
  const version = iosMajorVersion();
  const browser = installBrowser();
  const pointingUp = anchor === "top-right";

  const hint =
    browser === "ios-chrome"
      ? t("install.coach.chrome")
      : browser === "ios-firefox"
        ? t("install.coach.firefox")
        : browser === "ios-edge" || browser === "ios-other"
          ? t("install.coach.edge")
          : browser.startsWith("android-")
            ? t("install.coach.android")
            : version != null && version >= 27
              ? t("install.coach.ios27")
              : version != null && version >= 26
                ? t("install.coach.ios26")
                : t("install.coach.iosShare");

  const then =
    browser.startsWith("android-")
      ? t("install.coach.thenInstall")
      : t("install.coach.thenAdd");

  return createPortal(
    <div className={`mp-install-coach is-${anchor}`} role="dialog" aria-labelledby="mp-install-coach-title">
      <button
        type="button"
        className="mp-install-coach__close"
        aria-label={t("install.close")}
        onClick={onClose}
      >
        <X size={18} />
      </button>
      <div className="mp-install-coach__card">
        <h2 id="mp-install-coach-title">{t("install.coach.title")}</h2>
        <p>{hint}</p>
        <p>{then}</p>
      </div>
      <div className="mp-install-coach__arrow" aria-hidden="true">
        {pointingUp ? <ChevronUp size={42} /> : <ChevronDown size={42} />}
        <span>{t("install.coach.tapHere")}</span>
      </div>
    </div>,
    document.body,
  );
};

export default InstallCoach;
