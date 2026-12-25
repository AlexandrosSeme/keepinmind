import { preview } from "../content";

export function ProductPreview() {
  return (
    <aside className="stage" aria-hidden="true">
      <div className="stage-top">
        <span>{preview.title}</span>
        <span className="pill">{preview.badge}</span>
      </div>
      <div className="stats">
        {preview.stats.map((stat) => (
          <div className="stat" key={stat.label}>
            <b>{stat.value}</b>
            <span>{stat.label}</span>
          </div>
        ))}
      </div>
      {preview.rows.map((row) => (
        <div className="row" key={row.name}>
          <div>
            <strong>{row.name}</strong>
            <small>{row.detail}</small>
          </div>
          <span className="ok">{row.status}</span>
        </div>
      ))}
    </aside>
  );
}
