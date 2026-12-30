import { useEffect } from "react";

/**
 * Keep the phone screen on while the entry QR is showing, so auto-dim
 * does not wash out the code at the door.
 */
export function useScreenWakeLock(enabled: boolean) {
  useEffect(() => {
    if (!enabled || !("wakeLock" in navigator)) return undefined;

    let sentinel: WakeLockSentinel | null = null;
    let stopped = false;

    const release = async () => {
      const current = sentinel;
      sentinel = null;
      if (!current) return;
      try {
        await current.release();
      } catch {
        // Already released by the browser.
      }
    };

    const request = async () => {
      if (stopped || document.visibilityState !== "visible") return;
      try {
        await release();
        const next = await navigator.wakeLock.request("screen");
        if (stopped || document.visibilityState !== "visible") {
          void next.release();
          return;
        }
        sentinel = next;
      } catch {
        // Unsupported, denied, or the page is already in the background.
      }
    };

    const onVisible = () => {
      if (document.visibilityState === "visible") void request();
    };

    void request();
    document.addEventListener("visibilitychange", onVisible);

    return () => {
      stopped = true;
      document.removeEventListener("visibilitychange", onVisible);
      void release();
    };
  }, [enabled]);
}
