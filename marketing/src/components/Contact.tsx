import { useState, type FormEvent } from "react";
import { ArrowRight } from "lucide-react";
import { site } from "../content";
import { useLocale } from "../locale";

export function Contact(){
  const {language,copy:{contact:c}}=useLocale(),gr=language==="el";
  const [status,set]=useState("idle");
  const [draft,save]=useState("");
  const mail="mailto:"+site.contactEmail+"?subject="+encodeURIComponent(c.subject);
  const labels=gr?["Ονοματεπώνυμο","Γυμναστήριο","Email","Τηλέφωνο (προαιρετικό)"]:["Full name","Gym","Email","Phone (optional)"];
  async function submit(event:FormEvent<HTMLFormElement>){
    event.preventDefault();
    const fields=new FormData(event.currentTarget);
    save("&body="+encodeURIComponent(Array.from(fields.values(),(v,i)=>labels[i]+": "+v).join("\n")));
    set("sending");
    try{
      const response=await fetch(import.meta.env.VITE_DEMO_ENDPOINT || "/api/v1/demo-request",{
        method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},
        body:JSON.stringify(Object.fromEntries(fields)),signal:AbortSignal.timeout(12000)
      });
      if(!response.ok||!(await response.json()).sent)throw Error();
      set("sent");
    }catch{set("error")}
  }
  return <section id="contact"><div className="wrap split">
    <div><h2>{c.title}</h2><p>{c.text}</p><a href={mail}>{site.contactEmail}</a></div>
    {status==="sent"?<h3 role="status">{gr?"Ευχαριστούμε! Θα επικοινωνήσουμε μαζί σου.":"Thank you! We’ll be in touch."}</h3>:
    <form onSubmit={submit}>
      {["name","gym","email","phone"].map((key,i)=><label key={key}>{labels[i]}<input name={key} type={["text","text","email","tel"][i]} autoComplete={["name","organization","email","tel"][i]} required={i!==3} maxLength={i===3?40:150}/></label>)}
      <button className="btn" disabled={status==="sending"}>{status==="sending"?"…":c.action}<ArrowRight size={18}/></button>
      {status==="error"&&<div role="alert">{gr?"Η αποστολή απέτυχε. Έλεγξε τα στοιχεία ή ":"Could not send. Check your details or "}<a href={mail+draft}>{gr?"στείλε το αίτημα με email":"send by email"}</a>.</div>}
    </form>}
  </div></section>
}
