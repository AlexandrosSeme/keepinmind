import { CalendarDays, DoorOpen, Monitor, Moon } from "lucide-react";
import { useReveal } from "../hooks/useReveal";
import { useLocale } from "../locale";
import { DashPeek } from "./DashPeek";
import { Icon } from "./Icon";

const steps = [
  { icon: DoorOpen, image: "/gym/entrance.jpg", photo: "entrance" },
  { icon: Monitor, image: "/gym/reception.jpg", photo: "reception" },
  { icon: CalendarDays, image: "/gym/studio.jpg", photo: "studio" },
  { icon: Moon, image: "/gym/weights.jpg", photo: "weights" },
] as const;

export function Flow() {
  const { copy } = useLocale();
  const ref = useReveal<HTMLElement>();

  return (
    <section id="flow" className="reveal" ref={ref}>
      <div className="wrap">
        <p className="eyebrow">{copy.flow.eyebrow}</p>
        <h2>{copy.flow.title}</h2>
        <div className="flow-grid">
          {copy.flow.steps.map((step, index) => {
            const visual = steps[index] ?? steps[0];
            return (
              <article className="flow-card" key={step.title}>
                <div className="flow-photo">
                  <img src={visual.image} alt={copy.photos[visual.photo]} />
                  {index === 1 ? <DashPeek /> : null}
                </div>
                <div className="flow-card-body">
                  <span className="icon-badge">
                    <Icon icon={visual.icon} />
                  </span>
                  <small>{String(index + 1).padStart(2, "0")}</small>
                  <h3>{step.title}</h3>
                  <p>{step.text}</p>
                </div>
              </article>
            );
          })}
        </div>
      </div>
    </section>
  );
}
