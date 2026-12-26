import { useState } from "react";
import { CalendarCheck, Check, Smartphone } from "lucide-react";
import { useLocale } from "../locale";

export function Bookings(){
  const {language,copy:{bookings:b,portal}}=useLocale(),gr=language==="el";
  const [day,change]=useState(0);
  const [taken,set]=useState<number[]>([]);
  const latest=b.classes[taken[0]];
  return <section id="bookings"><div className="wrap">
    <div className="split">
      <div><div className="kicker">{b.eyebrow}</div><h2>{b.title}</h2><p>{gr?"Δοκίμασε μια κράτηση και δες πώς εμφανίζεται στο κινητό του μέλους.":"Try a booking and see the member’s phone update."}</p>
      <div className="choices">{b.days.map((d,i)=><button key={d} onClick={()=>change(i)} aria-pressed={day===i}>{d}</button>)}</div>
      {b.classes.map((c,i)=>{
        if(c.day!==day)return null;
        const mine=taken.includes(i),left=c.max-c.spots-Number(mine);
        return <div key={i} className="lesson">
          <div className="between"><div><strong>{c.time} · {c.title}</strong><small>{c.coach} · {left?(gr?left===1?"Τελευταία θέση":left+" διαθέσιμες θέσεις":left+" left"):b.full}</small></div>
          <button className="btn" disabled={!mine&&!left} onClick={()=>set(mine?taken.filter(k=>k!==i):[i,...taken])}>{mine?(gr?"Ακύρωση":"Cancel"):left?b.book:b.full}</button></div>
          <progress value={c.max-left} max={c.max}/>
        </div>
      })}</div>
      <div className="deviceArea"><div className="device" aria-live="polite">
        <b>Melos</b><CalendarCheck size={42}/>
        <strong>{latest?b.booked:portal.nextClass}</strong>
        <div>{latest?<>{b.days[latest.day]} · {latest.time}<h3>{latest.title}</h3>{latest.coach}</>:portal.className}</div>
        <small>{taken.length? (gr?"Οι κρατήσεις μου":"My bookings")+" · "+taken.length:portal.member}</small>
      </div></div>
    </div>
    <div id="portal" className="split"><div><div className="kicker"><Smartphone size={17}/>{portal.eyebrow}</div><h2>{portal.title}</h2></div>
    <div>{portal.points.map(t=><div key={t} className="point"><Check size={19}/>{t}</div>)}</div></div>
  </div></section>
}
