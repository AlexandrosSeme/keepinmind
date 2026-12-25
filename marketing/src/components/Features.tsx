import { features } from "../content";

export function Features() {
  return (
    <section id="features">
      <div className="wrap">
        <p className="eyebrow">{features.eyebrow}</p>
        <h2>
          {features.title[0]}
          <br />
          {features.title[1]}
        </h2>
        <div className="grid">
          {features.items.map((item) => (
            <article className="card" key={item.number}>
              <i>{item.number}</i>
              <h3>{item.title}</h3>
              <p>{item.text}</p>
            </article>
          ))}
        </div>
      </div>
    </section>
  );
}
