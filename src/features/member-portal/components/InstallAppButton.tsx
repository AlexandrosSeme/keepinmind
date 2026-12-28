import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Copy, Download, X } from "lucide-react";
import {
  androidChromeIntentUrl,
  chromeInstallUrl,
  copyPortalLink,
  portalInstallUrl,
  promptInstall,
} from "../pwa/installPrompt";
import { useInstallOffer } from "../pwa/useInstallOffer";
import InstallCoach from "./InstallCoach";
import InstallGuide from "./InstallGuide";

type Variant = "block" | "chip";

const InstallAppButton: React.FC<{ variant?: Variant }> = ({
  variant = "block",
}) => {
  const { t } = useTranslation("memberPortal");
  const { visible, device, inApp, canPrompt } = useInstallOffer();
  const [coach, setCoach] = useState(false);
  const [escape, setEscape] = useState(false);
  const [copied, setCopied] = useState(false);
  const [manual, setManual] = useState(false);

  if (!visible) return null;

  const startInstall = async () => {
    if (inApp) {
      setEscape(true);
      return;
    }
    if (canPrompt) {
      await promptInstall();
      return;
    }
    if (device === "ios") {
      setCoach(true);
      return;
    }
    setManual(true);
  };

  const openOutside = () => {
    if (device === "ios") {
      window.location.href = chromeInstallUrl();
      return;
    }
    if (/Android/i.test(navigator.userAgent)) {
      window.location.href = androidChromeIntentUrl();
      return;
    }
    window.location.href = portalInstallUrl();
  };

  const copyLink = async () => {
    setCopied(await copyPortalLink());
  };

  return (
    <>
      <button
        type="button"
        className={
          variant === "chip"
            ? "mp-btn mp-install-chip"
            : "mp-btn mp-btn-install"
        }
        onClick={() => void startInstall()}
      >
        <Download size={16} />
        {t("install.button")}
      </button>

      {coach && <InstallCoach onClose={() => setCoach(false)} />}

      {escape && (
        <div className="mp-install-backdrop" onClick={() => setEscape(false)}>
          <div
            className="mp-install-sheet"
            role="dialog"
            aria-labelledby="mp-install-title"
            onClick={(event) => event.stopPropagation()}
          >
            <div className="mp-install-sheet-head">
              <h2 id="mp-install-title" className="mp-card-title mb-0">
                {t("install.inApp.title")}
              </h2>
              <button
                type="button"
                className="mp-install-close"
                aria-label={t("install.close")}
                onClick={() => setEscape(false)}
              >
                <X size={18} />
              </button>
            </div>
            <p className="mp-install-lead">{t("install.inApp.body")}</p>
            <button type="button" className="mp-btn mp-btn-install mt-2" onClick={openOutside}>
              {t("install.inApp.openBrowser")}
            </button>
            <p className="mp-install-url">{portalInstallUrl()}</p>
            <button type="button" className="mp-btn mp-btn-ghost mt-2" onClick={() => void copyLink()}>
              <Copy size={16} />
              {copied ? t("install.copied") : t("install.copy")}
            </button>
          </div>
        </div>
      )}

      {manual && (
        <div className="mp-install-backdrop" onClick={() => setManual(false)}>
          <div
            className="mp-install-sheet"
            role="dialog"
            aria-labelledby="mp-install-manual-title"
            onClick={(event) => event.stopPropagation()}
          >
            <div className="mp-install-sheet-head">
              <h2 id="mp-install-manual-title" className="mp-card-title mb-0">
                {t("install.manual.title")}
              </h2>
              <button
                type="button"
                className="mp-install-close"
                aria-label={t("install.close")}
                onClick={() => setManual(false)}
              >
                <X size={18} />
              </button>
            </div>
            <InstallGuide compact />
          </div>
        </div>
      )}
    </>
  );
};

export default InstallAppButton;
