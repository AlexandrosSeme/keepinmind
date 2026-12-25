import { ArrowRight } from "lucide-react";
import { site } from "../content";
import { useReveal } from "../hooks/useReveal";
import { useLocale } from "../locale";
import { Icon } from "./Icon";

export function Contact() {
  const { copy } = useLocale();
  const ref = useReveal<HTMLElement>();
  const mailto = `mailto:${site.contactEmail}?subject=${encodeURIComponent(copy.contact.subject)}`;

  return (
    <section id="contact" className="reveal" ref={ref}>
      <div className="wrap cta">
        <div>
          <p className="eyebrow">{copy.contact.eyebrow}</p>
          <h2>{copy.contact.title}</h2>
          <p>{copy.contact.text}</p>
        </div>
        <a className="btn btn-dark" href={mailto}>
          {copy.contact.action}
          <Icon icon={ArrowRight} size={16} />
        </a>
      </div>
    </section>
  );
}
