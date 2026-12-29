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
  copyPortalLink,
  installBrowser,
  installPath,
  iosMajorVersion,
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

/** Step-by-step home-screen install for the browser that is open now. */
const InstallGuide: React.FC<{ compact?: boolean }> = ({ compact = false }) => {
  const { t } = useTranslation("memberPortal");
  const [copied, setCopied] = useState(false);
  const [copyFailed, setCopyFailed] = useState(false);
  const browser = installBrowser();
  const path = installPath();
  const version = iosMajorVersion();

  const steps = useMemo<Step[]>(() => {
    if (path === "open-icon") {
      return [{ icon: "done", text: t("install.openAgain") }];
    }
    if (browser === "in-app" || path === "switch-browser") {
      return [
        {
          icon: "safari",
          text:
            browser === "in-app"
              ? t("install.inApp.body")
              : t("install.ios.useSafari"),
        },
        { icon: "done", text: t("install.openAgain") },
      ];
    }
    if (browser === "ios-chrome" || browser === "ios-edge" || browser === "ios-firefox" || browser === "ios-other") {
      const share =
        browser === "ios-firefox"
          ? t("install.ios.firefoxShare")
          : browser === "ios-edge"
            ? t("install.ios.edgeShare")
            : t("install.ios.chromeShare");
      const next: Step[] = [
        { icon: "share", text: share },
        { icon: "add", text: t("install.ios.add") },
      ];
      if (version == null || version >= 26) {
        next.push({ icon: "done", text: t("install.ios.webApp") });
      }
      next.push({ icon: "done", text: t("install.openAgain") });
      return next;
    }
    if (browser === "ios-safari") {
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
    }
    if (browser === "android-firefox") {
      return [
        { icon: "more", text: t("install.android.firefoxMenu") },
        { icon: "add", text: t("install.android.firefoxInstall") },
        { icon: "done", text: t("install.android.confirm") },
        { icon: "done", text: t("install.openAgain") },
      ];
    }
    if (browser === "android-samsung") {
      return [
        { icon: "menu", text: t("install.android.samsungMenu") },
        { icon: "add", text: t("install.android.samsungInstall") },
        { icon: "done", text: t("install.android.confirm") },
        { icon: "done", text: t("install.openAgain") },
      ];
    }
    if (browser === "android-chrome" || browser === "android-edge") {
      return [
        { icon: "more", text: t("install.android.chromeMenu") },
        { icon: "add", text: t("install.android.chromeInstall") },
        { icon: "done", text: t("install.android.confirm") },
        { icon: "done", text: t("install.openAgain") },
      ];
    }
    return [
      { icon: "more", text: t("install.android.otherMenu") },
      { icon: "add", text: t("install.android.otherInstall") },
      { icon: "done", text: t("install.android.confirm") },
      { icon: "done", text: t("install.openAgain") },
    ];
  }, [browser, path, t, version]);

  const title =
    browser === "in-app" || path === "switch-browser"
      ? t("install.inApp.title")
      : browser.startsWith("ios-")
        ? t("install.ios.title")
        : t("install.manual.title");

  const copyLink = async () => {
    setCopyFailed(false);
    const ok = await copyPortalLink();
    setCopied(ok);
    setCopyFailed(!ok);
  };

  const needsCopy = browser === "in-app" || path === "switch-browser";
  const safari = browser === "ios-safari";

  return (
    <div className={compact ? "mp-install-guide is-compact" : "mp-install-guide"}>
      {!compact && <h2 className="mp-install-title">{title}</h2>}
      {!compact && safari && path === "ios-share" && (
        <p className="mp-install-lead">{t("install.ios.lead")}</p>
      )}
      <ol className="mp-install-visual">
        {steps.map((step, index) => (
          <li key={`${step.icon}-${step.text}`}>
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
      {safari && version != null && version >= 26 && path === "ios-share" && (
        <p className="mp-install-note">{t("install.ios.shareVisible")}</p>
      )}
      {safari && path === "ios-share" && (
        <p className="mp-install-note">{t("install.ios.missingAdd")}</p>
      )}
      {(browser === "android-firefox" || browser === "android-other" || browser === "android-edge") && (
        <p className="mp-install-note">{t("install.android.chromeBetter")}</p>
      )}
      {needsCopy && (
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
