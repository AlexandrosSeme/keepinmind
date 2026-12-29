/** Captured once, at module load, so React strict mode cannot miss the event. */

export interface BeforeInstallPromptEvent extends Event {
  prompt: () => Promise<void>;
  userChoice: Promise<{ outcome: "accepted" | "dismissed" }>;
}

interface NavigatorInstall {
  install?: (options?: { manifest?: string; manifestId?: string }) => Promise<unknown>;
}

const BANNER_KEY = "melos.install.bannerUntil";
const BROWSER_KEY = "melos.install.continueInBrowser";
const BANNER_DAYS = 7;

let deferred: BeforeInstallPromptEvent | null = null;
let installed = false;

const listeners = new Set<() => void>();

function notify() {
  listeners.forEach((listener) => listener());
}

if (typeof window !== "undefined") {
  window.addEventListener("beforeinstallprompt", (event) => {
    event.preventDefault();
    deferred = event as BeforeInstallPromptEvent;
    notify();
  });
  window.addEventListener("appinstalled", () => {
    installed = true;
    deferred = null;
    notify();
  });
}

export function subscribeInstall(listener: () => void) {
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
  };
}

export function getDeferredInstall() {
  return deferred;
}

export function wasInstalled() {
  return installed;
}

export function canNativeInstall() {
  if (deferred) return true;
  if (typeof navigator === "undefined") return false;
  if (isIosUa() || isInAppBrowser()) return false;
  return typeof (navigator as Navigator & NavigatorInstall).install === "function";
}

export function expectsNativePrompt() {
  const browser = installBrowser();
  return (
    browser === "android-chrome" ||
    browser === "android-samsung" ||
    browser === "desktop"
  );
}

export async function promptInstall() {
  const event = deferred;
  if (event) {
    deferred = null;
    notify();
    await event.prompt();
    const choice = await event.userChoice;
    if (choice.outcome === "accepted") {
      installed = true;
      notify();
      return true;
    }
    return false;
  }

  const install = (navigator as Navigator & NavigatorInstall).install;
  if (typeof install !== "function") return false;
  try {
    await install.call(navigator);
    installed = true;
    notify();
    return true;
  } catch {
    return false;
  }
}

export function isStandalone() {
  if (typeof window === "undefined") return false;
  const nav = navigator as Navigator & { standalone?: boolean };
  return (
    window.matchMedia("(display-mode: standalone)").matches ||
    window.matchMedia("(display-mode: fullscreen)").matches ||
    nav.standalone === true
  );
}

export type InstallDevice = "ios" | "mobile" | "desktop";

export type InstallBrowser =
  | "in-app"
  | "ios-safari"
  | "ios-chrome"
  | "ios-firefox"
  | "ios-edge"
  | "ios-other"
  | "android-chrome"
  | "android-samsung"
  | "android-firefox"
  | "android-edge"
  | "android-other"
  | "desktop";

export type InstallPath =
  | "prompt"
  | "ios-share"
  | "android-menu"
  | "switch-browser"
  | "open-icon"
  | "none";

function isIosUa() {
  if (typeof navigator === "undefined") return false;
  const ua = navigator.userAgent;
  return (
    /iPad|iPhone|iPod/.test(ua) ||
    (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1)
  );
}

export function installDevice(): InstallDevice {
  if (typeof navigator === "undefined") return "desktop";
  if (isIosUa()) return "ios";
  const ua = navigator.userAgent;
  const coarse = window.matchMedia("(pointer: coarse)").matches;
  if (/Android|webOS|BlackBerry|IEMobile|Opera Mini/i.test(ua) || coarse) {
    return "mobile";
  }
  return "desktop";
}

/** Major iOS version, including iPadOS desktop mode. */
export function iosMajorVersion(): number | null {
  if (!isIosUa()) return null;
  const ua = navigator.userAgent;
  const os = ua.match(/OS (\d+)[._]/);
  if (os) return Number(os[1]);
  const safari = ua.match(/Version\/(\d+)/);
  return safari ? Number(safari[1]) : null;
}

export function isIosSafari() {
  if (!isIosUa() || isInAppBrowser()) return false;
  const ua = navigator.userAgent;
  return !/CriOS|FxiOS|EdgiOS|OPiOS|DuckDuckGo/i.test(ua);
}

export function isIosChrome() {
  if (typeof navigator === "undefined") return false;
  return isIosUa() && /CriOS/i.test(navigator.userAgent);
}

export function isIosFirefox() {
  if (typeof navigator === "undefined") return false;
  return isIosUa() && /FxiOS/i.test(navigator.userAgent);
}

export function isIosEdge() {
  if (typeof navigator === "undefined") return false;
  return isIosUa() && /EdgiOS/i.test(navigator.userAgent);
}

