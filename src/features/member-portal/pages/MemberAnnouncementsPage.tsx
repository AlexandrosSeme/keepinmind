import React, { useEffect, useState } from "react";
import { Megaphone } from "lucide-react";
import { useTranslation } from "react-i18next";
import { formatDate } from "@/shared/lib/date";
import { fetchPortalAnnouncements } from "../api";
import { AnnouncementBody, type Announcement } from "@/features/announcements";
import "@/features/announcements/components/RichTextEditor.scss";
import MemberWait from "../components/MemberWait";

const MemberAnnouncements: React.FC = () => {
  const { t } = useTranslation(["memberPortal", "common"]);
  const [items, setItems] = useState<Announcement[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    (async () => {
      setLoading(true);
      const data = await fetchPortalAnnouncements();
      setItems(data);
      setLoading(false);
    })();
  }, []);

  return (
    <div>
      <h1 className="mp-page-title">{t("announcements.title")}</h1>
      <p className="mp-page-sub">{t("announcements.subtitle")}</p>

      {loading ? (
        <MemberWait label={t("common:loading")} />
      ) : items.length === 0 ? (
        <div className="mp-empty">
          <Megaphone size={28} className="mb-2 opacity-50" />
          <div>{t("announcements.empty")}</div>
        </div>
      ) : (
        items.map((a) => (
          <article key={a.id} className="mp-card">
            <div className="mp-card-title">{a.title}</div>
            <small className="text-muted d-block mb-2">
              {formatDate(new Date(a.created_at))}
            </small>
            <AnnouncementBody html={a.body} />
          </article>
        ))
      )}
    </div>
  );
};

export default MemberAnnouncements;
