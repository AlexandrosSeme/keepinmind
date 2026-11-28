import { useRef, useState } from "react";
import { useCaptureFocus } from "../hooks/useCaptureFocus";
import { useKeyboardScanner } from "../hooks/useKeyboardScanner";
import { isDesktopScannerHost } from "../lib/scanHost";
import { publishUsbScan } from "../scanBus";
import "./GlobalQRScanner.scss";

/**
 * Captures the USB scanner while the member QR is the front window and hands
 * the text to the staff dashboard, which writes the entrance.
 */
const PortalUsbBridge: React.FC = () => {
  const inputRef = useRef<HTMLInputElement | null>(null);
  const [desktop] = useState(isDesktopScannerHost);
  const { focusIfIdle, refocusSoon, handleBlur } = useCaptureFocus(inputRef, desktop);

  useKeyboardScanner(
    inputRef,
    (data) => {
      publishUsbScan(data);
      refocusSoon();
    },
    () => setTimeout(focusIfIdle, 100),
  );

  if (!desktop) return null;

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
      tabIndex={-1}
      aria-hidden="true"
      onBlur={handleBlur}
    />
  );
};

export default PortalUsbBridge;
