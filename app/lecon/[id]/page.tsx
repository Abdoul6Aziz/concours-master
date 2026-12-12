import Link from "next/link";
import { notFound } from "next/navigation";
import { supabaseServer } from "@/lib/supabase-server";
import { isUuid } from "@/lib/utils";
import Markdown from "@/components/Markdown";
export default async function Lecon({ params }: { params: { id: string } }) {
  if (!isUuid(params.id)) notFound();
  const { data: l } = await supabaseServer().from("lecons").select("titre,contenu,chapitres(titre,matieres(nom,concours_id))").eq("id", params.id).single();
  if (!l) notFound();
  const ch: any = l.chapitres; const mat = ch?.matieres;
  return (<article className="space-y-4 rounded-2xl bg-white p-6 shadow-sm">
    {mat && <Link href={`/cours/${mat.concours_id}`} className="text-sm underline">← {mat.nom} · {ch.titre}</Link>}
    <h1 className="text-2xl font-bold">{l.titre}</h1><Markdown text={l.contenu} />
    {mat && <Link href={`/qcm/${mat.concours_id}?mode=apprentissage`} className="inline-block rounded-full bg-elec px-4 py-2 text-white">S'exercer avec des QCM</Link>}</article>);
}
