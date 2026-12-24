import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Copy } from "lucide-react";
import { formatDateTime } from "@/shared/lib/date";
import { hasPendingExtraPhone, hasPendingFirstPhone, type Member } from "../types";
import { resetMemberPortalPin } from "../api";
import MemberPortalDevices from "./MemberPortalDevices";

interface MemberPortalCardProps {
  member: Member;
  onChanged: (member: Member) => void;
}

const MemberPortalCard: React.FC<MemberPortalCardProps> = ({ member, onChanged }) => {
  const { t } = useTranslation("members");
  const [pinResetting, setPinResetting] = useState(false);
  const [pinResetMessage, setPinResetMessage] = useState<string | null>(null);
  const [copied, setCopied] = useState(false);
  const devices = member.portalDevices ?? [];
  const pendingCount = devices.filter((device) => device.status === "pending").length;
  const lastUsed = devices
    .map((device) => device.lastUsedAt)
    .filter((value): value is string => Boolean(value))
    .sort()
    .at(-1);
  const portalUrl = `${window.location.origin}/member`;
  const canSignIn = Boolean(member.phone.trim()) && Boolean(member.hasPortalPin) && pendingCount === 0;

  const handleResetPin = async () => {
    if (!window.confirm(t("details.resetPinConfirm", { name: member.name }))) return;
    setPinResetting(true);
    setPinResetMessage(null);
    const updated = await resetMemberPortalPin(member.id);
    setPinResetting(false);
    if (!updated) {
      setPinResetMessage(t("details.resetPinFailed"));
      return;
    }
    onChanged(updated);
    setPinResetMessage(t("details.resetPinDone"));
  };

  const copyPortalUrl = async () => {
    try {
      await navigator.clipboard.writeText(portalUrl);
      setCopied(true);
      window.setTimeout(() => setCopied(false), 1800);
    } catch {
      setCopied(false);
    }
  };

  return (
    <div className="km-member__portal-board">
      <section className="km-member__block km-member__portal-access">
        <h2>{t("details.portalAccess")}</h2>
        <dl className="km-member__portal-facts">
          <div>
            <dt>{t("details.portalLoginPhone")}</dt>
            <dd>{member.phone || "—"}</dd>
          </div>
          <div>
            <dt>{t("details.portalPinStatus")}</dt>
            <dd>{member.hasPortalPin ? t("details.pinSetShort") : t("details.pinMissingShort")}</dd>
          </div>
          <div>
            <dt>{t("details.portalReady")}</dt>
            <dd>
              {hasPendingExtraPhone(member)
                ? t("details.portalPendingExtra")
                : hasPendingFirstPhone(member)
                  ? t("details.portalPendingFirst")
                  : canSignIn
                    ? t("details.portalCanSignIn")
                    : t("details.portalNeedsPin")}
            </dd>
          </div>
          <div>
            <dt>{t("details.portalLastUsed")}</dt>
            <dd>{lastUsed ? formatDateTime(lastUsed) : t("details.portalNeverUsed")}</dd>
          </div>
        </dl>
        <div className="km-member__portal-actions">
          <button type="button" className="btn btn-outline-secondary btn-sm" onClick={() => void copyPortalUrl()}>
            <Copy size={14} />
            {copied ? t("details.portalCopied") : t("details.portalCopy")}
          </button>
          <button
            type="button"
            className="btn btn-outline-secondary btn-sm"
            disabled={pinResetting}
            onClick={() => void handleResetPin()}
          >
            {pinResetting ? "..." : t("details.resetPin")}
          </button>
        </div>
        {pinResetMessage && <p className="small mb-0">{pinResetMessage}</p>}
      </section>

      <section className="km-member__block km-member__portal-devices">
        <h2>{t("details.devicesTitle")}</h2>
        <MemberPortalDevices member={member} onChanged={onChanged} />
      </section>
    </div>
  );
};

export default MemberPortalCard;
