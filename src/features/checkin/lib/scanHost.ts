/**
 * A reception computer with a USB wedge scanner. Phones and tablets stay out
 * so the on-screen keyboard does not open. A touch PC with a mouse still counts.
 */
export function isDesktopScannerHost(): boolean {
  if (typeof window === "undefined") return false;
  const finePointer = window.matchMedia("(pointer: fine)").matches;
  const hover = window.matchMedia("(hover: hover)").matches;
  return finePointer || hover;
}
