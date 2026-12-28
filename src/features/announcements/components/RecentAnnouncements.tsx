import React from "react";
import { useTranslation } from "react-i18next";
import { ArrowLeft, ChevronRight, Megaphone, Pencil, Plus, Trash2 } from "lucide-react";
import { StatusBadge } from "@/shared/ui";
import { formatDateTime } from "@/shared/lib/date";
import { announcementExcerpt } from "../lib/html";
import { isScheduled } from "../lib/schedule";
import type { Announcement, AnnouncementAudience } from "../types";
import AnnouncementBody from "./AnnouncementBody";
import "./RecentAnnouncements.scss";
import "./RichTextEditor.scss";

type HistoryFilter = "all" | "published" | "drafts";

interface RecentAnnouncementsProps {
  items: Announcement[];
  totalCount: number;
  filter: HistoryFilter;
  onFilter: (filter: HistoryFilter) => void;
  selectedId: number | null;
  onSelect: (id: number | null) => void;
  onPublish: (item: Announcement) => void;
  onEdit: (item: Announcement) => void;
  onDelete: (item: Announcement) => void;
  publishingId: number | null;
  deletingId: number | null;
  onCreate: () => void;
}

const RecentAnnouncements: React.FC<RecentAnnouncementsProps> = ({
  items,
  totalCount,
  filter,
  onFilter,
  selectedId,
  onSelect,
  onPublish,
  onEdit,
  onDelete,
  publishingId,
  deletingId,
  onCreate,
}) => {
  const { t } = useTranslation("announcements");
  const selected = items.find((item) => item.id === selectedId) ?? null;

  const audienceLabel = (item: Announcement) => {
    if (item.audience === "staff" && item.audiences.length === 0) return t("groups.staff");
    const keys = item.audiences.length > 0 ? item.audiences : (["all"] as AnnouncementAudience[]);
    return keys.map((key) => t(`groups.${key}`)).join(", ");
  };

  const statusOf = (item: Announcement) => {
    if (!item.published) return { status: "draft", label: t("recent.draft") };
    if (isScheduled(item.published, item.publishedAt)) {
      return { status: "scheduled", label: t("recent.scheduled") };
    }
    return { status: "sent", label: t("recent.published") };
  };

  const whenLabel = (item: Announcement) => {
    const start = formatDateTime(item.publishedAt || item.created_at);
    if (!item.expiresAt) return start;
    return `${start} · ${t("recent.until", { when: formatDateTime(item.expiresAt) })}`;
  };

  if (totalCount === 0) {
    return (
      <div className="card border-0 shadow-sm">
        <div className="text-center py-5">
          <div className="mb-3">
            <div className="bg-light rounded-circle d-inline-flex align-items-center justify-content-center km-recent-announcements__empty-icon">
              <Megaphone size={32} className="text-muted" />
            </div>
          </div>
          <h5 className="text-muted">{t("recent.emptyTitle")}</h5>
          <p className="text-muted mb-3">{t("recent.emptyText")}</p>
          <button type="button" className="btn btn-primary" onClick={onCreate}>
            <Plus size={16} className="me-2" />
            {t("recent.emptyAction")}
          </button>
        </div>
      </div>
    );
  }

  return (
    <div className={`km-announcement-history ${selected ? "has-selection" : ""}`}>
      <div className="card border-0 shadow-sm km-announcement-history__list">
        <div className="card-header border-0 py-3">
          <div className="d-flex align-items-start justify-content-between gap-3">
            <div>
              <h5 className="card-title mb-1">{t("recent.listTitle")}</h5>
              <p className="text-muted small mb-0">{t("recent.listHint")}</p>
            </div>
            <small className="text-muted">{totalCount}</small>
          </div>
          <div className="km-announcement-history__filters" role="tablist" aria-label={t("recent.listTitle")}>
            {([
              ["all", t("page.filterAll")],
              ["published", t("page.filterPublished")],
              ["drafts", t("page.filterDrafts")],
            ] as const).map(([key, label]) => (
              <button
                key={key}
                type="button"
                className={`km-announcement-history__filter ${filter === key ? "is-on" : ""}`}
                onClick={() => onFilter(key)}
              >
                {label}
              </button>
            ))}
          </div>
        </div>
        <div className="card-body p-0">
          {items.length === 0 ? (
            <div className="px-3 py-4 text-muted">{t("recent.emptyFilter")}</div>
          ) : (
            items.map((item) => (
              <button
                key={item.id}
                type="button"
                className={`km-recent-announcements__item ${selectedId === item.id ? "is-open" : ""}`}
                onClick={() => onSelect(item.id)}
              >
                <div className="d-flex align-items-start justify-content-between gap-3">
                  <div className="min-w-0">
                    <h6 className="mb-1 text-dark">{item.title}</h6>
                    <p className="text-muted mb-1 small">{announcementExcerpt(item.body, 90)}</p>
                    <small className="text-muted">
                      {item.recipientCount == null
                        ? audienceLabel(item)
                        : t("recent.meta", {
                            audience: audienceLabel(item),
                            count: item.recipientCount,
                          })}
                      {" · "}
                      {whenLabel(item)}
                    </small>
                  </div>
                  <div className="d-flex align-items-center gap-2 flex-shrink-0">
                    <StatusBadge
                      status={statusOf(item).status}
                      label={statusOf(item).label}
                    />
                    <ChevronRight size={16} className="text-muted km-announcement-history__chevron" />
                  </div>
                </div>
              </button>
            ))
          )}
        </div>
      </div>

      <div className="card border-0 shadow-sm km-announcement-history__detail">
        <div className="card-header border-0 py-3">
          <h5 className="card-title mb-0">{t("recent.detailTitle")}</h5>
        </div>
        {selected ? (
          <div className="card-body pt-0">
            <button
              type="button"
              className="km-page-back mb-3 km-announcement-history__back"
              onClick={() => onSelect(null)}
            >
              <ArrowLeft size={16} className="me-1" />
              {t("recent.back")}
            </button>
            <div className="d-flex justify-content-between align-items-start gap-3 mb-3 mt-4">
              <div className="min-w-0">
                <h4 className="km-announcement-history__title mb-2">{selected.title}</h4>
                <div className="d-flex flex-wrap align-items-center gap-2">
                  <StatusBadge
                    status={statusOf(selected).status}
                    label={statusOf(selected).label}
                  />
                  <small className="text-muted">
                    {selected.recipientCount == null
                      ? audienceLabel(selected)
                      : t("recent.meta", {
                          audience: audienceLabel(selected),
                          count: selected.recipientCount,
                        })}
                    {" · "}
                    {whenLabel(selected)}
                  </small>
                </div>
                {selected.author && (
                  <small className="text-muted d-block mt-1">
                    {t("recent.author", { name: selected.author })}
                  </small>
                )}
              </div>
              <div className="d-flex flex-wrap gap-2">
                <button
                  type="button"
                  className="btn btn-sm btn-outline-secondary text-nowrap"
                  onClick={() => onEdit(selected)}
                >
                  <Pencil size={14} className="me-1" />
                  {t("page.editAction")}
                </button>
                {!selected.published && (
                  <button
                    type="button"
                    className="btn btn-sm btn-primary text-nowrap"
                    disabled={publishingId === selected.id}
                    onClick={() => onPublish(selected)}
                  >
                    {t("page.publish")}
                  </button>
                )}
                <button
                  type="button"
                  className="btn btn-sm btn-outline-danger text-nowrap"
                  disabled={deletingId === selected.id}
                  onClick={() => onDelete(selected)}
                >
                  <Trash2 size={14} className="me-1" />
                  {t("page.deleteAction")}
                </button>
              </div>
            </div>
            <div className="km-announcement-history__body">
              <AnnouncementBody html={selected.body} />
            </div>
          </div>
        ) : (
          <div className="card-body pt-0">
            <div className="km-announcement-history__empty">{t("recent.pick")}</div>
          </div>
        )}
      </div>
    </div>
  );
};

export default RecentAnnouncements;
