import { useEffect, useState } from "react";
import {
  canNativeInstall,
  canOfferInstall,
  expectsNativePrompt,
  installBrowser,
  installDevice,
  installPath,
  isInAppBrowser,
  isInstallBannerDismissed,
  needsInstallGate,
  subscribeInstall,
  wasInstalled,
} from "./installPrompt";

const PROMPT_WAIT_MS = 2800;

/** Live install state for buttons, the home banner and the install-first gate. */
export function useInstallOffer() {
  const [, setTick] = useState(0);
  const [promptWaitDone, setPromptWaitDone] = useState(
    () => canNativeInstall() || !expectsNativePrompt(),
  );

  useEffect(() => {
    return subscribeInstall(() => setTick((value) => value + 1));
  }, []);

  useEffect(() => {
    if (canNativeInstall() || !expectsNativePrompt()) {
      setPromptWaitDone(true);
      return undefined;
    }
    setPromptWaitDone(false);
    const timer = window.setTimeout(() => setPromptWaitDone(true), PROMPT_WAIT_MS);
    return () => window.clearTimeout(timer);
  }, []);

  const canPrompt = canNativeInstall();

  return {
    visible: canOfferInstall(),
    bannerVisible: canOfferInstall() && !isInstallBannerDismissed(),
    gate: needsInstallGate(),
    device: installDevice(),
    browser: installBrowser(),
    path: installPath(),
    inApp: isInAppBrowser(),
    canPrompt,
    waitingForPrompt: expectsNativePrompt() && !canPrompt && !promptWaitDone,
    installed: wasInstalled(),
  };
}
