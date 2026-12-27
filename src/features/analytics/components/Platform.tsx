import { Globe, Laptop, Monitor, Smartphone, Tablet } from "lucide-react";
import { useTranslation } from "react-i18next";

function Glyph({ value }: { value: string }) {
  const size = 18;
  let shape;
  switch (value) {
    case "Chrome":
      shape = (
        <>
          <circle cx="12" cy="12" r="11" fill="#e94235" />
          <path fill="#fabc05" d="M12 8h10.25A11 11 0 0 1 11 23l5-9z" />
          <path fill="#24a755" d="M11 23A11 11 0 0 1 2.5 6.5L8.7 16h6.2Z" />
          <circle
            cx="12"
            cy="12"
            r="4.65"
            fill="#3585ed"
            stroke="white"
            strokeWidth="1.5"
          />
        </>
      );
      break;
    case "macOS":
      shape = (
        <>
          <rect x="1" y="1" width="22" height="22" rx="5" fill="#3195fa" />
          <path d="M14 1h4q5 0 5 5v12q0 5-5 5h-5l-1-9H9Z" fill="#c6e7ff" />
          <path
            d="M6 7v3m12-3v3M5 15q7 6 14 0"
            fill="none"
            stroke="#1b3148"
            strokeLinecap="round"
            strokeWidth="1.5"
          />
        </>
      );
      break;
    case "iOS":
      shape = (
        <>
          <rect x="1" y="1" width="22" height="22" rx="5" fill="#222" />
          <text
            x="12"
            y="16"
            textAnchor="middle"
            fill="white"
            fontSize="11"
            fontWeight="700"
          >
            iOS
          </text>
        </>
      );
      break;
    case "Safari":
      shape = (
        <>
          <circle cx="12" cy="12" r="11" fill="#149bef" />
          <circle
            cx="12"
            cy="12"
            r="9"
            stroke="white"
            strokeDasharray="1 2"
            fill="none"
          />
          <path d="M20 4 14 14 10 10Z" fill="#eb3534" />
          <path d="M4 20 14 14 10 10Z" fill="white" />
        </>
      );
      break;
    case "Android":
      shape = (
        <>
          <path d="M2 17a10 10 0 0 1 20 0Z" fill="#52b626" />
          <path d="m7 9-3-5m13 5 3-5" stroke="#52b626" strokeWidth="1.7" />
          <circle cx="7" cy="13" r="1.2" fill="white" />
          <circle cx="17" cy="13" r="1.2" fill="white" />
        </>
      );
      break;
    case "Windows":
      shape = (
        <path
          fill="#148be6"
          d="M1 2h10v9H1zm12 0h10v9H13zM1 13h10v9H1zm12 0h10v9H13z"
        />
      );
      break;
    case "Firefox":
      shape = (
        <>
          <circle cx="12" cy="13" r="10" fill="#773be8" />
          <path
            fill="#ff8925"
            d="M3 4Q5 8 10 7L7 12Q8 21 17 15Q20 9 12 1C31 10 20 26 9 22Q-2 19 3 4"
          />
        </>
      );
      break;
    case "Edge":
      shape = (
        <>
          <circle cx="12" cy="12" r="11" fill="#1483cc" />
          <path fill="#15c4a4" d="M1 11C4-5 26 0 22 13H11C23 7 6 1 1 11" />
          <path d="M7 10Q4 18 21 16Q12 26 7 10" fill="#fff" />
        </>
      );
      break;
    case "Opera":
      shape = (
        <ellipse
          cx="12"
          cy="12"
          rx="8"
          ry="9"
          stroke="#ee183b"
          strokeWidth="5"
          fill="none"
        />
      );
      break;
    case "mobile":
      return <Smartphone size={size} />;
    case "tablet":
      return <Tablet size={size} />;
    case "desktop":
      return <Laptop size={size} />;
    case "Linux":
      return <Monitor size={size} />;
    default:
      return <Globe size={size} />;
  }
  return (
    <svg aria-hidden="true" width={size} height={size} viewBox="0 0 24 24">
      {shape}
    </svg>
  );
}

export function Platform({
  value,
  compact = false,
}: {
  value?: string | null;
  compact?: boolean;
}) {
  const { t } = useTranslation("analytics");
  if (!value) return <>—</>;
  const title =
    value === "mobile" || value === "desktop" || value === "tablet"
      ? t(`devices.${value}`)
      : value;
  return (
    <span
      className={"mel-platform" + (compact ? " is-compact" : "")}
      title={title}
    >
      <Glyph value={value} />
      {!compact && title}
    </span>
  );
}
