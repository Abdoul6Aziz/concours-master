import Link from "next/link";
import { supabaseServer } from "@/lib/supabase-server";
export default async function Concours({ searchParams }: { searchParams: { q?: string } }) {
  const sb = supabaseServer(); let req = sb.from("concours").select("id,nom,domaine,description").eq("publie", true).order("nom");
  if (searchParams.q) req = req.ilike("nom", `%${searchParams.q}%`);
  const { data, error } = await req;
  return (<div className="space-y-4"><h1 className="text-2xl font-bold">Concours</h1>
    <form><input name="q" defaultValue={searchParams.q} placeholder="Rechercher un concours" className="w-full rounded-lg border border-nuit/20 p-3" /></form>
    {error && <p role="alert">Impossible de charger les concours. Réessayez.</p>}
    {!data?.length && !error && <p className="rounded-xl bg-white p-6 text-nuit/70">Aucun concours publié pour l'instant. Un administrateur peut en ajouter depuis Supabase (table « concours »).</p>}
    <div className="grid gap-4 md:grid-cols-2">{data?.map(c => (<div key={c.id} className="rounded-xl bg-white p-5 shadow-sm"><h2 className="font-semibold">{c.nom}</h2><p className="text-sm text-nuit/60">{c.domaine}</p><p className="mt-2 text-sm">{c.description}</p>
      <div className="mt-3 flex gap-2 text-sm"><Link className="rounded-full bg-elec px-3 py-1 text-white" href={`/qcm/${c.id}?mode=apprentissage`}>Apprendre</Link><Link className="rounded-full bg-violet px-3 py-1 text-white" href={`/qcm/${c.id}?mode=examen`}>Examen blanc</Link></div></div>))}</div></div>);
}
