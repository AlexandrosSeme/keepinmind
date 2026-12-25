import { ArrowRight } from "lucide-react";
import { useLocale } from "../locale";
import { Icon } from "./Icon";
import { HeroSlideshow } from "./HeroSlideshow";
import { LiveDesk } from "./LiveDesk";

export function Hero() {
  const { copy } = useLocale();

  return (
    <section className="hero">
      <HeroSlideshow />
      <div className="wrap hero-grid">
        <div className="hero-copy">
          <p className="eyebrow">{copy.hero.eyebrow}</p>
          <h1>{copy.hero.title}</h1>
          <p className="lead">{copy.hero.lead}</p>
          <div className="hero-actions">
            <a className="btn" href="#contact">
              {copy.hero.primary}
            </a>
            <a className="btn btn-ghost" href="#flow">
              {copy.hero.secondary}
              <Icon icon={ArrowRight} size={16} />
            </a>
          </div>
        </div>
        <div className="hero-visual">
          <img src="/gym/cables.jpg" alt={copy.photos.cables} />
          <LiveDesk />
        </div>
      </div>
    </section>
  );
}
