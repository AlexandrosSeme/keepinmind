import { CalendarDays, Clock3 } from "lucide-react";
import { useMemo, useState } from "react";
import { useReveal } from "../hooks/useReveal";
import { useLocale } from "../locale";
import { Icon } from "./Icon";

export function Bookings() {
  const { copy } = useLocale();
  const ref = useReveal<HTMLElement>();
  const [day, setDay] = useState(0);
  const [taken, setTaken] = useState<Record<string, boolean>>({});

  const classes = useMemo(
    () => copy.bookings.classes.filter((item) => item.day === day),
    [copy.bookings.classes, day],
  );

  return (
    <section id="bookings" className="reveal" ref={ref}>
      <div className="wrap bookings-layout">
        <div>
          <p className="eyebrow">{copy.bookings.eyebrow}</p>
          <h2>{copy.bookings.title}</h2>
          <p className="section-lead">{copy.bookings.text}</p>
          <div className="day-row">
            {copy.bookings.days.map((label, index) => (
              <button
                key={label}
                type="button"
                className={day === index ? "is-active" : undefined}
                onClick={() => setDay(index)}
              >
                {label}
              </button>
            ))}
          </div>
          <div className="class-list">
            {classes.map((item) => {
              const key = `${item.day}-${item.time}-${item.title}`;
              const spots = item.spots + (taken[key] ? 1 : 0);
              const full = spots >= item.max;
              return (
                <article className="class-card" key={key}>
                  <div className="class-title">
                    <span className="icon-badge">
                      <Icon icon={Clock3} size={16} />
                    </span>
                    <div>
                      <strong>
                        {item.time} · {item.title}
                      </strong>
                      <small>
                        {copy.bookings.coach} {item.coach}
                      </small>
                    </div>
                  </div>
                  <div className="class-meta">
                    <span>
                      {spots}/{item.max} {copy.bookings.spots}
                    </span>
                    <button
                      type="button"
                      className="btn"
                      disabled={full || taken[key]}
                      onClick={() => setTaken((current) => ({ ...current, [key]: true }))}
                    >
                      {taken[key] ? copy.bookings.booked : full ? copy.bookings.full : copy.bookings.book}
                    </button>
                  </div>
                </article>
              );
            })}
          </div>
        </div>
        <figure className="photo-card">
          <img src="/gym/studio.jpg" alt={copy.photos.studio} />
          <figcaption>
            <Icon icon={CalendarDays} />
            {copy.nav.bookings}
          </figcaption>
        </figure>
      </div>
    </section>
  );
}
