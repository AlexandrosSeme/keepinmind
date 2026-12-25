import {
  CalendarCheck,
  IdCard,
  QrCode,
  UserCog,
  Users,
  Wallet,
} from "lucide-react";
import { useState } from "react";
import { useReveal } from "../hooks/useReveal";
import { useLocale } from "../locale";
import { Icon } from "./Icon";

const featureIcons = {
  members: Users,
  plans: IdCard,
  pay: Wallet,
  entry: QrCode,
  book: CalendarCheck,
  staff: UserCog,
} as const;

export function Features() {
  const { copy } = useLocale();
  const ref = useReveal<HTMLElement>();
  const [active, setActive] = useState(0);
  const current = copy.features.items[active] ?? copy.features.items[0];
  const CurrentIcon = featureIcons[current.id as keyof typeof featureIcons] ?? Users;

  return (
    <section id="features" className="reveal" ref={ref}>
      <div className="wrap">
        <p className="eyebrow">{copy.features.eyebrow}</p>
        <h2>{copy.features.title}</h2>
        <div className="feature-layout">
          <div className="feature-tabs">
            {copy.features.items.map((item, index) => {
              const FeatureIcon = featureIcons[item.id as keyof typeof featureIcons] ?? Users;
              return (
                <button
                  key={item.id}
                  type="button"
                  className={index === active ? "is-active" : undefined}
                  onClick={() => setActive(index)}
                >
                  <span className="icon-badge">
                    <Icon icon={FeatureIcon} />
                  </span>
                  <span>
                    <b>{item.title}</b>
                    <span>{item.text}</span>
                  </span>
                </button>
              );
            })}
          </div>
          <article className="feature-stage" key={current.id}>
            <img src="/gym/reception.jpg" alt={copy.photos.reception} />
            <span className="icon-badge">
              <Icon icon={CurrentIcon} size={20} />
            </span>
            <p className="eyebrow">{current.title}</p>
            <h3>{current.text}</h3>
          </article>
        </div>
      </div>
    </section>
  );
}
