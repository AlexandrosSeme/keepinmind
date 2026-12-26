import { useState } from "react";
import { ArrowRight, ArrowUpRight, CalendarDays, ChartNoAxesCombined, ChevronRight, CirclePlay, CreditCard, Globe, LayoutDashboard, Menu, Plus, ScanLine, Settings, Users, Wallet, X, ContactRound } from "lucide-react";
import { QRCodeSVG } from "qrcode.react";
import { useLocale } from "./locale";
import { Contact } from "./components/Contact";
import { Bookings } from "./components/Bookings";

const icons = [Users, CreditCard, Wallet, ScanLine, CalendarDays, ContactRound];
function Brand(){
  return <a className="brand" href="#top"><svg width="40" height="32" viewBox="0 0 42 32" fill="currentColor" aria-hidden="true"><path d="M0 30 9 2h9l3 15L33 2h9l-9 28h-9l4-13-10 12h-4l-2-12-4 13Z"/></svg>Melos</a>
}

function Nav(){
  const {copy:{nav},language,setLanguage}=useLocale();
  const [open,toggle]=useState(false);
  return <header onKeyDown={e=>{if(e.key==="Escape") toggle(false)}}>
    <div className="wrap bar" onClick={e=>{if((e.target as Element).closest("a"))toggle(false)}}>
      <Brand/>
      <nav className={open?"open":""}>
        <a href="#features">{nav.features}</a><a href="#flow">{language==="el"?"Είσοδος QR":"QR entry"}</a>
        <a href="#bookings">{nav.bookings}</a><a href="#portal">{nav.portal}</a><a href="#faq">FAQ</a>
        <button aria-label={nav.language} onClick={()=>setLanguage(language==="el"?"en":"el")}><Globe size={16}/>{language==="el"?"EN":"ΕΛ"}</button>
      </nav>
      <a className="btn" href="#contact">{nav.demo}<ArrowUpRight size={17}/></a>
      <button className="menu" aria-label={open?nav.close:nav.menu} aria-expanded={open} onClick={()=>toggle(!open)}>{open?<X/>:<Menu/>}</button>
    </div>
  </header>
}

function Dashboard(){
  const {copy:{live},language}=useLocale();
  const [tab,select]=useState<keyof typeof live.tabs>("desk");
  const paths=["0,31 11,24 21,27 32,14 44,20 56,12 69,17 78,8 88,11 100,2","0,30 10,20 22,24 33,10 45,17 56,12 67,23 80,17 90,18 100,5","0,30 14,27 22,19 36,23 49,13 61,18 74,7 85,12 100,4"];
  return <div className="stage">
    <div className="board">
      <aside aria-hidden="true"><b>M</b>{[LayoutDashboard,Users,ScanLine,CalendarDays,Wallet,ChartNoAxesCombined,Settings].map((Icon,i)=><Icon key={i}/>)}</aside>
      <div className="workspace">
        <div className="between"><strong>{live.title}</strong><small className="online">{language==="el"?"Δείγμα":"Demo"}</small></div>
        <div className="metrics">{live.stats.map(({label,value},i)=><div key={label}>{label}<b>{value}</b>
          <svg viewBox="0 0 100 36" aria-hidden="true"><polyline points={paths[i]} stroke="currentColor" strokeWidth="3" fill="none" strokeLinejoin="round"/></svg>
        </div>)}</div>
        <div className="tabs">{(Object.keys(live.tabs) as (keyof typeof live.tabs)[]).map(k=><button key={k} aria-pressed={tab===k} onClick={()=>select(k)}>{live.tabs[k]}</button>)}</div>
        <div className="roster">{live[tab].map((r,i)=><div key={r.name}><b>{r.name[0]}</b><span>{r.name}<small>{r.detail}</small></span><em className={"tone"+i}>{r.status}</em></div>)}</div>
      </div>
    </div>
    <div className="pass"><strong>Melos</strong><QRCodeSVG value="MELOS-DEMO" size={104} marginSize={2}/><b>{language==="el"?"Μαρία Κ.":"Maria K."}</b><small>{language==="el"?"Κάρτα μέλους":"Member pass"}</small></div>
  </div>
}

function Features({idx,select}:{idx:number;select:(index:number)=>void}){
  const {copy:{features:f},language}=useLocale();

  const item=f.items[idx], Icon=icons[idx];
  const preview=<div className="preview">
    <div className="sheet"><Icon/><h3>{item.title}</h3><p>{item.text}</p>
    {f.preview[item.id as keyof typeof f.preview].map(r=><div key={r.name} className="between record"><span>{r.name}<small>{r.detail}</small></span><em>{r.status}</em></div>)}</div>
  </div>;
  return <section id="features"><div className="wrap">
    <div className="kicker">{f.eyebrow}</div><h2>{language==="el"?"Το Melos στην πράξη":"Explore Melos"}</h2>
    <div className="featureGrid"><div>{f.items.map((row,i)=>{
      const Symbol=icons[i];
      return <div key={row.id}><button aria-pressed={idx===i} onClick={()=>select(i)}><Symbol/>{row.title}<ChevronRight/></button>
      {idx===i&&<div className="compact">{preview}</div>}</div>
    })}</div><div className="wide">{preview}</div></div>
  </div></section>
}

