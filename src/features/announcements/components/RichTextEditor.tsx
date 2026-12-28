import React, { useEffect, useRef, useState } from "react";
import {
  Bold,
  Italic,
  Link as LinkIcon,
  List,
  ListOrdered,
  RemoveFormatting,
  Smile,
  Underline,
} from "lucide-react";
import { sanitizeAnnouncementHtml } from "../lib/html";
import "./RichTextEditor.scss";

const EMOJIS = [
  "🎉", "🎂", "👋", "💪", "🏋️", "⭐", "✅", "❤️",
  "😊", "🔥", "📅", "⏰", "🎁", "🙌", "✨", "👏",
  "🥇", "📣", "🗓️", "☀️", "🌙", "🥳", "💯", "🙏",
  "🎄", "❄️",
];

interface RichTextEditorProps {
  value: string;
  placeholder: string;
  linkPrompt: string;
  emojiLabel: string;
  onChange: (html: string) => void;
  labels: {
    bold: string;
    italic: string;
    underline: string;
    bullets: string;
    numbers: string;
    link: string;
    clear: string;
  };
  compact?: boolean;
}

const RichTextEditor: React.FC<RichTextEditorProps> = ({
  value,
  placeholder,
  linkPrompt,
  emojiLabel,
  onChange,
  labels,
  compact = false,
}) => {
  const ref = useRef<HTMLDivElement>(null);
  const savedRange = useRef<Range | null>(null);
  const [emojiOpen, setEmojiOpen] = useState(false);
  const [active, setActive] = useState({
    bold: false,
    italic: false,
    underline: false,
    bullets: false,
    numbers: false,
  });

  useEffect(() => {
    const node = ref.current;
    if (!node) return;
    const current = sanitizeAnnouncementHtml(node.innerHTML);
    if (current === value) return;
    if (document.activeElement === node && value !== "") return;
    node.innerHTML = value;
    setActive({
      bold: document.queryCommandState("bold"),
      italic: document.queryCommandState("italic"),
      underline: document.queryCommandState("underline"),
      bullets: document.queryCommandState("insertUnorderedList"),
      numbers: document.queryCommandState("insertOrderedList"),
    });
  }, [value]);

  const rememberSelection = () => {
    const selection = window.getSelection();
    if (!selection || selection.rangeCount === 0 || !ref.current) return;
    const range = selection.getRangeAt(0);
    if (ref.current.contains(range.commonAncestorContainer)) {
      savedRange.current = range.cloneRange();
    }
  };

  const restoreSelection = () => {
    const node = ref.current;
    if (!node) return;
    node.focus();
    const selection = window.getSelection();
    if (!selection) return;
    selection.removeAllRanges();
    if (savedRange.current) {
      selection.addRange(savedRange.current);
      return;
    }
    const range = document.createRange();
    range.selectNodeContents(node);
    range.collapse(false);
    selection.addRange(range);
  };

  const refreshActive = () => {
    setActive({
      bold: document.queryCommandState("bold"),
      italic: document.queryCommandState("italic"),
      underline: document.queryCommandState("underline"),
      bullets: document.queryCommandState("insertUnorderedList"),
      numbers: document.queryCommandState("insertOrderedList"),
    });
  };

  const emit = () => {
    const node = ref.current;
    if (!node) return;
    onChange(sanitizeAnnouncementHtml(node.innerHTML));
    rememberSelection();
    refreshActive();
  };

  const command = (name: string, arg?: string) => {
    restoreSelection();
    document.execCommand("styleWithCSS", false, "false");
    document.execCommand(name, false, arg);
    emit();
  };

  const addLink = () => {
    const href = window.prompt(linkPrompt)?.trim();
    if (!href) return;
    const safe = /^(https?:\/\/|mailto:)/i.test(href) ? href : `https://${href}`;
    command("createLink", safe);
  };

  const insertEmoji = (emoji: string) => {
    restoreSelection();
    const selection = window.getSelection();
    if (selection && selection.rangeCount > 0 && !selection.isCollapsed) {
      selection.collapseToEnd();
    }
    const inserted = document.execCommand("insertText", false, emoji);
    if (!inserted) {
      const selection = window.getSelection();
      if (selection && selection.rangeCount > 0) {
        const range = selection.getRangeAt(0);
        range.deleteContents();
        range.insertNode(document.createTextNode(emoji));
        range.collapse(false);
        selection.removeAllRanges();
        selection.addRange(range);
      }
    }
    setEmojiOpen(false);
    emit();
  };

  const keepSelection = (event: React.MouseEvent) => {
    event.preventDefault();
    rememberSelection();
  };

  return (
    <div className={`km-richtext ${compact ? "km-richtext--compact" : ""}`.trim()}>
      <div className="km-richtext__toolbar" role="toolbar">
        <button type="button" className={`km-richtext__btn ${active.bold ? "is-on" : ""}`} onMouseDown={keepSelection} onClick={() => command("bold")} title={labels.bold} aria-label={labels.bold} aria-pressed={active.bold}>
          <Bold size={15} />
        </button>
        <button type="button" className={`km-richtext__btn ${active.italic ? "is-on" : ""}`} onMouseDown={keepSelection} onClick={() => command("italic")} title={labels.italic} aria-label={labels.italic} aria-pressed={active.italic}>
          <Italic size={15} />
        </button>
        <button type="button" className={`km-richtext__btn ${active.underline ? "is-on" : ""}`} onMouseDown={keepSelection} onClick={() => command("underline")} title={labels.underline} aria-label={labels.underline} aria-pressed={active.underline}>
          <Underline size={15} />
        </button>
        <button type="button" className={`km-richtext__btn ${active.bullets ? "is-on" : ""}`} onMouseDown={keepSelection} onClick={() => command("insertUnorderedList")} title={labels.bullets} aria-label={labels.bullets} aria-pressed={active.bullets}>
          <List size={15} />
        </button>
        <button type="button" className={`km-richtext__btn ${active.numbers ? "is-on" : ""}`} onMouseDown={keepSelection} onClick={() => command("insertOrderedList")} title={labels.numbers} aria-label={labels.numbers} aria-pressed={active.numbers}>
          <ListOrdered size={15} />
        </button>
        <button type="button" className="km-richtext__btn" onMouseDown={keepSelection} onClick={addLink} title={labels.link} aria-label={labels.link}>
          <LinkIcon size={15} />
        </button>
        <div className="km-richtext__emoji">
          <button
            type="button"
            className={`km-richtext__btn ${emojiOpen ? "is-on" : ""}`}
            onMouseDown={keepSelection}
            onClick={() => setEmojiOpen((open) => !open)}
            title={emojiLabel}
            aria-label={emojiLabel}
            aria-expanded={emojiOpen}
          >
            <Smile size={15} />
          </button>
          {emojiOpen && (
            <div className="km-richtext__emoji-panel" role="listbox" aria-label={emojiLabel}>
              {EMOJIS.map((emoji) => (
                <button
                  key={emoji}
                  type="button"
                  className="km-richtext__emoji-btn"
                  onMouseDown={keepSelection}
                  onClick={() => insertEmoji(emoji)}
                >
                  {emoji}
                </button>
              ))}
            </div>
          )}
        </div>
        <button type="button" className="km-richtext__btn" onMouseDown={keepSelection} onClick={() => command("removeFormat")} title={labels.clear} aria-label={labels.clear}>
          <RemoveFormatting size={15} />
        </button>
      </div>
      <div
        ref={ref}
        className="km-richtext__editor"
        contentEditable
        role="textbox"
        aria-multiline="true"
        data-placeholder={placeholder}
        onInput={emit}
        onBlur={emit}
        onKeyUp={rememberSelection}
        onMouseDown={() => setEmojiOpen(false)}
        onMouseUp={() => {
          rememberSelection();
          refreshActive();
        }}
        suppressContentEditableWarning
      />
    </div>
  );
};

export default RichTextEditor;