export function installBrowser(): InstallBrowser {
  if (typeof navigator === "undefined") return "desktop";
  if (isInAppBrowser()) return "in-app";
  const ua = navigator.userAgent;
  if (isIosUa()) {
    if (/CriOS/i.test(ua)) return "ios-chrome";
    if (/FxiOS/i.test(ua)) return "ios-firefox";
    if (/EdgiOS/i.test(ua)) return "ios-edge";
    if (/OPiOS|DuckDuckGo/i.test(ua)) return "ios-other";
    return "ios-safari";
  }
  if (/Android/i.test(ua)) {
    if (/SamsungBrowser/i.test(ua)) return "android-samsung";
    if (/Firefox|FxiOS/i.test(ua)) return "android-firefox";
    if (/EdgA/i.test(ua)) return "android-edge";
    if (/Chrome|CriOS/i.test(ua) && !/OPR|Opera|EdgA|SamsungBrowser/i.test(ua)) {
      return "android-chrome";
    }
    return "android-other";
  }
  return "desktop";
}

/** iOS 16.4+ can add a home-screen web app from Chrome, Firefox and Edge. */
export function iosBrowserCanAddHomeScreen() {
  if (!isIosUa() || isInAppBrowser()) return false;
  if (isIosSafari()) return true;
  const version = iosMajorVersion();
  return version != null && version >= 17;
}

export function portalInstallUrl() {
  if (typeof window === "undefined") return "/member";
  return `${window.location.origin}/member`;
}

/** Where the coach arrow should point for this phone's browser chrome. */
export function installCoachAnchor():
  | "bottom-left"
  | "bottom-right"
  | "bottom-center"
  | "top-right" {
  if (typeof navigator === "undefined") return "bottom-center";
  const browser = installBrowser();
  if (
    browser === "ios-chrome" ||
    browser === "ios-firefox" ||
    browser === "ios-edge" ||
    browser === "ios-other" ||
    browser.startsWith("android-")
  ) {
    return "top-right";
  }
  const version = iosMajorVersion();
  if (version != null && version >= 27) return "bottom-left";
  if (version != null && version >= 26) return "bottom-right";
  return "bottom-center";
}

/** Instagram still opens Chrome links; Safari links are blocked there. */
export function chromeInstallUrl() {
  return portalInstallUrl().replace(/^https:\/\//, "googlechromes://").replace(/^http:\/\//, "googlechrome://");
}

export function safariInstallUrl() {
  return portalInstallUrl()
    .replace(/^https:\/\//, "x-safari-https://")
    .replace(/^http:\/\//, "x-safari-http://");
}

export function androidChromeIntentUrl() {
  const stripped = portalInstallUrl().replace(/^https?:\/\//, "");
  return `intent://${stripped}#Intent;scheme=https;package=com.android.chrome;end`;
}

export function preferredBrowserInstallUrl() {
  if (typeof navigator === "undefined") return portalInstallUrl();
  if (isIosUa()) return safariInstallUrl();
  if (/Android/i.test(navigator.userAgent)) return androidChromeIntentUrl();
  return portalInstallUrl();
}

export async function copyPortalLink() {
  const url = portalInstallUrl();
  try {
    await navigator.clipboard.writeText(url);
    return true;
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
  return ok;
}

/** Instagram, Viber, Messenger and similar in-app browsers cannot install a PWA. */
export function isInAppBrowser() {
  if (typeof navigator === "undefined") return false;
  const ua = navigator.userAgent;
  return (
    /FBAN|FBAV|Instagram|Line\/|Viber|WhatsApp|Messenger|Twitter|TikTok|Snapchat|MicroMessenger/i.test(
      ua,
    ) || /; wv\)/.test(ua)
  );
}

export function isInstallBannerDismissed() {
  if (typeof localStorage === "undefined") return false;
  return Number(localStorage.getItem(BANNER_KEY) || 0) > Date.now();
}

export function dismissInstallBanner() {
  localStorage.setItem(
    BANNER_KEY,
    String(Date.now() + BANNER_DAYS * 24 * 60 * 60 * 1000),
  );
  notify();
}

export function continuedInBrowser() {
  if (typeof sessionStorage === "undefined") return false;
  return sessionStorage.getItem(BROWSER_KEY) === "1";
}

export function continueInBrowser() {
  sessionStorage.setItem(BROWSER_KEY, "1");
  notify();
}

export function installPath(): InstallPath {
  if (isStandalone()) return "none";
  if (wasInstalled()) return "open-icon";
  if (isInAppBrowser()) return "switch-browser";
  if (canNativeInstall()) return "prompt";
  const browser = installBrowser();
  if (browser.startsWith("ios-")) {
    return iosBrowserCanAddHomeScreen() ? "ios-share" : "switch-browser";
  }
  if (browser.startsWith("android-") || installDevice() === "mobile") {
    return "android-menu";
  }
  return "none";
}

/** Phones must install first. Desktop and the installed app skip the gate. */
export function needsInstallGate() {
  if (isStandalone() || continuedInBrowser()) return false;
  return installDevice() !== "desktop";
}

export function canOfferInstall() {
  if (isStandalone()) return false;
  if (isInAppBrowser()) return true;
  if (installDevice() !== "desktop") return true;
  return getDeferredInstall() != null;
}
