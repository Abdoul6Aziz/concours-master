import Link from "next/link";
import { notFound } from "next/navigation";
import { supabaseServer } from "@/lib/supabase-server";
import { isUuid } from "@/lib/utils";
import { AjoutChapitre, AjoutMatiere, ConcoursEdit, FicheUpload, ImportJson, LeconForm, PublieToggle, QuestionForm, Supprimer } from "@/components/admin/forms";
export default async function AdminConcours({ params }: { params: { id: string } }) {
  if (!isUuid(params.id)) notFound();
  const sb = supabaseServer(); const { data: c } = await sb.from("concours").select("*").eq("id", params.id).single(); if (!c) notFound();
  const [{ data: mats }, { data: qs }, { data: fiches }] = await Promise.all([
    sb.from("matieres").select("id,nom,chapitres(id,titre,position,lecons(id,titre,contenu,publie,position))").eq("concours_id", c.id).order("nom"),
    sb.from("questions").select("id,enonce,publie,options(id,texte,is_correct)").eq("concours_id", c.id).order("id").limit(300),
    sb.from("fiches").select("id,titre,fichier_path,publie").eq("concours_id", c.id).order("created_at", { ascending: false })]);
  const sec = "space-y-3 rounded-xl bg-white p-5 shadow-sm"; const pos = (a: any, b: any) => a.position - b.position;
  return (<div className="space-y-6"><Link href="/admin" className="text-sm underline">← Concours</Link><h1 className="text-2xl font-bold">{c.nom}</h1>
    <section className={sec}><h2 className="font-semibold">Informations</h2><ConcoursEdit c={c} /></section>

    <section className={sec}><h2 className="font-semibold">Cours (matières, chapitres, leçons)</h2><AjoutMatiere concoursId={c.id} />
      {mats?.map((m: any) => (<div key={m.id} className="space-y-2 rounded-lg border border-nuit/10 p-3"><div className="flex items-center justify-between"><b>{m.nom}</b><Supprimer table="matieres" id={m.id} /></div>
        {[...(m.chapitres ?? [])].sort(pos).map((ch: any) => (<div key={ch.id} className="ml-3 space-y-2 border-l-2 border-elec/30 pl-3"><div className="flex items-center justify-between"><span className="font-medium">{ch.titre}</span><Supprimer table="chapitres" id={ch.id} /></div>
          {[...(ch.lecons ?? [])].sort(pos).map((l: any) => (<details key={l.id} className="rounded bg-clair p-2 text-sm"><summary className="cursor-pointer">{l.titre} {l.publie ? "" : "(brouillon)"}</summary><div className="mt-2 space-y-2"><LeconForm chapitreId={ch.id} lecon={l} /><Supprimer table="lecons" id={l.id} /></div></details>))}
          <details className="text-sm"><summary className="cursor-pointer text-elec">+ Ajouter une leçon</summary><div className="mt-2"><LeconForm chapitreId={ch.id} position={(ch.lecons?.length ?? 0) + 1} /></div></details></div>))}
        <AjoutChapitre matiereId={m.id} position={(m.chapitres?.length ?? 0) + 1} /></div>))}</section>

    <section className={sec}><h2 className="font-semibold">Ajouter une question</h2><QuestionForm concoursId={c.id} matieres={(mats ?? []).map((m: any) => ({ id: m.id, nom: m.nom }))} /></section>
    <section className={sec}><h2 className="font-semibold">Importer des questions (JSON)</h2><ImportJson concoursId={c.id} /></section>
    <section className={sec}><h2 className="font-semibold">Questions ({qs?.length ?? 0})</h2>
      {qs?.map((q: any, n) => (<details key={q.id} className="rounded-lg border border-nuit/10 p-3 text-sm"><summary className="cursor-pointer">{n + 1}. {q.enonce} <i className="text-nuit/50">{q.publie ? "" : "(brouillon)"}</i></summary>
        <ul className="my-2 ml-4 list-disc">{q.options?.map((o: any) => <li key={o.id} className={o.is_correct ? "font-semibold text-reussite" : ""}>{o.texte}{o.is_correct ? " ✓" : ""}</li>)}</ul>
        <div className="flex gap-2"><PublieToggle table="questions" id={q.id} publie={q.publie} /><Supprimer table="questions" id={q.id} /></div></details>))}</section>
    <section className={sec}><h2 className="font-semibold">Fiches PDF</h2><FicheUpload concoursId={c.id} />
      {fiches?.map((f: any) => (<div key={f.id} className="flex items-center justify-between gap-2 text-sm"><span>{f.titre} {f.publie ? "" : "(brouillon)"}</span><span className="flex gap-2"><PublieToggle table="fiches" id={f.id} publie={f.publie} /><Supprimer table="fiches" id={f.id} path={f.fichier_path} /></span></div>))}</section></div>);
}
