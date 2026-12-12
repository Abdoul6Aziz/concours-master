import { supabaseServer } from "@/lib/supabase-server";
export default async function Dashboard() {
  const sb = supabaseServer(); const { data: { user } } = await sb.auth.getUser();
  const [{ data: p }, { data: at }] = await Promise.all([
    sb.from("profiles").select("pseudo").eq("id", user!.id).single(),
    sb.from("attempts").select("id,mode,score,total,created_at,concours(nom)").order("created_at", { ascending: false }).limit(50)]);
  const done = (at ?? []).filter(a => a.total);
  const avg = done.length ? Math.round(done.reduce((s, a) => s + (a.score! / a.total!) * 100, 0) / done.length) : null;
  const k = (l: string, v: string) => (<div className="rounded-xl bg-white p-5 shadow-sm"><p className="text-sm text-nuit/60">{l}</p><p className="text-2xl font-bold">{v}</p></div>);
  return (<div className="space-y-6"><h1 className="text-2xl font-bold">Bonjour {p?.pseudo}</h1>
    <div className="grid gap-4 sm:grid-cols-3">{k("QCM réalisés", String(done.length))}{k("Score moyen", avg === null ? "—" : `${avg} %`)}{k("Questions traitées", String(done.reduce((s, a) => s + a.total!, 0)))}</div>
    <h2 className="font-semibold">Historique des tentatives</h2>
    {!done.length ? <p className="rounded-xl bg-white p-6 text-nuit/70">Aucune tentative pour l'instant. Lancez un QCM depuis la page Concours.</p> :
      <ul className="space-y-2">{done.map(a => (<li key={a.id} className="flex justify-between rounded-lg bg-white p-3 text-sm"><span>{(a.concours as any)?.nom} · {a.mode}</span><span className="font-semibold">{a.score}/{a.total}</span></li>))}</ul>}</div>);
}
