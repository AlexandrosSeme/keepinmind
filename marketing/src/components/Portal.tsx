import { portal } from "../content";

export function Portal() {
  return (
    <section id="portal">
      <div className="wrap split">
        <div className="panel">
          <p className="eyebrow">{portal.eyebrow}</p>
          <h2>
            {portal.title[0]}
            <br />
            {portal.title[1]}
          </h2>
          <p>{portal.text}</p>
        </div>
        <ul className="list">
          {portal.points.map((point) => (
            <li key={point}>{point}</li>
          ))}
        </ul>
      </div>
    </section>
  );
}
