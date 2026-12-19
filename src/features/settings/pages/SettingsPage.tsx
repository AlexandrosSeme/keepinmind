import React, { useEffect, useMemo, useState } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { PageHeader } from "@/shared/ui";
import { ApiError } from "@/shared/api/apiError";
import { expiringSoonKeys } from "@/shared/lib/expiringSoon";
import { fetchSettings, saveSettings } from "../api";
import type { SettingsDraft } from "../types";
import GymInfoSection from "../components/GymInfoSection";
import MembershipsSection from "../components/MembershipsSection";
import AttendanceSection from "../components/AttendanceSection";
import PortalSection from "../components/PortalSection";
import ClassesSection from "../components/ClassesSection";
import NotificationsSection from "../components/NotificationsSection";
import "./SettingsPage.scss";

const SettingsPage: React.FC = () => {
  const { t } = useTranslation(["settings", "common"]);
  const queryClient = useQueryClient();
  const [saved, setSaved] = useState<SettingsDraft>({});
  const [draft, setDraft] = useState<SettingsDraft>({});
  const [loading, setLoading] = useState(true);
  const [loaded, setLoaded] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const describeError = (err: unknown, fallback: string) => {
    if (err instanceof ApiError && err.status === 403) return t("page.unauthorized");
    return err instanceof ApiError ? err.message : fallback;
  };

  const dirty = useMemo(
    () => JSON.stringify(draft) !== JSON.stringify(saved),
    [draft, saved],
  );

  useEffect(() => {
    let cancelled = false;
    setLoading(true);
    setLoaded(false);
    fetchSettings()
      .then((data) => {
        if (cancelled) return;
        setSaved(data);
        setDraft(data);
        setLoaded(true);
        setError(null);
      })
      .catch((err: unknown) => {
        if (cancelled) return;
        setError(describeError(err, t("page.loadError")));
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [t]);

  const patch = (next: SettingsDraft) => {
    setNotice(null);
    setDraft((current) => ({ ...current, ...next }));
  };

  const handleSave = async () => {
    setSaving(true);
    setError(null);
    setNotice(null);
    try {
      const data = await saveSettings(draft);
      setSaved(data);
      setDraft(data);
      await queryClient.invalidateQueries({ queryKey: expiringSoonKeys.days });
      setNotice(t("page.saved"));
    } catch (err: unknown) {
      setError(describeError(err, t("page.saveError")));
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="km-settings">
      <PageHeader title={t("page.title")} subtitle={t("page.subtitle")} />

      {loading ? (
        <div className="text-muted">{t("common:loading")}</div>
      ) : !loaded ? (
        <div className="alert alert-danger">{error ?? t("page.loadError")}</div>
      ) : (
        <>
          {error && <div className="alert alert-danger">{error}</div>}
          {notice && <div className="alert alert-success">{notice}</div>}

          <div className="row g-4">
            <GymInfoSection value={draft} onChange={patch} />
            <MembershipsSection value={draft} onChange={patch} />
            <AttendanceSection value={draft} onChange={patch} />
            <PortalSection value={draft} onChange={patch} />
            <ClassesSection value={draft} onChange={patch} />
            <NotificationsSection value={draft} onChange={patch} />
          </div>

          <div className="d-flex justify-content-end gap-2 mt-4">
            <button
              type="button"
              className="btn btn-outline-secondary"
              disabled={!dirty || saving}
              onClick={() => {
                setDraft(saved);
                setNotice(null);
                setError(null);
              }}
            >
              {t("common:actions.cancel")}
            </button>
            <button
              type="button"
              className="btn btn-primary"
              disabled={!dirty || saving}
              onClick={() => void handleSave()}
            >
              {saving ? t("common:actions.saving") : t("common:actions.save")}
            </button>
          </div>
        </>
      )}
    </div>
  );
};

export default SettingsPage;
