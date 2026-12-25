import { nav, site } from "../content";

export function Header() {
  return (
    <header>
      <div className="wrap nav">
        <a className="brand" href="#top">
          <span className="mark">M</span>
          {site.name}
        </a>
        <nav className="nav-links">
          {nav.map((item) => (
            <a key={item.href} href={item.href}>
              {item.label}
            </a>
          ))}
          <a className="btn" href="#contact">
            Κλείσε επίδειξη
          </a>
        </nav>
      </div>
    </header>
  );
}
