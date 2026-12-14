import React, { useEffect, useRef, useState } from "react";
import { scanEntryCode } from "../api";
import { isDesktopScannerHost } from "../lib/scanHost";
import { subscribeUsbScans } from "../scanBus";
import { useKeyboardScanner } from "../hooks/useKeyboardScanner";
import { useCaptureFocus } from "../hooks/useCaptureFocus";
import "./GlobalQRScanner.scss";

/** Hidden, app-wide capture input that logs entrances from a USB scanner on any admin page. */
const GlobalQRScanner: React.FC = () => {
  const inputRef = useRef<HTMLInputElement | null>(null);
  const [desktopScanner] = useState(isDesktopScannerHost);
  const { focusIfIdle, refocusSoon, handleBlur } = useCaptureFocus(
    inputRef,
    desktopScanner,
  );

  const handleScan = async (data: string) => {
    try {
      await scanEntryCode(data);
    } catch {
      // Background scanner: failures surface in the entrance logs.
    } finally {
      refocusSoon();
    }
  };

  const handleScanRef = useRef(handleScan);
  handleScanRef.current = handleScan;

  useEffect(() => subscribeUsbScans((data) => void handleScanRef.current(data)), []);

  useKeyboardScanner(inputRef, handleScan, () => setTimeout(focusIfIdle, 100));

  return (
    <input
      ref={inputRef}
      data-scanner-capture=""
      className="km-global-scanner-input"
      type="text"
      inputMode="none"
      autoComplete="off"
      autoCorrect="off"
      autoCapitalize="off"
      spellCheck={false}
      readOnly={!desktopScanner}
      tabIndex={-1}
      aria-hidden="true"
      onBlur={handleBlur}
    />
  );
};

export default GlobalQRScanner;
