/**
 * Extracts a member id from raw scanner output.
 *
 * Handles plain numeric barcodes, the JSON payload of member QR codes, and the
 * garbled text USB scanners produce when the OS keyboard layout is Greek
 * (e.g. `"memberId"` arriving as `"μεμβερΙδ"` and `:` as `¨`).
 */
/** Greek layout output for the US key that produced each Latin QR character. */
const GREEK_LAYOUT_TO_LATIN: Record<string, string> = {
  ";": "q",
  ς: "w",
  ε: "e",
  ρ: "r",
  τ: "t",
  υ: "y",
  θ: "u",
  ι: "i",
  ο: "o",
  π: "p",
  α: "a",
  σ: "s",
  δ: "d",
  φ: "f",
  γ: "g",
  η: "h",
  ξ: "j",
  κ: "k",
  λ: "l",
  ζ: "z",
  χ: "x",
  ψ: "c",
  ω: "v",
  β: "b",
  ν: "n",
  μ: "m",
  Ι: "I",
  Ε: "E",
  "¨": ":",
};

function undoGreekLayout(text: string): string {
  return [...text].map((char) => GREEK_LAYOUT_TO_LATIN[char] ?? char).join("");
}

function stripScannerPrefix(text: string): string {
  return text.replace(/^\uFEFF/, "").replace(/^\][A-Za-z]\d/, "").trim();
}

/**
 * Greek keyboard output for the US key that produced each Latin character.
 * USB wedge scanners type keycodes, so a Greek layout turns MEL1 tokens into
 * Greek letters. Both cases are mapped back.
 */
const GREEK_KEY_TO_LATIN: Record<string, string> = {
  ";": "q",
  ":": "Q",
  ς: "w",
  "΅": "W",
  ε: "e",
  Ε: "E",
  ρ: "r",
  Ρ: "R",
  τ: "t",
  Τ: "T",
  υ: "y",
  Υ: "Y",
  θ: "u",
  Θ: "U",
  ι: "i",
  Ι: "I",
  ο: "o",
  Ο: "O",
  π: "p",
  Π: "P",
  α: "a",
  Α: "A",
  σ: "s",
  Σ: "S",
  δ: "d",
  Δ: "D",
  φ: "f",
  Φ: "F",
  γ: "g",
  Γ: "G",
  η: "h",
  Η: "H",
  ξ: "j",
  Ξ: "J",
  κ: "k",
  Κ: "K",
  λ: "l",
  Λ: "L",
  ζ: "z",
  Ζ: "Z",
  χ: "x",
  Χ: "X",
  ψ: "c",
  Ψ: "C",
  ω: "v",
  Ω: "V",
  β: "b",
  Β: "B",
  ν: "n",
  Ν: "N",
  μ: "m",
  Μ: "M",
};

const ROTATING_TOKEN = /MEL1\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+/;

function recoverGreekLayout(text: string): string {
  return [...text].map((char) => GREEK_KEY_TO_LATIN[char] ?? char).join("");
}

/** The live portal QR (`MEL1.…`). Photos of a member id are not tokens. */
export function extractRotatingToken(raw: string): string | null {
  const compact = stripScannerPrefix(raw).replace(/\s+/g, "");
  return (
    compact.match(ROTATING_TOKEN)?.[0] ??
    recoverGreekLayout(compact).match(ROTATING_TOKEN)?.[0] ??
    null
  );
}

export function extractMemberId(raw: string): number | null {
  const trimmed = stripScannerPrefix(raw.trim());
  const undone = undoGreekLayout(trimmed);
  // Patterns and JSON first. A loose "first number" would grab +30 from the
  // phone and skip the real member id, so it runs only as a last resort.
  return (
    structuredId(trimmed) ??
    (undone !== trimmed ? structuredId(undone) : null) ??
    repeatedId(trimmed) ??
    repeatedId(undone)
  );
}

function structuredId(text: string): number | null {
  if (!text) return null;
  if (/^\d+$/.test(text)) {
    const id = parseInt(text, 10);
    return id > 0 ? id : null;
  }
  const cleaned = normalizeScannerText(text);
  const json = parseJsonObject(cleaned);
  if (json) return idFromRecord(json);
  return idFromPatterns(cleaned);
}

/** Portal QR repeats the member id (`id` and `memberId`). Phones and timestamps do not. */
function repeatedId(text: string): number | null {
  const counts = new Map<number, number>();
  for (const match of text.matchAll(/(?:^|[^\d])(\d{1,6})(?!\d)/g)) {
    const id = parseInt(match[1], 10);
    if (id > 0) counts.set(id, (counts.get(id) ?? 0) + 1);
  }
  for (const [id, count] of counts) {
    if (count >= 2) return id;
  }
  return null;
}

function normalizeScannerText(text: string): string {
  return text
    .replace(/¨/g, ":")
    .replace(/"μεμβερΙδ"/gi, '"memberId"')
    .replace(/"μεμβερΙΔ"/gi, '"memberId"')
    .replace(/"ναμε"/gi, '"name"')
    .replace(/"πηονε"/gi, '"phone"')
    .replace(/"τιμεσταμπ"/gi, '"timestamp"')
    .replace(/["']/g, '"')
    .replace(/╩╧/g, "")
    .replace(/░┴╨┴─╨╧╘╦╧/g, "");
}

function parseJsonObject(text: string): Record<string, unknown> | null {
  try {
    const data: unknown = JSON.parse(text);
    return data && typeof data === "object"
      ? (data as Record<string, unknown>)
      : null;
  } catch {
    return null;
  }
}

function idFromRecord(record: Record<string, unknown>): number | null {
  const value =
    record.id ??
    record.ID ??
    record.memberId ??
    record.memberid ??
    record.member_id ??
    record["μεμβερΙδ"] ??
    record["μεμβερΙΔ"];
  const id = Number(value);
  return Number.isFinite(id) && id > 0 ? id : null;
}

const ID_PATTERNS = [
  /["']?id["']?\s*[:=¨]\s*(\d+)/i,
  /["']?memberId["']?\s*[:=¨]\s*(\d+)/i,
  /["']?μεμβερΙδ["']?\s*[:=¨]\s*(\d+)/i,
  /id\s*[:=¨]\s*(\d+)/i,
  /μεμβερΙδ\s*[:=¨]\s*(\d+)/i,
  /memberId\s*[:=¨]\s*(\d+)/i,
];

function idFromPatterns(text: string): number | null {
  for (const pattern of ID_PATTERNS) {
    const match = text.match(pattern);
    if (match) return parseInt(match[1], 10);
  }
  return null;
}
