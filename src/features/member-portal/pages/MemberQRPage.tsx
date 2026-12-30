import React, { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { CircleAlert, Clock3, QrCode, RefreshCw } from "lucide-react";
import { QRCodeSVG } from "qrcode.react";
import { StatusBadge } from "@/shared/ui";
import MemberWait from "../components/MemberWait";
import { surnameFirst } from "@/shared/lib/personName";
import { fetchEntryQr } from "../api";
import { useMemberSession } from "../session/useMemberSession";
import { MemberPageTitle } from "../components/MemberHeading";
import { useScreenWakeLock } from "../hooks/useScreenWakeLock";

/** Refresh this many seconds before the token expires, while the page stays open. */
const REFRESH_LEAD_SECONDS = 15;
/** Intrinsic QR size; CSS scales it to the card so modules stay large on phones. */
const QR_SIZE = 512;

const MemberQRPage: React.FC = () => {
  const { t } = useTranslation("memberPortal");
  const { member } = useMemberSession();
  const pending = Boolean(member?.awaitingApproval);
  const canEnter =
    !pending && (member?.status === "active" || member?.status === "expiring_soon");
  const [token, setToken] = useState<string | null>(null);
  const [secondsLeft, setSecondsLeft] = useState<number | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useScreenWakeLock(Boolean(member && canEnter));

  useEffect(() => {
    if (!member || !canEnter) {
      setLoading(false);
      setToken(null);
      return undefined;
    }

    let stopped = false;
    let inFlight = false;
    let expiresAt = 0;
    let nextPullAt = 0;

    const pull = async () => {
      if (inFlight || Date.now() < nextPullAt) return;
      inFlight = true;
      try {
        const next = await fetchEntryQr();
        if (stopped) return;
        setToken(next.token);
        expiresAt = next.expiresAt;
        nextPullAt = next.expiresAt - REFRESH_LEAD_SECONDS * 1000;
        setSecondsLeft(Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000)));
        setError(null);
      } catch {
        if (stopped) return;
        nextPullAt = Date.now() + 5000;
        setError(t("qr.unavailable"));
      } finally {
        inFlight = false;
        if (!stopped) setLoading(false);
      }
    };

    const tick = () => {
      if (expiresAt) {
        setSecondsLeft(Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000)));
      }
      if (Date.now() >= nextPullAt) void pull();
    };

    const onVisible = () => {
      if (document.visibilityState !== "visible") return;
      // Keep the same drawing on screen while it is still a valid door pass.
      // Unlocking the phone at the scanner must not swap the QR mid-read.
      if (expiresAt && Date.now() < expiresAt) return;
      nextPullAt = 0;
      void pull();
    };

    void pull();
    const timer = window.setInterval(tick, 1000);
    document.addEventListener("visibilitychange", onVisible);

    return () => {
      stopped = true;
      window.clearInterval(timer);
      document.removeEventListener("visibilitychange", onVisible);
    };
  }, [member, canEnter, t]);

  if (!member) return <MemberWait />;

  return (
    <div className={`mp-qr-page${canEnter ? " mp-qr-page--ready" : ""}`}>
      <MemberPageTitle icon={QrCode}>{t("qr.title")}</MemberPageTitle>
      <p className="mp-page-sub">{t("qr.subtitle")}</p>
      {!canEnter && (
        <div className={`mp-card mt-3 ${pending ? "mp-card--pending" : "mp-card--danger"}`}>
          <p className="mb-0 text-muted mp-text-sm d-flex align-items-start gap-2">
            <CircleAlert size={16} className="flex-shrink-0 mt-1" />
            {pending ? t("qr.pending") : t("qr.noPackage")}
          </p>
        </div>
      )}

      {canEnter && (
        <div className="mp-qr-wrap">
          <div className="mp-qr-meta">
            <div className="mp-qr-name">{surnameFirst(member.name)}</div>
            {secondsLeft !== null && token && (
              <div className="mp-qr-timer d-inline-flex align-items-center gap-1">
                <Clock3 size={13} />
                {t("qr.refreshesIn", { seconds: secondsLeft })}
              </div>
            )}
            <p className="mp-qr-hint">{t("qr.brightnessHint")}</p>
            <div className="mt-2">
              <StatusBadge status={member.status} />
            </div>
          </div>

          {loading && !token ? (
            <MemberWait label={t("qr.loading")} />
          ) : token ? (
            <div className="mp-qr-code">
              <QRCodeSVG
                value={token}
                size={QR_SIZE}
                level="M"
                includeMargin
                bgColor="#FFFFFF"
                fgColor="#000000"
                title={t("qr.title")}
              />
            </div>
          ) : null}
        </div>
      )}

      {canEnter && error && (
        <div className="mp-card mp-card--danger mt-3">
          <p className="mb-2 text-muted mp-text-sm d-flex align-items-start gap-2">
            <CircleAlert size={16} className="flex-shrink-0 mt-1" />
            {error}
          </p>
          <button
            type="button"
            className="mp-btn mp-btn-primary"
            onClick={() => window.location.reload()}
          >
            <RefreshCw size={16} />
            {t("qr.retry")}
          </button>
        </div>
      )}

      {/* Physical cards are paused.
      {member.card_lost && (
        <div className="mp-card mp-card--danger mt-3">
          <StatusBadge status="card_lost" />
          <p className="mb-0 mt-2 text-muted mp-text-sm">{t("qr.cardLost")}</p>
        </div>
      )}
      */}
    </div>
  );
};

export default MemberQRPage;
