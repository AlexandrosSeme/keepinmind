const CHANNEL = "km.usb-scans";

/**
 * The USB scanner types into whichever window is in front. When that window is
 * the member portal (the QR on screen), the staff dashboard never sees the
 * keys. The portal forwards the raw scan here, and the dashboard checks in.
 */
export function publishUsbScan(data: string): void {
  if (typeof BroadcastChannel === "undefined") return;
  const channel = new BroadcastChannel(CHANNEL);
  channel.postMessage(data);
  channel.close();
}

export function subscribeUsbScans(listener: (data: string) => void): () => void {
  if (typeof BroadcastChannel === "undefined") return () => undefined;
  const channel = new BroadcastChannel(CHANNEL);
  channel.onmessage = (event: MessageEvent) => {
    if (typeof event.data === "string" && event.data.trim()) listener(event.data);
  };
  return () => channel.close();
}
