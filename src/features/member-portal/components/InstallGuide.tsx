import { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import {
  Check,
  ChevronDown,
  Copy,
  Menu,
  MoreHorizontal,
  PlusSquare,
  Share,
  Smartphone,
} from "lucide-react";
import {
  installDevice,
  iosMajorVersion,
  isInAppBrowser,
  isIosSafari,
  portalInstallUrl,
} from "../pwa/installPrompt";

type Step = {
  icon: "safari" | "menu" | "more" | "share" | "expand" | "add" | "done";
  text: string;
};

const StepIcon = ({ icon }: { icon: Step["icon"] }) => {
  if (icon === "safari") return <Smartphone size={20} />;
  if (icon === "menu") return <Menu size={20} />;
  if (icon === "more") return <MoreHorizontal size={20} />;
  if (icon === "share") return <Share size={20} />;
  if (icon === "expand") return <ChevronDown size={20} />;
  if (icon === "add") return <PlusSquare size={20} />;
  return <Check size={20} />;
};

/** Step-by-step home-screen install, matching the Safari layout on this iPhone. */
const InstallGuide: React.FC<{ compact?: boolean }> = ({ compact = false }) => {
  const { t } = useTranslation("memberPortal");
  const [copied, setCopied] = useState(false);
  const [copyFailed, setCopyFailed] = useState(false);
  const inApp = isInAppBrowser();
  const ios = installDevice() === "ios";
  const safari = isIosSafari();
  const version = iosMajorVersion();

  const steps = useMemo<Step[]>(() => {
    if (inApp) {
      return [
        { icon: "safari", text: t("install.inApp.body") },
        { icon: "done", text: t("install.openAgain") },
      ];
    }
    if (ios && !safari) {
      return [
        { icon: "safari", text: t("install.ios.useSafari") },
        { icon: "done", text: t("install.openAgain") },
      ];
    }
    if (!ios) {
      return [
        { icon: "more", text: t("install.manual.step1") },
        { icon: "add", text: t("install.manual.step2") },
      ];
    }

    const next: Step[] = [];
    if (version != null && version >= 27) {
      next.push({ icon: "menu", text: t("install.ios.pageMenu") });
      next.push({ icon: "share", text: t("install.ios.share") });
    } else if (version != null && version >= 26) {
      next.push({ icon: "more", text: t("install.ios.more") });
      next.push({ icon: "share", text: t("install.ios.share") });
    } else {
      next.push({ icon: "share", text: t("install.ios.shareBar") });
    }
    if (version == null || version >= 26) {
      next.push({ icon: "expand", text: t("install.ios.viewMore") });
    }
    next.push({ icon: "add", text: t("install.ios.add") });
    if (version == null || version >= 26) {
      next.push({ icon: "done", text: t("install.ios.webApp") });
    }
    next.push({ icon: "done", text: t("install.openAgain") });
    return next;
  }, [inApp, ios, safari, t, version]);

  const title = inApp
    ? t("install.inApp.title")
    : ios
      ? t("install.ios.title")
      : t("install.manual.title");

  const copyLink = async () => {
    const url = portalInstallUrl();
    setCopyFailed(false);
    try {
      await navigator.clipboard.writeText(url);
      setCopied(true);
      return;
    } catch {
      // Fall through to the older copy path when the clipboard API is blocked.
    }
    const area = document.createElement("textarea");
    area.value = url;
    area.setAttribute("readonly", "");
    area.style.position = "fixed";
    area.style.left = "-9999px";
    document.body.appendChild(area);
    area.select();
    const ok = document.execCommand("copy");
    document.body.removeChild(area);
    setCopied(ok);
    setCopyFailed(!ok);
  };

  return (
    <div className={compact ? "mp-install-guide is-compact" : "mp-install-guide"}>
      {!compact && <h2 className="mp-install-title">{title}</h2>}
      {!compact && ios && safari && !inApp && (
        <p className="mp-install-lead">{t("install.ios.lead")}</p>
      )}
      <ol className="mp-install-visual">
        {steps.map((step, index) => (
          <li key={step.text}>
            <span className="mp-install-visual__num" aria-hidden="true">
              {index + 1}
            </span>
            <span className="mp-install-visual__icon" aria-hidden="true">
              <StepIcon icon={step.icon} />
            </span>
            <span>{step.text}</span>
          </li>
        ))}
      </ol>
      {ios && version != null && version >= 26 && safari && !inApp && (
        <p className="mp-install-note">{t("install.ios.shareVisible")}</p>
      )}
      {ios && safari && !inApp && (
        <p className="mp-install-note">{t("install.ios.missingAdd")}</p>
      )}
      {(inApp || (ios && !safari)) && (
        <>
          <p className="mp-install-url">{portalInstallUrl()}</p>
          <button type="button" className="mp-btn mp-btn-ghost mt-2" onClick={() => void copyLink()}>
            <Copy size={16} />
            {copied ? t("install.copied") : t("install.copy")}
          </button>
          {copyFailed && <p className="mp-install-note">{t("install.copyManual")}</p>}
        </>
      )}
    </div>
  );
};

export default InstallGuide;
