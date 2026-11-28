import { useEffect, useRef, type RefObject } from "react";

/** A pause longer than this closes the previous scan. */
const SCAN_IDLE_MS = 2000;
/** Wedge scanners finish in a burst. Submit if Enter never arrives. */
const SCAN_END_MS = 120;

const isFormField = (el: HTMLElement | null): boolean =>
  !!el &&
  (el.tagName === "INPUT" ||
    el.tagName === "TEXTAREA" ||
    el.tagName === "SELECT" ||
    el.isContentEditable);

/**
 * Listens for USB "keyboard wedge" scanners: they type the code quickly and end with Enter.
 * Keys typed into any form field other than `captureInputRef` are ignored.
 */
export function useKeyboardScanner(
  captureInputRef: RefObject<HTMLInputElement | null>,
  onScan: (data: string) => void,
  onEmptyScan?: () => void,
) {
  const bufferRef = useRef("");
  const timeoutRef = useRef<number | null>(null);
  const lastKeyTimeRef = useRef(0);
  const onScanRef = useRef(onScan);
  const onEmptyScanRef = useRef(onEmptyScan);
  onScanRef.current = onScan;
  onEmptyScanRef.current = onEmptyScan;

  useEffect(() => {
    const clearPending = () => {
      if (timeoutRef.current !== null) {
        clearTimeout(timeoutRef.current);
        timeoutRef.current = null;
      }
    };

    let lastSubmitted = "";
    let lastSubmittedAt = 0;

    const readPayload = (): string => {
      const typed = bufferRef.current;
      const field = captureInputRef.current?.value ?? "";
      // Fast scanners often insert the whole code into the field while only
      // some keydown events reach the listener. The field has the full text.
      return (field.length > typed.length ? field : typed).trim();
    };

    const finish = () => {
      clearPending();
      const data = readPayload();
      bufferRef.current = "";
      if (captureInputRef.current) captureInputRef.current.value = "";
      if (!data) {
        onEmptyScanRef.current?.();
        return;
      }
      const now = Date.now();
      if (data === lastSubmitted && now - lastSubmittedAt < 1500) return;
      lastSubmitted = data;
      lastSubmittedAt = now;
      onScanRef.current(data);
    };

    const armEnd = () => {
      clearPending();
      // A single stray key must not check somebody in. Scanners send the
      // whole code, then either Enter or a short pause.
      if (readPayload().length < 2) return;
      timeoutRef.current = window.setTimeout(finish, SCAN_END_MS);
    };

    const handleKeyDown = (e: KeyboardEvent) => {
      const target = e.target as HTMLElement | null;
      if (target !== captureInputRef.current && isFormField(target)) return;

      if (
        e.key === "Enter" ||
        e.code === "Enter" ||
        e.code === "NumpadEnter" ||
        e.key === "Tab"
      ) {
        e.preventDefault();
        e.stopPropagation();
        finish();
        return;
      }

      if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
        const now = Date.now();
        if (now - lastKeyTimeRef.current > SCAN_IDLE_MS) bufferRef.current = "";
        lastKeyTimeRef.current = now;
        bufferRef.current += e.key;
        armEnd();
      }
    };

    const handleInput = () => {
      const value = captureInputRef.current?.value ?? "";
      if (value.length < 2) return;
      armEnd();
    };

    const input = captureInputRef.current;
    input?.addEventListener("input", handleInput);
    window.addEventListener("keydown", handleKeyDown);
    return () => {
      input?.removeEventListener("input", handleInput);
      window.removeEventListener("keydown", handleKeyDown);
      clearPending();
    };
  }, [captureInputRef]);
}
