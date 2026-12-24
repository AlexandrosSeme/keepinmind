import React, { useEffect, useMemo, useState } from "react";
import { Link, useParams } from "react-router-dom";
import { ArrowLeft, CalendarDays, ChevronLeft, ChevronRight, Megaphone } from "lucide-react";
import { useTranslation } from "react-i18next";
import { formatDate } from "@/shared/lib/date";
import { fetchPortalAnnouncements } from "../api";
import { AnnouncementBody, type Announcement } from "@/features/announcements";
import "@/features/announcements/components/RichTextEditor.scss";
import MemberWait from "../components/MemberWait";
import MemberLoadError from "../components/MemberLoadError";
import { parseAnnouncementDate } from "../lib/announcements";

const MemberAnnouncement: React.FC = () => {
  const { t } = useTranslation(["memberPortal", "common"]);
  const { announcementId } = useParams();
  const [items, setItems] = useState<Announcement[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState(false);
  const [reloadKey, setReloadKey] = useState(0);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      setLoading(true);
      setLoadError(false);
      try {
        const data = await fetchPortalAnnouncements();
        if (cancelled) return;
        setItems(data);
      } catch {
        if (cancelled) return;
        setItems([]);
        setLoadError(true);
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [reloadKey]);

  useEffect(() => {
    const main = document.querySelector(".mp-main");
    if (main instanceof HTMLElement) main.scrollTop = 0;
  }, [announcementId]);

  const currentIndex = useMemo(
    () => items.findIndex((item) => String(item.id) === announcementId),
    [announcementId, items],
  );
  const current = currentIndex >= 0 ? items[currentIndex] : null;
  const newer = currentIndex > 0 ? items[currentIndex - 1] : null;
  const older = currentIndex >= 0 && currentIndex < items.length - 1 ? items[currentIndex + 1] : null;
  const published = current ? parseAnnouncementDate(current.created_at) : null;

  if (loading) return <MemberWait label={t("common:loading")} />;

  return (
    <div>
      <Link to="/member/app/announcements" className="mp-news-back">
        <ArrowLeft size={16} />
        {t("announcements.back")}
      </Link>

      {loadError ? (
        <MemberLoadError onRetry={() => setReloadKey((value) => value + 1)} />
      ) : !current ? (
        <div className="mp-empty">
          <Megaphone size={28} className="mb-2 opacity-50" />
          <div>{t("announcements.notFound")}</div>
        </div>
      ) : (
        <>
          <article className="mp-card mp-news-detail">
            <h1 className="mp-news-detail__title">
              <Megaphone size={20} aria-hidden="true" />
              <span>{current.title}</span>
            </h1>
            {published && (
              <small className="mp-news-detail__date">
                <CalendarDays size={13} aria-hidden="true" />
                {formatDate(published)}
              </small>
            )}
            <AnnouncementBody html={current.body} className="mp-news-detail__body" />
          </article>

          {(newer || older) && (
            <nav className="mp-news-pager" aria-label={t("announcements.pager")}>
              {newer ? (
                <Link
                  to={`/member/app/announcements/${newer.id}`}
                  className="mp-news-pager__link"
                >
                  <ChevronLeft size={16} />
                  <span>
                    <small>{t("announcements.newer")}</small>
                    {newer.title}
                  </span>
                </Link>
              ) : (
                <span />
              )}
              {older ? (
                <Link
                  to={`/member/app/announcements/${older.id}`}
                  className="mp-news-pager__link mp-news-pager__link--next"
                >
                  <span>
                    <small>{t("announcements.older")}</small>
                    {older.title}
                  </span>
                  <ChevronRight size={16} />
                </Link>
              ) : (
                <span />
              )}
            </nav>
          )}
        </>
      )}
    </div>
  );
};

export default MemberAnnouncement;
