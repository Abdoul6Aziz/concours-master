"use client";
import { useEffect, useRef, useState } from "react";
import { supabaseBrowser } from "@/lib/supabase-browser";
type Q = { id: string; enonce: string; multiple: boolean; options: { id: string; texte: string }[] };
type Corr = { correct: boolean; bonnes: string[]; explication: string | null };
export default function Quiz({ concoursId, mode, questions, minutes }: { concoursId: string; mode: string; questions: Q[]; minutes: number }) {
  const key = `qcm:${concoursId}:${mode}`;
  const [i, setI] = useState(0); const [ans, setAns] = useState<Record<string, string[]>>({});
  const [left, setLeft] = useState(minutes * 60); const [res, setRes] = useState<any>(null);
  const [live, setLive] = useState<Record<string, Corr>>({}); const [err, setErr] = useState(""); const start = useRef(Date.now()); const sent = useRef(false);
  useEffect(() => { try { const s = localStorage.getItem(key); if (s) setAns(JSON.parse(s)); } catch {} }, [key]);
  useEffect(() => { try { localStorage.setItem(key, JSON.stringify(ans)); } catch {} }, [ans, key]); // sauvegarde automatique
  async function submit() {
    if (sent.current) return; sent.current = true; setErr("");
    const { data, error } = await supabaseBrowser().rpc("submit_attempt", { p_concours: concoursId, p_mode: mode, p_duree: Math.round((Date.now() - start.current) / 1000), p_answers: ans });
    if (error) { sent.current = false; return setErr("Envoi impossible : " + error.message); }
    try { localStorage.removeItem(key); } catch {} setRes(data);
  }
  useEffect(() => { if (!minutes || res) return; const t = setInterval(() => setLeft(l => l - 1), 1000); return () => clearInterval(t); }, [minutes, res]);
  useEffect(() => { if (minutes && left <= 0) submit(); }, [left]); // soumission automatique
  const q = questions[i];
  async function pick(oid: string) {
    if (live[q.id]) return;
    const cur = ans[q.id] ?? []; const next = q.multiple ? (cur.includes(oid) ? cur.filter(x => x !== oid) : [...cur, oid]) : [oid];
    setAns({ ...ans, [q.id]: next });
    if (mode === "apprentissage") { const { data } = await supabaseBrowser().rpc("check_question", { p_q: q.id, p_sel: next }); if (data && !q.multiple) setLive(l => ({ ...l, [q.id]: data })); }
  }
  async function validate() { const { data } = await supabaseBrowser().rpc("check_question", { p_q: q.id, p_sel: ans[q.id] ?? [] }); if (data) setLive(l => ({ ...l, [q.id]: data })); }
  if (res) return (<div className="space-y-4"><h1 className="text-2xl font-bold">Résultat : {res.score}/{res.total}</h1>
    {questions.map(qq => { const d = res.details.find((x: any) => x.question_id === qq.id); return (<div key={qq.id} className="rounded-xl bg-white p-4"><p className="font-medium">{qq.enonce}</p>
      <p className={d?.correct ? "text-reussite" : "text-red-600"}>{d?.correct ? "Correct" : "Incorrect"}</p>
      <ul className="mt-2 text-sm">{qq.options.map(o => (<li key={o.id} className={d?.bonnes.includes(o.id) ? "font-semibold text-reussite" : (ans[qq.id] ?? []).includes(o.id) ? "text-red-600" : ""}>{o.texte}</li>))}</ul>
      {d?.explication && <p className="mt-2 rounded bg-clair p-2 text-sm">{d.explication}</p>}</div>); })}</div>);
  const c = live[q.id]; const sel = ans[q.id] ?? [];
  return (<div className="space-y-4">
    <div className="flex items-center justify-between text-sm"><span>Question {i + 1}/{questions.length} · mode {mode}</span>{minutes > 0 && <span className="rounded-full bg-nuit px-3 py-1 text-white" aria-live="off">{String(Math.max(0, Math.floor(left / 60))).padStart(2, "0")}:{String(Math.max(0, left % 60)).padStart(2, "0")}</span>}</div>
    <div className="rounded-xl bg-white p-5 shadow-sm"><p className="font-semibold">{q.enonce}</p>{q.multiple && <p className="text-xs text-nuit/60">Plusieurs réponses possibles.</p>}
      <div className="mt-3 space-y-2">{q.options.map(o => { const bon = c?.bonnes.includes(o.id); return (<button key={o.id} onClick={() => pick(o.id)} aria-pressed={sel.includes(o.id)} className={`w-full rounded-lg border p-3 text-left ${bon ? "border-reussite bg-reussite/10" : c && sel.includes(o.id) ? "border-red-500 bg-red-50" : sel.includes(o.id) ? "border-elec bg-elec/10" : "border-nuit/20"}`}>{o.texte}</button>); })}</div>
      {mode === "apprentissage" && q.multiple && !c && <button onClick={validate} className="mt-3 rounded-lg bg-violet px-4 py-2 text-white">Valider</button>}
      {c && <p className="mt-3 rounded bg-clair p-3 text-sm"><b>{c.correct ? "Bonne réponse." : "Réponse incorrecte."}</b> {c.explication}</p>}</div>
    {err && <p role="alert" className="text-red-600">{err}</p>}
    <div className="flex justify-between"><button disabled={i === 0} onClick={() => setI(i - 1)} className="rounded-lg border border-nuit/30 px-4 py-2 disabled:opacity-40">Précédent</button>
      {i < questions.length - 1 ? <button onClick={() => setI(i + 1)} className="rounded-lg bg-elec px-4 py-2 text-white">Suivant</button>
        : <button onClick={() => { if (confirm("Soumettre vos réponses ?")) submit(); }} className="rounded-lg bg-reussite px-4 py-2 text-white">Terminer et corriger</button>}</div></div>);
}
