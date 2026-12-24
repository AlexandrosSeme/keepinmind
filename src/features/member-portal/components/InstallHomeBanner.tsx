import { useTranslation } from "react-i18next";
import { Download, X } from "lucide-react";
import { dismissInstallBanner } from "../pwa/installPrompt";
import { useInstallOffer } from "../pwa/useInstallOffer";
import InstallAppButton from "./InstallAppButton";

/** Quiet first-run prompt on the member home screen. */
const InstallHomeBanner: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { bannerVisible } = useInstallOffer();

  if (!bannerVisible) return null;

  return (
    <div className="mp-card mp-install-banner">
      <button
        type="button"
        className="mp-install-close mp-install-banner__close"
        aria-label={t("install.later")}
        onClick={() => dismissInstallBanner()}
      >
        <X size={16} />
      </button>
      <p className="mp-install-banner__text">
        <Download size={16} aria-hidden="true" />
        {t("install.banner")}
      </p>
      <InstallAppButton />
    </div>
  );
};

export default InstallHomeBanner;
