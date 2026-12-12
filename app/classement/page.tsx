import { supabaseServer } from "@/lib/supabase-server";
import { isUuid } from "@/lib/utils";
export default async function Classement({ searchParams }: { searchParams: { c?: string } }) {
  const sb = supabaseServer(); const c = searchParams.c && isUuid(searchParams.c) ? searchParams.c : null;
  const [{ data: list }, { data: rows, error }] = await Promise.all([
    sb.from("concours").select("id,nom").eq("publie", true).order("nom"),
    sb.rpc("get_classement", { p_concours: c })]);
  return (<div className="space-y-4"><h1 className="text-2xl font-bold">Classement</h1>
    <form className="flex gap-2"><select name="c" defaultValue={c ?? ""} className="flex-1 rounded-lg border border-nuit/20 bg-white p-3"><option value="">Tous les concours</option>{list?.map(x => <option key={x.id} value={x.id}>{x.nom}</option>)}</select><button className="rounded-lg bg-elec px-4 text-white">Filtrer</button></form>
    <p className="text-sm text-nuit/60">Moyenne des tentatives (entraînement et examen) d'au moins 5 questions. Les pseudonymes sont publics.</p>
    {error && <p role="alert">Classement indisponible. Connectez-vous puis réessayez.</p>}
    {!rows?.length && !error && <p className="rounded-xl bg-white p-6 text-nuit/70">Pas encore de résultats. Soyez le premier !</p>}
    {!!rows?.length && <div className="overflow-x-auto rounded-xl bg-white shadow-sm"><table className="w-full text-sm"><thead><tr className="text-left text-nuit/60"><th className="p-3">#</th><th>Pseudo</th><th>Moyenne</th><th>Tentatives</th><th>Questions</th></tr></thead>
      <tbody>{rows.map((r: any, n: number) => (<tr key={n} className="border-t border-nuit/10"><td className="p-3 font-semibold">{n + 1}</td><td>{r.pseudo}</td><td className="font-semibold">{r.moyenne} %</td><td>{r.tentatives}</td><td>{r.questions}</td></tr>))}</tbody></table></div>}</div>);
}
