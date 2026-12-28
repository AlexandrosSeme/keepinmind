const ALLOWED_TAGS = new Set([
  "P",
  "BR",
  "STRONG",
  "B",
  "EM",
  "I",
  "U",
  "UL",
  "OL",
  "LI",
  "A",
  "H2",
  "H3",
  "DIV",
]);

const ENTITY_PATTERN = /&(?:nbsp|amp|lt|gt|quot|#\d+|#x[0-9a-f]+);/i;

const safeHref = (href: string) => /^(https?:\/\/|mailto:)/i.test(href.trim());

function decodeEntities(value: string): string {
  let text = value;
  for (let i = 0; i < 3 && ENTITY_PATTERN.test(text); i += 1) {
    const doc = new DOMParser().parseFromString(text, "text/html");
    const next = doc.documentElement.textContent ?? text;
    if (next === text) break;
    text = next;
  }
  return text.replace(/\u00a0/g, " ");
}

function normalizeTextNodes(node: Node): void {
  [...node.childNodes].forEach((child) => {
    if (child.nodeType === Node.TEXT_NODE) {
      child.textContent = decodeEntities(child.textContent ?? "");
      return;
    }
    normalizeTextNodes(child);
  });
}

function wrapChildren(element: HTMLElement, tag: string): void {
  const wrap = element.ownerDocument.createElement(tag);
  while (element.firstChild) wrap.appendChild(element.firstChild);
  element.appendChild(wrap);
}

function promoteStyledNode(element: HTMLElement): void {
  if (element.tagName !== "SPAN" && element.tagName !== "FONT") return;
  const weight = element.style.fontWeight;
  const bold = weight === "bold" || weight === "bolder" || Number(weight) >= 600;
  const italic = element.style.fontStyle === "italic";
  const underline = element.style.textDecoration.includes("underline")
    || element.style.textDecorationLine.includes("underline");
  if (underline) wrapChildren(element, "u");
  if (italic) wrapChildren(element, "em");
  if (bold) wrapChildren(element, "strong");
}

function scrub(node: Node): void {
  [...node.childNodes].forEach((child) => {
    if (child.nodeType === Node.COMMENT_NODE) {
      child.parentNode?.removeChild(child);
      return;
    }
    if (!(child instanceof HTMLElement)) return;

    promoteStyledNode(child);

    if (!ALLOWED_TAGS.has(child.tagName)) {
      const parent = child.parentNode;
      scrub(child);
      while (child.firstChild) parent?.insertBefore(child.firstChild, child);
      parent?.removeChild(child);
      return;
    }

    const href = child.tagName === "A" ? child.getAttribute("href") ?? "" : "";
    [...child.attributes].forEach((attr) => child.removeAttribute(attr.name));
    if (child.tagName === "A") {
      if (!safeHref(href)) {
        const parent = child.parentNode;
        scrub(child);
        while (child.firstChild) parent?.insertBefore(child.firstChild, child);
        parent?.removeChild(child);
        return;
      }
      child.setAttribute("href", href.trim());
      child.setAttribute("target", "_blank");
      child.setAttribute("rel", "noopener noreferrer");
    }
    scrub(child);
  });
}

/** Keeps the formatting the editor can produce and drops everything else. */
export function sanitizeAnnouncementHtml(html: string): string {
  const source = html.trim();
  if (!source) return "";

  const doc = new DOMParser().parseFromString(`<div id="km-announcement-root">${source}</div>`, "text/html");
  const root = doc.getElementById("km-announcement-root");
  if (!root) return decodeEntities(source).replace(/\s+/g, " ").trim();
  scrub(root);
  normalizeTextNodes(root);

  if (root.querySelector("*") == null) {
    return decodeEntities(root.textContent ?? "").replace(/[ \t]+\n/g, "\n").trim();
  }

  return root.innerHTML.trim();
}

export function announcementPlainText(html: string): string {
  if (!html) return "";
  const spaced = html.replace(/<\/(p|div|li|h2|h3|br)\s*>/gi, " ");
  const doc = new DOMParser().parseFromString(spaced, "text/html");
  return decodeEntities(doc.body.textContent ?? "").replace(/\s+/g, " ").trim();
}

export function announcementExcerpt(html: string, max = 120): string {
  const text = announcementPlainText(html);
  return text.length > max ? `${text.slice(0, max)}…` : text;
}

export function looksLikeHtml(value: string): boolean {
  return /<\/?[a-z][\s\S]*>/i.test(value);
}

export function announcementDisplayText(value: string): string {
  return decodeEntities(value);
}
