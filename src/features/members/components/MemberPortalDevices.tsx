import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { formatDateTime } from "@/shared/lib/date";
import type { Member, PortalDevice } from "../types";
import { approveMemberPortalDevice, rejectMemberPortalDevice } from "../api";

interface MemberPortalDevicesProps {
  member: Member;
  onChanged: (member: Member) => void;
}

const MemberPortalDevices: React.FC<MemberPortalDevicesProps> = ({ member, onChanged }) => {
  const { t } = useTranslation("members");
  const devices = member.portalDevices ?? [];
  const [busyId, setBusyId] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);

  if (devices.length === 0) {
    return (
      <div className="km-member__devices">
        <p className="text-muted small mb-0">{t("details.devicesEmpty")}</p>
      </div>
    );
  }

  const run = async (device: PortalDevice, action: "approve" | "reject") => {
    setBusyId(device.id);
    setError(null);
    const updated =
      action === "approve"
        ? await approveMemberPortalDevice(member.id, device.id)
        : await rejectMemberPortalDevice(member.id, device.id);
    setBusyId(null);
    if (!updated) {
      setError(t("details.deviceActionFailed"));
      return;
    }
    onChanged(updated);
  };

  return (
    <div className="km-member__devices">
      {devices.map((device) => (
        <div key={device.id} className="km-member__device">
          <div>
            <div className="fw-semibold">{device.label}</div>
            <div className="text-muted small">
              {device.status === "pending"
                ? t(device.kind === "extra" ? "details.devicePendingExtra" : "details.devicePendingFirst")
                : t(`details.deviceStatus.${device.status}`)}
              {" · "}
              {t("details.deviceId", { id: device.shortId })}
              {device.lastUsedAt ? ` · ${formatDateTime(device.lastUsedAt)}` : ""}
            </div>
            {device.usedByOthers && device.otherMembers && device.otherMembers.length > 0 && (
              <div className="text-muted small">
                {t("details.deviceShared", { names: device.otherMembers.join(", ") })}
              </div>
            )}
          </div>
          {device.status !== "approved" && (
            <div className="km-member__device-actions">
              <button
                type="button"
                className="btn btn-primary btn-sm"
                disabled={busyId === device.id}
                onClick={() => void run(device, "approve")}
              >
                {t("details.approveDevice")}
              </button>
              <button
                type="button"
                className="btn btn-outline-secondary btn-sm"
                disabled={busyId === device.id}
                onClick={() => void run(device, "reject")}
              >
                {t("details.rejectDevice")}
              </button>
            </div>
          )}
        </div>
      ))}
      {error && <p className="small mb-0 text-danger">{error}</p>}
    </div>
  );
};

export default MemberPortalDevices;
