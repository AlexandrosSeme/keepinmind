import React, { useEffect, useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { Bookmark, Cake, Loader2, PenLine, Save, Send, Trash2, TreePine, UserPlus } from "lucide-react";
import { DateField, Modal } from "@/shared/ui";
import { ApiError } from "@/shared/api/apiError";
import type { Member } from "@/features/members/types";
import {
  createAnnouncement,
  createAnnouncementTemplate,
  deleteAnnouncementTemplate,
  updateAnnouncement,
} from "../api";
import type { TemplatePick } from "./AnnouncementTemplates";
import {
  DEFAULT_ANNOUNCEMENT_TEMPLATES,
  type DefaultAnnouncementTemplateKey,
} from "../lib/defaultTemplates";
import {
  audienceDay,
  countAudience,
  countSelected,
  toggleAudience,
} from "../lib/audiences";
import { announcementPlainText, sanitizeAnnouncementHtml } from "../lib/html";
import { nowLocalParts, splitDateTime, toIsoDateTime } from "../lib/schedule";
import {
  ANNOUNCEMENT_AUDIENCES,
  type Announcement,
  type AnnouncementAudience,
  type AnnouncementTemplate,
  type SendResult,
} from "../types";
import RichTextEditor from "./RichTextEditor";
import SendResultAlert from "./SendResultAlert";
import "./AnnouncementComposeModal.scss";

interface AnnouncementComposeModalProps {
  members: Member[];
  templates: AnnouncementTemplate[];
  draft?: Announcement | null;
  initialPick?: TemplatePick | null;
  onClose: () => void;
  onSaved: (item: Announcement, published: boolean) => void;
  onTemplatesChange: (templates: AnnouncementTemplate[]) => void;
}

type TemplateChoice = "blank" | `default:${string}` | `saved:${number}`;

function templateErrorMessage(
  err: unknown,
  fallback: string,
  unavailable: string,
): string {
  if (err instanceof ApiError) {
    if (err.status === 404) return unavailable;
    const firstField = err.errors ? Object.values(err.errors)[0]?.[0] : "";
    return firstField || err.message || fallback;
  }
  return fallback;
}

const AnnouncementComposeModal: React.FC<AnnouncementComposeModalProps> = ({
  members,
  templates,
  draft = null,
  initialPick = null,
  onClose,
  onSaved,
  onTemplatesChange,
}) => {
  const { t } = useTranslation("announcements");
  const [title, setTitle] = useState(draft?.title ?? "");
  const [body, setBody] = useState(draft?.body ?? "");
  const [audiences, setAudiences] = useState<AnnouncementAudience[]>(
    draft?.kind === "welcome" ? ["new"] : draft?.audiences?.length ? draft.audiences : ["all"],
  );
  const [choice, setChoice] = useState<TemplateChoice>("blank");
  const [templateName, setTemplateName] = useState("");
  const startParts = splitDateTime(draft?.publishedAt);
  const endParts = splitDateTime(draft?.expiresAt);
  const initialStart = startParts.date ? startParts : nowLocalParts();
  const [startDate, setStartDate] = useState(initialStart.date);
  const [startTime, setStartTime] = useState(initialStart.time);
  const [endDate, setEndDate] = useState(endParts.date);
  const [endTime, setEndTime] = useState(endParts.time);
  const [saving, setSaving] = useState<"draft" | "publish" | "template" | null>(null);
  const [result, setResult] = useState<SendResult | null>(null);

  const onDay = useMemo(() => audienceDay(startDate), [startDate]);
  const recipientCount = useMemo(
    () => countSelected(members, audiences, onDay),
    [members, audiences, onDay],
  );
  const plain = announcementPlainText(body);
  const welcomeLocked = draft?.kind === "welcome";

  const applyBlank = () => {
    setChoice("blank");
    setTitle("");
    setBody("");
    setAudiences(["all"]);
    setTemplateName("");
    const start = nowLocalParts();
    setStartDate(start.date);
    setStartTime(start.time);
    setEndDate("");
    setEndTime("");
    setResult(null);
  };

  const applyDefault = (key: DefaultAnnouncementTemplateKey) => {
    const template = DEFAULT_ANNOUNCEMENT_TEMPLATES.find((item) => item.key === key);
    setChoice(`default:${key}`);
    setTitle(t(`defaults.${key}.title`));
    setBody(t(`defaults.${key}.body`));
    setAudiences(template ? [...template.audiences] : ["all"]);
    setTemplateName(t(`defaults.${key}.name`));
    setResult(null);
  };

  const applySaved = (template: AnnouncementTemplate) => {
    setChoice(`saved:${template.id}`);
    setTitle(template.title);
    setBody(template.body);
    setAudiences(template.audiences);
    setTemplateName(template.name);
    setResult(null);
  };

  useEffect(() => {
    if (!initialPick) return;
    if (initialPick.kind === "default") {
      applyDefault(initialPick.key);
      return;
    }
    const template = templates.find((item) => item.id === initialPick.id);
    if (template) applySaved(template);
    // Apply the page selection once when the modal opens.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const save = async (published: boolean) => {
    if (!title.trim()) {
      setResult({ success: false, message: t("errors.titleRequired") });
      return;
    }
    if (!plain) {
      setResult({ success: false, message: t("errors.messageRequired") });
      return;
    }
    if (recipientCount === 0 && !audiences.includes("new")) {
      setResult({ success: false, message: t("errors.noMembers") });
      return;
    }

    const publishedAt = toIsoDateTime(startDate, startTime);
    if (!publishedAt) {
      setResult({ success: false, message: t("errors.startRequired") });
      return;
    }
    if ((endDate && !endTime) || (!endDate && endTime)) {
      setResult({ success: false, message: t("errors.endRequired") });
      return;
    }
    const expiresAt = endDate && endTime ? toIsoDateTime(endDate, endTime) : null;
    if (endDate && endTime && !expiresAt) {
      setResult({ success: false, message: t("errors.endRequired") });
      return;
    }
    if (expiresAt && Date.parse(expiresAt) <= Date.parse(publishedAt)) {
      setResult({ success: false, message: t("errors.endAfterStart") });
      return;
    }
    if (expiresAt && Date.parse(expiresAt) <= Date.now()) {
      setResult({ success: false, message: t("errors.endFuture") });
      return;
    }

    setSaving(published ? "publish" : "draft");
    setResult(null);
    try {
      const payload = {
        title: title.trim(),
        body: sanitizeAnnouncementHtml(body),
        audiences: welcomeLocked ? (["new"] as AnnouncementAudience[]) : audiences,
        published,
        publishedAt,
        expiresAt,
      };
      const saved = draft
        ? await updateAnnouncement(draft.id, payload)
        : await createAnnouncement(payload);
      onSaved(saved, published);
    } catch {
      setResult({ success: false, message: t("errors.save") });
    } finally {
      setSaving(null);
    }
  };

  const saveTemplate = async () => {
    const name = templateName.trim();
    if (!name || !title.trim() || !plain) {
      setResult({ success: false, message: t("errors.templateRequired") });
      return;
    }
    setSaving("template");
    try {
      const created = await createAnnouncementTemplate({
        name,
        title: title.trim(),
        body: sanitizeAnnouncementHtml(body),
        audiences,
      });
      onTemplatesChange(
        [...templates.filter((item) => item.id !== created.id), created].sort((a, b) =>
          a.name.localeCompare(b.name, "el"),
        ),
      );
      setChoice(`saved:${created.id}`);
      setResult({ success: true, message: t("result.templateSaved") });
    } catch (err) {
      setResult({
        success: false,
        message: templateErrorMessage(err, t("errors.templateSave"), t("errors.templateUnavailable")),
      });
    } finally {
      setSaving(null);
    }
  };

  const removeTemplate = async (id: number) => {
    setSaving("template");
    try {
      await deleteAnnouncementTemplate(id);
      onTemplatesChange(templates.filter((item) => item.id !== id));
      if (choice === `saved:${id}`) applyBlank();
      setResult({ success: true, message: t("result.templateDeleted") });
    } catch (err) {
      setResult({
        success: false,
        message: templateErrorMessage(err, t("errors.templateSave"), t("errors.templateUnavailable")),
      });
    } finally {
      setSaving(null);
    }
  };

  return (
    <Modal
      title={
        draft
          ? draft.published
            ? t("page.editPublished")
            : t("page.edit")
          : t("page.create")
      }
      onClose={onClose}
      size="xl"
      centered
      closeDisabled={saving !== null}
      className="km-announcement-modal"
      footer={
        <>
          <button
            type="button"
            className="btn btn-outline-secondary"
            disabled={saving !== null}
            onClick={onClose}
          >
            {t("page.cancel")}
          </button>
          {!draft?.published && (
            <button
              type="button"
              className="btn btn-outline-secondary"
              disabled={saving !== null}
              onClick={() => save(false)}
            >
              {saving === "draft"
                ? t("page.savingDraft")
                : draft
                  ? t("page.saveChanges")
                  : t("page.saveDraft")}
            </button>
          )}
          <button
            type="button"
            className="btn btn-primary d-inline-flex align-items-center gap-2"
            disabled={saving !== null}
            onClick={() => save(true)}
          >
            {saving === "publish" ? (
              <Loader2 size={16} className="spinner-border spinner-border-sm" />
            ) : (
              <Send size={16} />
            )}
            {saving === "publish"
              ? t("page.publishing")
              : draft?.published
                ? t("page.saveChanges")
                : t("page.publish")}
          </button>
        </>
      }
    >
      <div className="km-announcement-compose">
        <div>
          <div className="form-label fw-semibold mb-1">{t("page.templates")}</div>
          <p className="text-muted small mb-2">{t("page.templatesHint")}</p>
          <div className="km-announcement-compose__templates">
            <button
              type="button"
              className={`km-announcement-compose__template ${choice === "blank" ? "is-on" : ""}`}
              onClick={applyBlank}
            >
              <span className="km-announcement-compose__icon" aria-hidden="true">
                <PenLine size={18} />
              </span>
              <span>
                <strong>{t("page.templateBlank")}</strong>
                <small>{t("page.templateBlankHint")}</small>
              </span>
            </button>

            {DEFAULT_ANNOUNCEMENT_TEMPLATES.map((template) => (
              <button
                key={template.key}
                type="button"
                className={`km-announcement-compose__template ${choice === `default:${template.key}` ? "is-on" : ""}`}
                onClick={() => applyDefault(template.key)}
              >
                <span className="km-announcement-compose__icon" aria-hidden="true">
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
              <div
                key={template.id}
                className={`km-announcement-compose__template ${choice === `saved:${template.id}` ? "is-on" : ""}`}
              >
                <button
                  type="button"
                  className="km-announcement-compose__template-main"
                  onClick={() => applySaved(template)}
                >
                  <span className="km-announcement-compose__icon" aria-hidden="true">
                    <Bookmark size={18} />
                  </span>
                  <span>
                    <strong>{template.name}</strong>
                    <small>{t("page.templateCustom")}</small>
                  </span>
                </button>
                <button
                  type="button"
                  className="km-announcement-compose__delete"
                  aria-label={t("page.templateDelete")}
                  disabled={saving !== null}
                  onClick={() => removeTemplate(template.id)}
                >
                  <Trash2 size={14} />
                </button>
              </div>
            ))}
          </div>
        </div>

        <div>
          <label className="form-label fw-semibold" htmlFor="announcement-title">
            {t("page.titleLabel")}
          </label>
          <input
            id="announcement-title"
            className="form-control"
            value={title}
            maxLength={160}
            placeholder={t("page.titlePlaceholder")}
            onChange={(e) => setTitle(e.target.value)}
          />
        </div>

        <div className="km-announcement-compose__schedule">
          <div>
            <label className="form-label fw-semibold mb-1" htmlFor="announcement-start-date">
              {t("page.startLabel")}
            </label>
            <p className="text-muted small mb-2">{t("page.startHint")}</p>
            <div className="d-flex gap-2">
              <DateField
                id="announcement-start-date"
                value={startDate}
                onChange={setStartDate}
                aria-label={t("page.startDate")}
                required
              />
              <input
                id="announcement-start-time"
                type="time"
                className="form-control"
                value={startTime}
                aria-label={t("page.startTime")}
                onChange={(e) => setStartTime(e.target.value)}
                required
              />
            </div>
          </div>
          <div>
            <div className="d-flex align-items-start justify-content-between gap-2">
              <div>
                <label className="form-label fw-semibold mb-1" htmlFor="announcement-end-date">
                  {t("page.endLabel")}
                </label>
                <p className="text-muted small mb-2">{t("page.endHint")}</p>
              </div>
              {(endDate || endTime) && (
                <button
                  type="button"
                  className="btn btn-sm btn-link text-nowrap px-0"
                  onClick={() => {
                    setEndDate("");
                    setEndTime("");
                  }}
                >
                  {t("page.clearEnd")}
                </button>
              )}
            </div>
            <div className="d-flex gap-2">
              <DateField
                id="announcement-end-date"
                value={endDate}
                onChange={(date) => {
                  setEndDate(date);
                  if (date && !endTime) setEndTime("23:59");
                }}
                min={startDate || undefined}
                aria-label={t("page.endDate")}
              />
              <input
                id="announcement-end-time"
                type="time"
                className="form-control"
                value={endTime}
                aria-label={t("page.endTime")}
                onChange={(e) => setEndTime(e.target.value)}
              />
            </div>
          </div>
        </div>

        <div>
          <div className="form-label fw-semibold">{t("page.recipients")}</div>
          <div className="km-announcements__groups">
            {ANNOUNCEMENT_AUDIENCES.map((audience) => {
              const checked = audiences.includes(audience);
              return (
                <label key={audience} className={`km-announcements__group ${checked ? "is-on" : ""}`}>
                  <input
                    type="checkbox"
                    checked={checked}
                    disabled={welcomeLocked}
                    onChange={() => setAudiences((current) => toggleAudience(current, audience))}
                  />
                  <span>{t(`groups.${audience}`)}</span>
                  <small>{countAudience(members, audience, onDay)}</small>
                </label>
              );
            })}
          </div>
          <small className="text-muted d-block mt-2">
            {welcomeLocked || audiences.includes("new")
              ? t("page.welcomeOnly")
              : t("page.portalOnly", { count: recipientCount })}
          </small>
        </div>

        <div>
          <label className="form-label fw-semibold">{t("page.message")}</label>
          <RichTextEditor
            compact
            value={body}
            placeholder={t("page.messagePlaceholder")}
            linkPrompt={t("page.linkPrompt")}
            emojiLabel={t("editor.emoji")}
            onChange={setBody}
            labels={{
              bold: t("editor.bold"),
              italic: t("editor.italic"),
              underline: t("editor.underline"),
              bullets: t("editor.bullets"),
              numbers: t("editor.numbers"),
              link: t("editor.link"),
              clear: t("editor.clear"),
            }}
          />
          <small className="text-muted d-block mt-2">
            {t("page.characters", { length: plain.length })}
          </small>
        </div>

        <div className="km-announcement-compose__save-template">
          <div>
            <label className="form-label fw-semibold mb-1" htmlFor="template-name">
              {t("page.templateName")}
            </label>
            <p className="text-muted small mb-2">{t("page.saveTemplateHint")}</p>
          </div>
          <div className="d-flex gap-2">
            <input
              id="template-name"
              className="form-control"
              value={templateName}
              maxLength={120}
              placeholder={t("page.templateNamePlaceholder")}
              onChange={(e) => setTemplateName(e.target.value)}
            />
            <button
              type="button"
              className="btn btn-outline-secondary text-nowrap"
              disabled={saving !== null}
              onClick={saveTemplate}
            >
              <Save size={15} className="me-1" />
              {t("page.saveTemplate")}
            </button>
          </div>
        </div>

        {result && <SendResultAlert result={result} />}
      </div>
    </Modal>
  );
};

export default AnnouncementComposeModal;
