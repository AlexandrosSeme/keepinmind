/** A laptop with a USB wedge scanner. Phones stay out so the keyboard does not pop open. */
export function isDesktopScannerHost(): boolean {
  if (typeof window === "undefined") return false;
  const coarse = window.matchMedia("(pointer: coarse)").matches;
  const touch = "ontouchstart" in window || navigator.maxTouchPoints > 0;
  return !coarse && !touch;
}
