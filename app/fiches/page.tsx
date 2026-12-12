import { supabaseServer } from "@/lib/supabase-server";
export default async function Fiches() {
  const sb = supabaseServer();
  const { data } = await sb.from("fiches").select("id,titre,fichier_path,concours(nom)").eq("publie", true).order("created_at", { ascending: false });
  const { data: urls } = await sb.storage.from("fiches").createSignedUrls((data ?? []).map(f => f.fichier_path), 3600);
  return (<div className="space-y-4"><h1 className="text-2xl font-bold">Fiches PDF</h1>
    {!data?.length && <p className="rounded-xl bg-white p-6 text-nuit/70">Aucune fiche publiée pour l'instant.</p>}
    <ul className="space-y-2">{data?.map((f: any, n) => (<li key={f.id} className="flex items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-sm"><span><b>{f.titre}</b><br /><span className="text-sm text-nuit/60">{f.concours?.nom}</span></span>
      {urls?.[n]?.signedUrl ? <a href={urls[n].signedUrl} target="_blank" rel="noopener" className="rounded-full bg-elec px-4 py-2 text-sm text-white">Télécharger</a> : <span className="text-sm text-nuit/50">Indisponible</span>}</li>))}</ul></div>);
}
