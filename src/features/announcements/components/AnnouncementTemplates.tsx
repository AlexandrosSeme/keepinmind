import React from "react";
import { useTranslation } from "react-i18next";
import { Bookmark, Cake, Trash2, TreePine, UserPlus } from "lucide-react";
import { DEFAULT_ANNOUNCEMENT_TEMPLATES } from "../lib/defaultTemplates";
import type { AnnouncementTemplate } from "../types";
import "./AnnouncementTemplates.scss";

export type TemplatePick =
  | { kind: "default"; key: "birthday" | "welcome" | "christmas" }
  | { kind: "saved"; id: number };

interface AnnouncementTemplatesProps {
  templates: AnnouncementTemplate[];
  onPick: (pick: TemplatePick) => void;
  onDelete: (id: number) => void;
  deletingId: number | null;
}

const AnnouncementTemplates: React.FC<AnnouncementTemplatesProps> = ({
  templates,
  onPick,
  onDelete,
  deletingId,
}) => {
  const { t } = useTranslation("announcements");

  return (
    <div className="card border-0 shadow-sm mb-3 km-announcement-templates">
      <div className="card-header border-0 py-3">
        <h5 className="card-title mb-1">{t("templates.title")}</h5>
        <p className="text-muted small mb-0">{t("templates.hint")}</p>
      </div>
      <div className="card-body pt-0 mt-2">
        <div className="km-announcement-templates__grid">
          {DEFAULT_ANNOUNCEMENT_TEMPLATES.map((template) => (
            <button
              key={template.key}
              type="button"
              className="km-announcement-templates__card"
              onClick={() => onPick({ kind: "default", key: template.key })}
            >
              <span className="km-announcement-templates__icon" aria-hidden="true">
                {template.icon === "cake" ? (
                  <Cake size={18} />
                ) : template.icon === "christmas" ? (
                  <TreePine size={18} />
                ) : (
                  <UserPlus size={18} />
                )}
              </span>
              <span>
                <strong>{t(`defaults.${template.key}.name`)}</strong>
                <small>{t(`defaults.${template.key}.hint`)}</small>
              </span>
            </button>
          ))}

          {templates.map((template) => (
            <div key={template.id} className="km-announcement-templates__card">
              <button
                type="button"
                className="km-announcement-templates__main"
                onClick={() => onPick({ kind: "saved", id: template.id })}
              >
                <span className="km-announcement-templates__icon" aria-hidden="true">
                  <Bookmark size={18} />
                </span>
                <span>
                  <strong>{template.name}</strong>
                  <small>{t("templates.saved")}</small>
                </span>
              </button>
              <button
                type="button"
                className="km-announcement-templates__delete"
                aria-label={t("page.templateDelete")}
                disabled={deletingId === template.id}
                onClick={() => onDelete(template.id)}
              >
                <Trash2 size={14} />
              </button>
            </div>
          ))}
        </div>
        {templates.length === 0 && (
          <p className="text-muted small mb-0 mt-3">{t("templates.empty")}</p>
        )}
      </div>
    </div>
  );
};

export default AnnouncementTemplates;
