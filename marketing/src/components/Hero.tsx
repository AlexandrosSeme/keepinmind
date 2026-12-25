import { hero } from "../content";
import { ProductPreview } from "./ProductPreview";

export function Hero() {
  return (
    <div className="wrap hero">
      <div>
        <p className="eyebrow">{hero.eyebrow}</p>
        <h1>
          {hero.title[0]}
          <br />
          {hero.title[1]}
          <br />
          <span>{hero.accent}</span>
        </h1>
        <p className="lead">{hero.lead}</p>
        <div className="hero-actions">
          <a className="btn" href="#contact">
            Κλείσε επίδειξη
          </a>
          <a className="btn btn-dark" href="#features">
            Δες τι κάνει
          </a>
        </div>
      </div>
      <ProductPreview />
    </div>
  );
}
