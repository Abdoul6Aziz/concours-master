"use client";
import { useState } from "react";
type M = { role: "user" | "assistant"; content: string };
export default function Assistant() {
  const [msgs, setMsgs] = useState<M[]>([]); const [input, setInput] = useState(""); const [busy, setBusy] = useState(false); const [err, setErr] = useState("");
  async function send(e: React.FormEvent) {
    e.preventDefault(); const text = input.trim(); if (!text || busy) return;
    const next: M[] = [...msgs, { role: "user", content: text }]; setMsgs(next); setInput(""); setBusy(true); setErr("");
    try {
      const r = await fetch("/api/assistant", { method: "POST", headers: { "content-type": "application/json" }, body: JSON.stringify({ messages: next }) });
      const d = await r.json();
      if (!r.ok) setErr(r.status === 401 ? "Connectez-vous pour utiliser l'assistant." : d.error || "Erreur."); else setMsgs([...next, { role: "assistant", content: d.reply }]);
    } catch { setErr("Connexion impossible. Réessayez."); }
    setBusy(false);
  }
  return (<div className="space-y-4"><h1 className="text-2xl font-bold">Assistant de révision</h1>
    <p className="rounded-xl bg-white p-3 text-sm text-nuit/70">Posez une question de cours. L'assistant peut se tromper : vérifiez toujours avec vos cours. Il ne fournit pas de sujets officiels. Limite : 20 messages par 24 h.</p>
    <div className="space-y-3">{msgs.map((m, n) => (<div key={n} className={`whitespace-pre-wrap rounded-xl p-4 text-sm ${m.role === "user" ? "ml-8 bg-elec/10" : "mr-8 bg-white shadow-sm"}`}>{m.content}</div>))}{busy && <p className="text-sm text-nuit/60">L'assistant réfléchit…</p>}</div>
    {err && <p role="alert" className="text-red-600">{err}</p>}
    <form onSubmit={send} className="flex gap-2"><input value={input} onChange={e => setInput(e.target.value)} maxLength={2000} placeholder="Ex : Explique la différence entre TCP et UDP" className="flex-1 rounded-lg border border-nuit/20 p-3" /><button disabled={busy} className="rounded-lg bg-elec px-5 font-semibold text-white disabled:opacity-60">Envoyer</button></form></div>);
}
