"use client";
import { useState } from "react";
import { useRouter } from "next/navigation";
import { supabaseBrowser } from "@/lib/supabase-browser";
const inp = "w-full rounded-lg border border-nuit/20 p-2 text-sm"; const btn = "rounded-lg bg-elec px-3 py-2 text-sm font-semibold text-white disabled:opacity-60"; const ghost = "rounded-lg border border-nuit/30 px-3 py-1 text-sm";
function must(r: { error: { message: string } | null }) { if (r.error) throw new Error(r.error.message); }
function useRun() {
  const router = useRouter(); const [busy, setBusy] = useState(false); const [msg, setMsg] = useState("");
  async function run(fn: () => Promise<string | void>, confirmText?: string) {
    if (confirmText && !confirm(confirmText)) return; setBusy(true); setMsg("");
    try { const m = await fn(); setMsg(m || "Enregistré."); router.refresh(); } catch (e: any) { setMsg("Erreur : " + (e?.message ?? "inconnue")); }
    setBusy(false);
  }
  return { busy, msg, run };
}
const Msg = ({ m }: { m: string }) => (m ? <p role="status" className="text-sm text-violet">{m}</p> : null);

export function NouveauConcours() {
  const { busy, msg, run } = useRun(); const [nom, setNom] = useState(""); const [domaine, setDomaine] = useState(""); const [description, setDescription] = useState("");
  return (<form className="space-y-2" onSubmit={e => { e.preventDefault(); run(async () => { must(await supabaseBrowser().from("concours").insert({ nom, domaine, description })); setNom(""); setDomaine(""); setDescription(""); }); }}>
    <input className={inp} placeholder="Nom du concours" value={nom} onChange={e => setNom(e.target.value)} required /><input className={inp} placeholder="Domaine (ex : Santé, Éducation, Informatique)" value={domaine} onChange={e => setDomaine(e.target.value)} />
    <textarea className={inp} placeholder="Description" value={description} onChange={e => setDescription(e.target.value)} rows={2} /><button disabled={busy} className={btn}>Créer (non publié)</button><Msg m={msg} /></form>);
}

export function ConcoursEdit({ c }: { c: { id: string; nom: string; domaine: string | null; description: string | null; conditions: string | null; publie: boolean } }) {
  const { busy, msg, run } = useRun(); const [v, setV] = useState({ nom: c.nom, domaine: c.domaine ?? "", description: c.description ?? "", conditions: c.conditions ?? "", publie: c.publie });
  return (<form className="space-y-2" onSubmit={e => { e.preventDefault(); run(async () => must(await supabaseBrowser().from("concours").update(v).eq("id", c.id))); }}>
    <input className={inp} value={v.nom} onChange={e => setV({ ...v, nom: e.target.value })} required /><input className={inp} placeholder="Domaine" value={v.domaine} onChange={e => setV({ ...v, domaine: e.target.value })} />
    <textarea className={inp} placeholder="Description" rows={2} value={v.description} onChange={e => setV({ ...v, description: e.target.value })} /><textarea className={inp} placeholder="Conditions de participation (à vérifier auprès de la source officielle)" rows={2} value={v.conditions} onChange={e => setV({ ...v, conditions: e.target.value })} />
    <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={v.publie} onChange={e => setV({ ...v, publie: e.target.checked })} /> Publié (visible par les candidats)</label><button disabled={busy} className={btn}>Enregistrer</button><Msg m={msg} /></form>);
}

export function PublieToggle({ table, id, publie }: { table: "questions" | "lecons" | "fiches" | "concours"; id: string; publie: boolean }) {
  const { busy, run } = useRun();
  return <button disabled={busy} className={ghost} onClick={() => run(async () => must(await supabaseBrowser().from(table).update({ publie: !publie }).eq("id", id)))}>{publie ? "Dépublier" : "Publier"}</button>;
}
export function Supprimer({ table, id, path }: { table: string; id: string; path?: string }) {
  const { busy, msg, run } = useRun();
  return <><button disabled={busy} className={`${ghost} text-red-600`} onClick={() => run(async () => { const sb = supabaseBrowser(); if (path) await sb.storage.from("fiches").remove([path]); must(await sb.from(table).delete().eq("id", id)); }, "Supprimer définitivement ?")}>Supprimer</button><Msg m={msg} /></>;
}

