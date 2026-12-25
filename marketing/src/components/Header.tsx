import { Menu, X } from "lucide-react";
import { useState } from "react";
import { site } from "../content";
import { useLocale, type Language } from "../locale";
import { Icon } from "./Icon";

export function Header() {
  const { copy, language, setLanguage } = useLocale();
  const [open, setOpen] = useState(false);

  const links = [
    { href: "#flow", label: copy.nav.flow },
    { href: "#features", label: copy.nav.features },
    { href: "#bookings", label: copy.nav.bookings },
    { href: "#portal", label: copy.nav.portal },
  ];

  function chooseLanguage(next: Language) {
    setLanguage(next);
  }

  return (
    <header>
      <div className="wrap nav">
        <a className="brand" href="#top" onClick={() => setOpen(false)}>
          <span className="mark">M</span>
          {site.name}
        </a>
        <div className="nav-tools">
          <div className="lang" role="group" aria-label={copy.nav.language}>
            <button
              type="button"
              className={language === "el" ? "is-active" : undefined}
              onClick={() => chooseLanguage("el")}
            >
              ΕΛ
            </button>
            <button
              type="button"
              className={language === "en" ? "is-active" : undefined}
              onClick={() => chooseLanguage("en")}
            >
              EN
            </button>
          </div>
          <button
            type="button"
            className="menu-btn"
            aria-expanded={open}
            aria-controls="site-nav"
            aria-label={open ? copy.nav.close : copy.nav.menu}
            onClick={() => setOpen((value) => !value)}
          >
            <Icon icon={open ? X : Menu} />
          </button>
        </div>
        <nav id="site-nav" className={open ? "nav-links is-open" : "nav-links"}>
          {links.map((item) => (
            <a key={item.href} href={item.href} onClick={() => setOpen(false)}>
              {item.label}
            </a>
          ))}
          <a className="btn" href="#contact" onClick={() => setOpen(false)}>
            {copy.nav.demo}
          </a>
        </nav>
      </div>
    </header>
  );
}