function Entry(){
  const {language,copy}=useLocale(), gr=language==="el";
  const [state,set]=useState(0);
  const labels=gr?["Ενεργή","Λήγει σύντομα","Ληγμένη"]:["Active","Expiring","Expired"];
  return <section id="flow" className="dark"><div className="wrap split">
    <div><div className="kicker">{gr?"Είσοδος με QR":"QR entry"}</div><h2>{gr?"Μία σάρωση και ξέρεις ποιος μπαίνει.":"Check membership in a single scan."}</h2>
      <p>{copy.flow.steps[0].text}</p><div className="choices">{labels.map((v,i)=><button key={v} aria-pressed={state===i} onClick={()=>set(i)}>{v}</button>)}</div></div>
    <div className="scan" aria-live="polite"><QRCodeSVG size={110} value="MELOS-DEMO" marginSize={2}/><div>
      <em className={"tone"+state}>{labels[state]}</em><h3>{copy.live.desk[0].name}</h3>
      {state===2?(gr?"Δεν επιτρέπεται η είσοδος":"Entry denied"):(gr?"Επιτρέπεται η είσοδος":"Entry allowed")}
      <small>{[copy.portal.plan,copy.live.desk[1].detail,copy.live.floor[2].detail][state]}</small></div></div>
  </div></section>
}

export default function App(){
  const {language,copy:{hero,features}}=useLocale(),gr=language==="el";
  const [idx,select]=useState(0);
  const faq=gr?[
    ["Τι χρειάζομαι για τον έλεγχο εισόδου;","Χρησιμοποίησε κάμερα ή σαρωτή QR με σύνδεση USB. Μπορείς επίσης να πληκτρολογήσεις τον κωδικό μέλους."],
    ["Πώς κλείνουν θέση τα μέλη;","Συνδέονται στον χώρο μέλους με αριθμό κινητού και PIN, επιλέγουν μάθημα και κλείνουν θέση. Από εκεί μπορούν και να ακυρώσουν την κράτηση."],
    ["Πόσο κοστίζει το Melos;","Επικοινώνησε μαζί μας για να συζητήσουμε τις ανάγκες του γυμναστηρίου σου και το κόστος."]]:
    [["What do I need for check-in?","Use a camera or a USB QR scanner, or enter the member code manually."],["How do members book?","Members sign in with their phone number and PIN to book or cancel a class."],["How much does Melos cost?","Get in touch to discuss your gym’s needs and pricing."]];
  return <div id="top"><Nav/><main>
    <section className="hero dark"><div className="wrap split">
      <div><div className="kicker">{hero.eyebrow}</div>
      <h1>{gr?"Όλο το γυμναστήριό σου σε ":"Your entire gym in "}<span>{gr?"μία εφαρμογή.":"one app."}</span></h1>
      <p>{gr?"Διαχειρίσου μέλη, συνδρομές και πληρωμές. Έλεγξε την είσοδο με QR και οργάνωσε μαθήματα και κρατήσεις από ένα σημείο.":"Manage memberships and payments, scan QR passes and organise classes and bookings in one place."}</p>
      <div className="actions"><a className="btn" href="#contact">{hero.primary}<ArrowRight size={19}/></a><a href="#features"><CirclePlay size={21}/>{hero.secondary}</a></div></div>
      <Dashboard/>
    </div></section>
    <div className="strip"><div className="wrap">{[0,1,3,4,2].map(i=>{const Icon=icons[i];return <a key={i} onClick={()=>select(i)} href={i===3?"#flow":i===4?"#bookings":"#features"}><Icon/>{features.items[i].title.split(" &")[0]}</a>})}</div></div>
    <Features idx={idx} select={select}/><Entry/><Bookings/>
    <section id="faq"><div className="wrap split"><h2>{gr?"Συχνές ερωτήσεις":"Frequently asked questions"}</h2><div>{faq.map(([q,a])=><details key={q}><summary>{q}<Plus size={20}/></summary><p>{a}</p></details>)}</div></div></section>
    <Contact/>
  </main><footer><div className="wrap between"><Brand/><a href="#top">↑ {gr?"Αρχή":"Top"}</a></div></footer></div>
}