function useAdd(table: string, field: string, parent: string, extra?: Record<string, unknown>) {
  const { busy, msg, run } = useRun(); const [v, setV] = useState("");
  const submit = (e: React.FormEvent) => { e.preventDefault(); run(async () => { must(await supabaseBrowser().from(table).insert({ [field]: parent, ...(extra ?? {}), ...(table === "matieres" ? { nom: v } : { titre: v }) })); setV(""); }); };
  return { busy, msg, v, setV, submit };
}
export function AjoutMatiere({ concoursId }: { concoursId: string }) {
  const a = useAdd("matieres", "concours_id", concoursId);
  return <form onSubmit={a.submit} className="flex gap-2"><input className={inp} placeholder="Nouvelle matière (ex : Mathématiques)" value={a.v} onChange={e => a.setV(e.target.value)} required /><button disabled={a.busy} className={btn}>Ajouter</button><Msg m={a.msg} /></form>;
}
export function AjoutChapitre({ matiereId, position }: { matiereId: string; position: number }) {
  const a = useAdd("chapitres", "matiere_id", matiereId, { position });
  return <form onSubmit={a.submit} className="flex gap-2"><input className={inp} placeholder="Nouveau chapitre" value={a.v} onChange={e => a.setV(e.target.value)} required /><button disabled={a.busy} className={btn}>+</button><Msg m={a.msg} /></form>;
}

export function LeconForm({ chapitreId, position, lecon }: { chapitreId: string; position?: number; lecon?: { id: string; titre: string; contenu: string; publie: boolean } }) {
  const { busy, msg, run } = useRun(); const [titre, setTitre] = useState(lecon?.titre ?? ""); const [contenu, setContenu] = useState(lecon?.contenu ?? ""); const [publie, setPublie] = useState(lecon?.publie ?? false);
  return (<form className="space-y-2" onSubmit={e => { e.preventDefault(); run(async () => { const sb = supabaseBrowser();
    if (lecon) must(await sb.from("lecons").update({ titre, contenu, publie }).eq("id", lecon.id));
    else { must(await sb.from("lecons").insert({ chapitre_id: chapitreId, titre, contenu, publie, position: position ?? 0 })); setTitre(""); setContenu(""); } }); }}>
    <input className={inp} placeholder="Titre de la leçon" value={titre} onChange={e => setTitre(e.target.value)} required />
    <textarea className={inp} rows={8} placeholder={"Contenu (Markdown simple : # Titre, ## Sous-titre, - liste, **gras**)"} value={contenu} onChange={e => setContenu(e.target.value)} />
    <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={publie} onChange={e => setPublie(e.target.checked)} /> Publiée</label><button disabled={busy} className={btn}>{lecon ? "Enregistrer la leçon" : "Ajouter la leçon"}</button><Msg m={msg} /></form>);
}

type Item = { question?: unknown; options?: unknown; correct?: unknown; explanation?: unknown };
async function insertQuestion(concoursId: string, matiereId: string | null, it: { enonce: string; explication: string | null; opts: { t: string; c: boolean }[]; publie: boolean; difficulte?: number }) {
  const sb = supabaseBrowser();
  const { data: q, error } = await sb.from("questions").insert({ concours_id: concoursId, matiere_id: matiereId, enonce: it.enonce, explication: it.explication, multiple: it.opts.filter(o => o.c).length > 1, difficulte: it.difficulte ?? 1, publie: it.publie }).select("id").single();
  if (error || !q) throw new Error(error?.message ?? "Échec");
  const r = await sb.from("options").insert(it.opts.map(o => ({ question_id: q.id, texte: o.t, is_correct: o.c })));
  if (r.error) { await sb.from("questions").delete().eq("id", q.id); throw new Error(r.error.message); }
}
export function QuestionForm({ concoursId, matieres }: { concoursId: string; matieres: { id: string; nom: string }[] }) {
  const { busy, msg, run } = useRun(); const blank = () => [0, 1, 2, 3].map(() => ({ t: "", c: false }));
  const [enonce, setEnonce] = useState(""); const [expl, setExpl] = useState(""); const [opts, setOpts] = useState(blank()); const [mat, setMat] = useState(""); const [dif, setDif] = useState(1); const [publie, setPublie] = useState(false);
  return (<form className="space-y-2" onSubmit={e => { e.preventDefault(); run(async () => {
    const o = opts.map(x => ({ t: x.t.trim(), c: x.c })).filter(x => x.t); if (o.length < 2 || !o.some(x => x.c)) throw new Error("Au moins 2 choix et 1 bonne réponse.");
    await insertQuestion(concoursId, mat || null, { enonce: enonce.trim(), explication: expl.trim() || null, opts: o, publie, difficulte: dif }); setEnonce(""); setExpl(""); setOpts(blank()); }); }}>
    <textarea className={inp} rows={3} placeholder="Énoncé de la question" value={enonce} onChange={e => setEnonce(e.target.value)} required />
    {opts.map((o, i) => (<div key={i} className="flex items-center gap-2"><input type="checkbox" title="Bonne réponse" checked={o.c} onChange={e => setOpts(opts.map((x, j) => j === i ? { ...x, c: e.target.checked } : x))} /><input className={inp} placeholder={`Choix ${String.fromCharCode(97 + i)} (cochez si correct)`} value={o.t} onChange={e => setOpts(opts.map((x, j) => j === i ? { ...x, t: e.target.value } : x))} /></div>))}
    <button type="button" className={ghost} onClick={() => setOpts([...opts, { t: "", c: false }])}>+ choix</button>
    <textarea className={inp} rows={2} placeholder="Explication (affichée après correction)" value={expl} onChange={e => setExpl(e.target.value)} />
    <div className="flex flex-wrap gap-2"><select className={inp + " w-auto"} value={mat} onChange={e => setMat(e.target.value)}><option value="">Matière : aucune</option>{matieres.map(m => <option key={m.id} value={m.id}>{m.nom}</option>)}</select>
      <select className={inp + " w-auto"} value={dif} onChange={e => setDif(Number(e.target.value))}><option value={1}>Facile</option><option value={2}>Moyen</option><option value={3}>Difficile</option></select>
      <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={publie} onChange={e => setPublie(e.target.checked)} /> Publier</label></div>
    <button disabled={busy} className={btn}>Ajouter la question</button><Msg m={msg} /></form>);
}

