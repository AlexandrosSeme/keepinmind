import { contact, site } from "../content";

const mailto = `mailto:${site.contactEmail}?subject=${encodeURIComponent(site.contactSubject)}`;

export function Contact() {
  return (
    <section id="contact">
      <div className="wrap cta">
        <div>
          <p className="eyebrow">{contact.eyebrow}</p>
          <h2>
            {contact.title[0]}
            <br />
            {contact.title[1]}
          </h2>
          <p>{contact.text}</p>
        </div>
        <a className="btn btn-dark" href={mailto}>
          {contact.action}
        </a>
      </div>
    </section>
  );
}
