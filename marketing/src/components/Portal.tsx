import {
  CalendarDays,
  CreditCard,
  Megaphone,
  QrCode,
  Smartphone,
} from "lucide-react";
import { useEffect, useState } from "react";
import { useReveal } from "../hooks/useReveal";
import { useLocale } from "../locale";
import { Icon } from "./Icon";

const screens = ["card", "qr", "book"] as const;
type Screen = (typeof screens)[number];

const screenIcons = {
  card: CreditCard,
  qr: QrCode,
  book: CalendarDays,
} as const;

const pointIcons = [Smartphone, QrCode, CalendarDays, Megaphone] as const;

export function Portal() {
  const { copy } = useLocale();
  const ref = useReveal<HTMLElement>();
  const [screen, setScreen] = useState<Screen>("card");
  const [paused, setPaused] = useState(false);

  useEffect(() => {
    if (paused) return;
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) return;

    const timer = window.setInterval(() => {
      setScreen((current) => screens[(screens.indexOf(current) + 1) % screens.length]);
    }, 3400);

    return () => window.clearInterval(timer);
  }, [paused]);

  return (
    <section id="portal" className="reveal" ref={ref}>
      <div className="wrap portal-grid">
        <div>
          <p className="eyebrow">{copy.portal.eyebrow}</p>
          <h2>{copy.portal.title}</h2>
          <p className="section-lead">{copy.portal.text}</p>
          <ul className="plain-list">
            {copy.portal.points.map((point, index) => (
              <li key={point}>
                <span className="icon-badge">
                  <Icon icon={pointIcons[index] ?? Smartphone} />
                </span>
                {point}
              </li>
            ))}
          </ul>
        </div>
        <div className="portal-visual">
          <img src="/gym/entrance.jpg" alt={copy.photos.entrance} />
          <div
            className="phone"
            onMouseEnter={() => setPaused(true)}
            onMouseLeave={() => setPaused(false)}
          >
            <div className="phone-tabs">
              {screens.map((item) => (
                <button
                  key={item}
                  type="button"
                  className={screen === item ? "is-active" : undefined}
                  onClick={() => {
                    setPaused(true);
                    setScreen(item);
                  }}
                >
                  <Icon icon={screenIcons[item]} size={15} />
                  {copy.portal.screens[item]}
                </button>
              ))}
            </div>
            <div className="phone-screen" key={screen}>
              {screen === "card" && (
                <>
                  <small>Melos</small>
                  <strong>{copy.portal.member}</strong>
                  <p>{copy.portal.plan}</p>
                </>
              )}
              {screen === "qr" && (
                <>
                  <div className="qr-box" aria-hidden="true" />
                  <p>{copy.portal.qrHint}</p>
                </>
              )}
              {screen === "book" && (
                <>
                  <small>{copy.portal.nextClass}</small>
                  <strong>{copy.portal.className}</strong>
                  <p>{copy.portal.member}</p>
                </>
              )}
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
