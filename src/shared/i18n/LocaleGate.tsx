import { useEffect, useState, type ReactNode } from "react";
import PageLoader from "@/shared/ui/PageLoader";

interface LocaleGateProps {
  load: () => Promise<void>;
  children: ReactNode;
  fallback?: ReactNode;
}

/** Blocks children until the requested translation namespaces are in memory. */
export default function LocaleGate({ load, children, fallback }: LocaleGateProps) {
  const [ready, setReady] = useState(false);

  useEffect(() => {
    let cancelled = false;
    void load().then(() => {
      if (!cancelled) setReady(true);
    });
    return () => {
      cancelled = true;
    };
  }, [load]);

  if (!ready) return fallback ?? <PageLoader />;
  return children;
}
