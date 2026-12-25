import { useLocale } from "../locale";

export function DashPeek() {
  const { copy } = useLocale();
  const rows = copy.live.desk.slice(0, 2);

  return (
    <div className="dash-peek" aria-hidden="true">
      <div className="dash-peek-bar">
        <span>Melos</span>
        <i />
      </div>
      <div className="dash-peek-stats">
        {copy.live.stats.map((stat) => (
          <div key={stat.label}>
            <b>{stat.value}</b>
          </div>
        ))}
      </div>
      {rows.map((row) => (
        <div className="dash-peek-row" key={row.name}>
          <span>{row.name}</span>
          <em>{row.status}</em>
        </div>
      ))}
    </div>
  );
}
