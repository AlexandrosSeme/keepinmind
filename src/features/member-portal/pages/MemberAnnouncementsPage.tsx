import React, { useEffect, useMemo, useState } from "react";
import { Link } from "react-router-dom";
import { CalendarDays, ChevronRight, Clock3, Megaphone, Search } from "lucide-react";
import { useTranslation } from "react-i18next";
import { fetchPortalAnnouncements } from "../api";
import { announcementExcerpt, type Announcement } from "@/features/announcements";
import MemberWait from "../components/MemberWait";
import MemberLoadError from "../components/MemberLoadError";
import { MemberPageTitle } from "../components/MemberHeading";
import {
  announcementListDate,
  announcementMatchesQuery,
  groupAnnouncementsByMonth,
} from "../lib/announcements";

const LIST_SCROLL_KEY = "mp-announcements-scroll";

const MemberAnnouncements: React.FC = () => {
  const { t, i18n } = useTranslation(["memberPortal", "common"]);
  const [items, setItems] = useState<Announcement[]>([]);
  const [query, setQuery] = useState("");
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
    if (loading) return;
    const main = document.querySelector(".mp-main");
    if (!(main instanceof HTMLElement)) return;
    const saved = sessionStorage.getItem(LIST_SCROLL_KEY);
    if (saved) main.scrollTop = Number(saved);
    return () => {
      sessionStorage.setItem(LIST_SCROLL_KEY, String(main.scrollTop));
    };
  }, [loading]);

  const visible = useMemo(
    () => items.filter((item) => announcementMatchesQuery(item, query)),
    [items, query],
  );
  const groups = useMemo(
    () => groupAnnouncementsByMonth(visible),
    [visible, i18n.language],
  );
  const dateLabels = {
    today: t("announcements.today"),
    yesterday: t("announcements.yesterday"),
  };

  return (
    <div>
      <MemberPageTitle icon={Megaphone}>{t("announcements.title")}</MemberPageTitle>
      <p className="mp-page-sub">{t("announcements.subtitle")}</p>

      {loading ? (
        <MemberWait label={t("common:loading")} />
      ) : loadError ? (
        <MemberLoadError onRetry={() => setReloadKey((value) => value + 1)} />
      ) : items.length === 0 ? (
        <div className="mp-empty">
          <Megaphone size={28} className="mb-2 opacity-50" />
          <div>{t("announcements.empty")}</div>
        </div>
      ) : (
        <>
          <label className="mp-news-search">
            <Search size={16} aria-hidden="true" />
            <input
              type="search"
              value={query}
              onChange={(event) => setQuery(event.target.value)}
              placeholder={t("announcements.search")}
              aria-label={t("announcements.search")}
            />
          </label>

          {visible.length === 0 ? (
            <div className="mp-empty">
              <Search size={28} className="mb-2 opacity-50" />
              <div>{t("announcements.noResults")}</div>
            </div>
          ) : (
            groups.map((group) => (
              <section key={group.key} className="mp-news-group">
                {group.label && (
                  <h2 className="mp-news-month">
                    <CalendarDays size={13} aria-hidden="true" />
                    {group.label}
                  </h2>
                )}
                <div className="mp-news-list">
                  {group.items.map((item) => (
                    <Link
                      key={item.id}
                      to={`/member/app/announcements/${item.id}`}
                      className="mp-news-item"
                    >
                      <span className="mp-news-item__icon" aria-hidden="true">
                        <Megaphone size={16} />
                      </span>
                      <div className="mp-news-item__body">
                        <div className="mp-news-item__title">{item.title}</div>
                        <p className="mp-news-item__excerpt">
                          {announcementExcerpt(item.body, 110)}
                        </p>
                        <small className="mp-news-item__date">
                          <Clock3 size={12} aria-hidden="true" />
                          {announcementListDate(item.created_at, dateLabels)}
                        </small>
                      </div>
                      <ChevronRight size={18} className="mp-news-item__chevron" />
                    </Link>
                  ))}
                </div>
              </section>
            ))
          )}
        </>
      )}
    </div>
  );
};

export default MemberAnnouncements;
