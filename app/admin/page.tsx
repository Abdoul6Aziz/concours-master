import Link from "next/link";
import { supabaseServer } from "@/lib/supabase-server";
import { NouveauConcours, PublieToggle } from "@/components/admin/forms";
export default async function Admin() {
  const { data } = await supabaseServer().from("concours").select("id,nom,domaine,publie,questions(count)").order("nom");
  return (<div className="space-y-6"><section className="space-y-2 rounded-xl bg-white p-5 shadow-sm"><h2 className="font-semibold">Nouveau concours</h2><NouveauConcours /></section>
    <section className="space-y-2"><h2 className="font-semibold">Concours ({data?.length ?? 0})</h2>
      {data?.map((c: any) => (<div key={c.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white p-4 shadow-sm"><div><Link href={`/admin/concours/${c.id}`} className="font-medium underline">{c.nom}</Link><p className="text-sm text-nuit/60">{c.domaine} · {c.questions?.[0]?.count ?? 0} question(s) · {c.publie ? "publié" : "brouillon"}</p></div><PublieToggle table="concours" id={c.id} publie={c.publie} /></div>))}</section></div>);
}
