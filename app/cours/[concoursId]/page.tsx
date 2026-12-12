import Link from "next/link";
import { notFound } from "next/navigation";
import { supabaseServer } from "@/lib/supabase-server";
import { isUuid } from "@/lib/utils";
export default async function Cours({ params }: { params: { concoursId: string } }) {
  if (!isUuid(params.concoursId)) notFound();
  const sb = supabaseServer();
  const [{ data: c }, { data: mats }] = await Promise.all([
    sb.from("concours").select("nom,conditions").eq("id", params.concoursId).single(),
    sb.from("matieres").select("id,nom,chapitres(id,titre,position,lecons(id,titre,position))").eq("concours_id", params.concoursId).order("nom")]);
  if (!c) notFound();
  const sort = (a: any, b: any) => a.position - b.position;
  return (<div className="space-y-4"><Link href="/concours" className="text-sm underline">← Concours</Link><h1 className="text-2xl font-bold">{c.nom} — Cours</h1>
    {c.conditions && <p className="rounded-xl bg-white p-4 text-sm"><b>Conditions : </b>{c.conditions}</p>}
    {!mats?.length && <p className="rounded-xl bg-white p-6 text-nuit/70">Aucun cours publié pour ce concours pour l'instant.</p>}
    {mats?.map((m: any) => (<details key={m.id} className="rounded-xl bg-white p-4 shadow-sm" open><summary className="cursor-pointer font-semibold">{m.nom}</summary>
      <div className="mt-3 space-y-3">{[...(m.chapitres ?? [])].sort(sort).map((ch: any) => (<div key={ch.id}><p className="font-medium">{ch.titre}</p>
        <ul className="ml-4 list-disc text-sm">{[...(ch.lecons ?? [])].sort(sort).map((l: any) => (<li key={l.id}><Link className="text-elec underline" href={`/lecon/${l.id}`}>{l.titre}</Link></li>))}{!ch.lecons?.length && <li className="text-nuit/50">Bientôt disponible</li>}</ul></div>))}</div></details>))}
    <Link href={`/qcm/${params.concoursId}?mode=apprentissage`} className="inline-block rounded-full bg-elec px-4 py-2 text-white">S'exercer avec des QCM</Link></div>);
}
