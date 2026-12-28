import React, { useEffect, useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { Plus } from "lucide-react";
import { PageHeader } from "@/shared/ui";
import { ApiError } from "@/shared/api/apiError";
import { useMembers } from "@/features/members";
import {
  deleteAnnouncement,
  deleteAnnouncementTemplate,
  fetchAnnouncementTemplates,
  fetchAnnouncements,
  updateAnnouncement,
} from "../api";
import type { Announcement, AnnouncementTemplate, SendResult } from "../types";
import AnnouncementComposeModal from "../components/AnnouncementComposeModal";
import AnnouncementTemplates, {
  type TemplatePick,
} from "../components/AnnouncementTemplates";
import RecentAnnouncements from "../components/RecentAnnouncements";
import SendResultAlert from "../components/SendResultAlert";
import "./AnnouncementsPage.scss";

type HistoryFilter = "all" | "published" | "drafts";

const AnnouncementsPage: React.FC = () => {
  const { t } = useTranslation("announcements");
  const { members } = useMembers();
  const [templates, setTemplates] = useState<AnnouncementTemplate[]>([]);
  const [history, setHistory] = useState<Announcement[]>([]);
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [filter, setFilter] = useState<HistoryFilter>("all");
  const [composeOpen, setComposeOpen] = useState(false);
  const [editing, setEditing] = useState<Announcement | null>(null);
  const [initialPick, setInitialPick] = useState<TemplatePick | null>(null);
  const [publishingId, setPublishingId] = useState<number | null>(null);
  const [deletingId, setDeletingId] = useState<number | null>(null);
  const [deletingTemplateId, setDeletingTemplateId] = useState<number | null>(null);
  const [result, setResult] = useState<SendResult | null>(null);

  const visible = useMemo(() => {
    if (filter === "published") return history.filter((item) => item.published);
    if (filter === "drafts") return history.filter((item) => !item.published);
    return history;
  }, [filter, history]);

  const reload = async () => {
    const items = await fetchAnnouncements(true);
    setHistory(items);
    setSelectedId((current) => current ?? items[0]?.id ?? null);
    try {
      setTemplates(await fetchAnnouncementTemplates());
    } catch (err) {
      setTemplates([]);
      setResult({
        success: false,
        message:
          err instanceof ApiError && err.status === 404
            ? t("errors.templateUnavailable")
            : t("errors.templateSave"),
      });
    }
  };

  useEffect(() => {
    reload().catch(() => setResult({ success: false, message: t("errors.load") }));
  }, [t]);

  useEffect(() => {
    if (visible.length === 0) {
      setSelectedId(null);
      return;
    }
    if (selectedId != null && !visible.some((item) => item.id === selectedId)) {
      setSelectedId(visible[0].id);
    }
  }, [selectedId, visible]);

  const openCreate = (pick: TemplatePick | null = null) => {
    setEditing(null);
    setInitialPick(pick);
    setComposeOpen(true);
  };

  const openEdit = (item: Announcement) => {
    setEditing(item);
    setInitialPick(null);
    setComposeOpen(true);
  };

  const closeCompose = () => {
    setComposeOpen(false);
    setEditing(null);
    setInitialPick(null);
  };

  const publishDraft = async (item: Announcement) => {
    setPublishingId(item.id);
    try {
      const updated = await updateAnnouncement(item.id, {
        title: item.title,
        body: item.body,
        audiences: item.audiences,
        published: true,
        publishedAt: item.publishedAt,
        expiresAt: item.expiresAt ?? null,
      });
      setHistory((prev) => prev.map((row) => (row.id === updated.id ? updated : row)));
      setSelectedId(updated.id);
      setFilter("all");
      setResult({
        success: true,
        message: t("result.published", { count: updated.recipientCount ?? 0 }),
      });
    } catch {
      setResult({ success: false, message: t("errors.save") });
    } finally {
      setPublishingId(null);
    }
  };

  const removeAnnouncement = async (item: Announcement) => {
    if (!window.confirm(t("page.confirmDelete", { title: item.title }))) return;
    setDeletingId(item.id);
    try {
      await deleteAnnouncement(item.id);
      setHistory((prev) => prev.filter((row) => row.id !== item.id));
      setSelectedId((current) => (current === item.id ? null : current));
      setResult({ success: true, message: t("result.deleted") });
    } catch {
      setResult({ success: false, message: t("errors.delete") });
    } finally {
      setDeletingId(null);
    }
  };

  const removeTemplate = async (id: number) => {
    setDeletingTemplateId(id);
    try {
      await deleteAnnouncementTemplate(id);
      setTemplates((prev) => prev.filter((item) => item.id !== id));
      setResult({ success: true, message: t("result.templateDeleted") });
    } catch (err) {
      setResult({
        success: false,
        message:
          err instanceof ApiError && err.status === 404
            ? t("errors.templateUnavailable")
            : t("errors.templateSave"),
      });
    } finally {
      setDeletingTemplateId(null);
    }
  };

  return (
    <div className="km-announcements">
      <PageHeader
        title={t("page.title")}
        subtitle={t("page.subtitle")}
        actions={
          <button
            type="button"
            className="btn btn-primary"
            onClick={() => openCreate()}
          >
            <Plus size={16} className="me-2" />
            {t("page.create")}
          </button>
        }
      />

      {result && (
        <div className="mb-3">
          <SendResultAlert result={result} />
        </div>
      )}

      <AnnouncementTemplates
        templates={templates}
        onPick={openCreate}
        onDelete={removeTemplate}
        deletingId={deletingTemplateId}
      />

      <RecentAnnouncements
        items={visible}
        totalCount={history.length}
        filter={filter}
        onFilter={setFilter}
        selectedId={selectedId}
        onSelect={setSelectedId}
        onPublish={publishDraft}
        onEdit={openEdit}
        onDelete={removeAnnouncement}
        publishingId={publishingId}
        deletingId={deletingId}
        onCreate={() => openCreate()}
      />

      {composeOpen && (
        <AnnouncementComposeModal
          members={members}
          templates={templates}
          draft={editing}
          initialPick={initialPick}
          onClose={closeCompose}
          onTemplatesChange={setTemplates}
          onSaved={(saved, published) => {
            const wasEdit = editing != null;
            setHistory((prev) => [saved, ...prev.filter((item) => item.id !== saved.id)]);
            setSelectedId(saved.id);
            setFilter(published ? "all" : "drafts");
            closeCompose();
            setResult({
              success: true,
              message: published
                ? t("result.published", { count: saved.recipientCount ?? 0 })
                : wasEdit
                  ? t("result.draftUpdated")
                  : t("result.draft"),
            });
          }}
        />
      )}
    </div>
  );
};

export default AnnouncementsPage;
