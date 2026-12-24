import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Download, PlusSquare, Share, X } from "lucide-react";
import { promptInstall } from "../pwa/installPrompt";
import { useInstallOffer } from "../pwa/useInstallOffer";

type Variant = "block" | "chip";

const InstallAppButton: React.FC<{ variant?: Variant }> = ({
  variant = "block",
}) => {
  const { t } = useTranslation("memberPortal");
  const { visible, device, inApp, canPrompt } = useInstallOffer();
  const [help, setHelp] = useState(false);

  if (!visible) return null;

  const openNative = async () => {
    if (canPrompt && !inApp) {
      await promptInstall();
      return;
    }
    setHelp(true);
  };

  const helpKind = inApp ? "inApp" : device === "ios" ? "ios" : "manual";

  return (
    <>
      <button
        type="button"
        className={
          variant === "chip"
            ? "mp-btn mp-install-chip"
            : "mp-btn mp-btn-install"
        }
        onClick={() => void openNative()}
      >
        {device === "ios" || inApp ? <Share size={16} /> : <Download size={16} />}
        {t("install.button")}
      </button>

      {help && (
        <div className="mp-install-backdrop" onClick={() => setHelp(false)}>
          <div
            className="mp-install-sheet"
            role="dialog"
            aria-labelledby="mp-install-title"
            onClick={(event) => event.stopPropagation()}
          >
            <div className="mp-install-sheet-head">
              <h2 id="mp-install-title" className="mp-card-title mb-0">
                {t(`install.${helpKind}.title`)}
              </h2>
              <button
                type="button"
                className="mp-install-close"
                aria-label={t("install.close")}
                onClick={() => setHelp(false)}
              >
                <X size={18} />
              </button>
            </div>

            {helpKind === "inApp" ? (
              <p className="mp-install-lead mb-0">{t("install.inApp.body")}</p>
            ) : (
              <ol className="mp-install-visual">
                <li>
                  <span className="mp-install-visual__icon" aria-hidden="true">
                    {helpKind === "ios" ? <Share size={20} /> : <Download size={20} />}
                  </span>
                  <span>{t(`install.${helpKind}.step1`)}</span>
                </li>
                <li>
                  <span className="mp-install-visual__icon" aria-hidden="true">
                    <PlusSquare size={20} />
                  </span>
                  <span>{t(`install.${helpKind}.step2`)}</span>
                </li>
              </ol>
            )}
          </div>
        </div>
      )}
    </>
  );
};

export default InstallAppButton;