export function ImportJson({ concoursId }: { concoursId: string }) {
  const { busy, msg, run } = useRun(); const [json, setJson] = useState(""); const [publie, setPublie] = useState(false);
  return (<form className="space-y-2" onSubmit={e => { e.preventDefault(); run(async () => {
    let items: Item[]; try { items = JSON.parse(json); } catch { throw new Error("JSON invalide."); } if (!Array.isArray(items)) throw new Error("Le JSON doit être un tableau.");
    let n = 0;
    for (const it of items) {
      const opts = (Array.isArray(it.options) ? it.options : []).map(x => String(x).trim()); const good = (Array.isArray(it.correct) ? it.correct : []).map(Number);
      const o = opts.map((t, i) => ({ t, c: good.includes(i) })).filter(x => x.t); const enonce = String(it.question ?? "").trim();
      if (!enonce || o.length < 2 || !o.some(x => x.c)) continue;
      await insertQuestion(concoursId, null, { enonce, explication: it.explanation ? String(it.explanation) : null, opts: o, publie }); n++;
    }
    return `${n} question(s) importée(s) sur ${items.length}.`; }); }}>
    <p className="text-sm text-nuit/60">Collez le JSON produit par une IA ou un tableur. <code>correct</code> = index des bonnes réponses, à partir de 0. Relisez toujours avant de publier.</p>
    <textarea className={inp + " font-mono"} rows={6} placeholder={'[{"question":"...","options":["a","b","c","d"],"correct":[1],"explanation":"..."}]'} value={json} onChange={e => setJson(e.target.value)} required />
    <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={publie} onChange={e => setPublie(e.target.checked)} /> Publier directement</label><button disabled={busy} className={btn}>Importer</button><Msg m={msg} /></form>);
}

export function FicheUpload({ concoursId }: { concoursId: string }) {
  const { busy, msg, run } = useRun(); const [titre, setTitre] = useState(""); const [file, setFile] = useState<File | null>(null); const [publie, setPublie] = useState(false);
  return (<form className="space-y-2" onSubmit={e => { e.preventDefault(); run(async () => {
    if (!file) throw new Error("Choisissez un PDF."); if (file.type !== "application/pdf") throw new Error("Seuls les PDF sont acceptés."); if (file.size > 10 * 1024 * 1024) throw new Error("PDF trop lourd (10 Mo max).");
    const sb = supabaseBrowser(); const path = `${concoursId}/${Date.now()}-${file.name.replace(/[^a-zA-Z0-9._-]/g, "_")}`;
    const up = await sb.storage.from("fiches").upload(path, file, { contentType: "application/pdf" }); if (up.error) throw new Error(up.error.message);
    const ins = await sb.from("fiches").insert({ concours_id: concoursId, titre, fichier_path: path, publie }); if (ins.error) { await sb.storage.from("fiches").remove([path]); throw new Error(ins.error.message); }
    setTitre(""); setFile(null); }); }}>
    <input className={inp} placeholder="Titre de la fiche" value={titre} onChange={e => setTitre(e.target.value)} required /><input type="file" accept="application/pdf" onChange={e => setFile(e.target.files?.[0] ?? null)} className="text-sm" />
    <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={publie} onChange={e => setPublie(e.target.checked)} /> Publier</label><button disabled={busy} className={btn}>Envoyer la fiche</button><Msg m={msg} /></form>);
}
