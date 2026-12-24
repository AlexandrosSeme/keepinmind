import { useEffect, useState } from "react";
import {
  canOfferInstall,
  getDeferredInstall,
  installDevice,
  isInAppBrowser,
  isInstallBannerDismissed,
  subscribeInstall,
} from "./installPrompt";

/** Live install state for buttons and the home banner. */
export function useInstallOffer() {
  const [, setTick] = useState(0);

  useEffect(() => {
    return subscribeInstall(() => setTick((value) => value + 1));
  }, []);

  return {
    visible: canOfferInstall(),
    bannerVisible: canOfferInstall() && !isInstallBannerDismissed(),
    device: installDevice(),
    inApp: isInAppBrowser(),
    canPrompt: getDeferredInstall() != null,
  };
}
