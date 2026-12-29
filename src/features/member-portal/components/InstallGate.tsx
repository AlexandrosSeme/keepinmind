import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Download } from "lucide-react";
import { LanguageSwitcher, MelosMark } from "@/shared/ui";
import {
  continueInBrowser,
  preferredBrowserInstallUrl,
  promptInstall,
} from "../pwa/installPrompt";
import { useInstallOffer } from "../pwa/useInstallOffer";
import InstallCoach from "./InstallCoach";

/** First screen on a phone browser: one Install button, then register from the icon. */
const InstallGate: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { device, browser, path, canPrompt, waitingForPrompt } = useInstallOffer();
  const [coach, setCoach] = useState(false);

  const startInstall = async () => {
    if (canPrompt || path === "prompt") {
      const installed = await promptInstall();
      if (!installed && path !== "prompt") setCoach(true);
      return;
    }
    if (
      path === "switch-browser" ||
      browser === "android-firefox" ||
      browser === "android-other" ||
      browser === "android-edge"
    ) {
      window.location.href = preferredBrowserInstallUrl();
      return;
    }
    setCoach(true);
  };

  const primaryLabel = waitingForPrompt
    ? t("install.gate.waiting")
    : path === "switch-browser"
      ? device === "ios"
        ? t("install.openSafari")
        : t("install.openChrome")
      : t("install.button");

  return (
    <div className="mp-login is-install">
      <div className="mp-login-card">
        <div className="mp-login-head">
          <LanguageSwitcher className="mp-lang mp-login-lang" />
          <div className="mp-join-brand">
            <div className="mp-brand-mark" aria-hidden="true">
              <MelosMark />
            </div>
            <div className="mp-join-brand__text">
              <div className="mp-join-brand__name">Melos</div>
              <div className="mp-join-brand__sub">Member</div>
            </div>
          </div>
        </div>

        {path === "open-icon" ? (
          <>
            <h1 className="mp-install-title">{t("install.gate.openIconTitle")}</h1>
            <p className="mp-install-lead">{t("install.gate.openIconLead")}</p>
          </>
        ) : (
          <>
            <h1 className="mp-install-title">{t("install.gate.title")}</h1>
            <p className="mp-install-lead">{t("install.gate.lead")}</p>
            <p className="mp-install-note">
              {canPrompt || path === "prompt"
                ? t("install.gate.promptLead")
                : path === "switch-browser"
                  ? t("install.inApp.body")
                  : browser === "android-firefox" ||
                      browser === "android-other" ||
                      browser === "android-edge"
                    ? t("install.gate.chromeLead")
                    : t("install.gate.afterTap")}
            </p>
            <button
              type="button"
              className="mp-btn mp-btn-install mt-2"
              disabled={waitingForPrompt}
              onClick={() => void startInstall()}
            >
              <Download size={16} />
              {primaryLabel}
            </button>
          </>
        )}

        <button
          type="button"
          className="mp-btn mp-btn-ghost mt-2"
          onClick={() => continueInBrowser()}
        >
          {t("install.gate.continueBrowser")}
        </button>
      </div>
      {coach && <InstallCoach onClose={() => setCoach(false)} />}
    </div>
  );
};

export default InstallGate;
