import { supabaseServer } from "@/lib/supabase-server";
import Quiz from "@/components/Quiz";
export default async function Page({ params, searchParams }: { params: { concoursId: string }; searchParams: { mode?: string; n?: string; min?: string } }) {
  const sb = supabaseServer();
  const { data: qs } = await sb.from("questions").select("id,enonce,multiple").eq("concours_id", params.concoursId).eq("publie", true);
  if (!qs?.length) return <p className="rounded-xl bg-white p-6">Aucune question publiée pour ce concours pour l'instant.</p>;
  const n = Math.min(Number(searchParams.n) || 20, qs.length);
  const picked = [...qs].sort(() => Math.random() - 0.5).slice(0, n);
  const { data: opts } = await sb.from("options_public").select("id,question_id,texte").in("question_id", picked.map(q => q.id));
  const questions = picked.map(q => ({ ...q, options: (opts ?? []).filter(o => o.question_id === q.id).sort(() => Math.random() - 0.5) }));
  const mode = (["apprentissage", "entrainement", "examen"].includes(searchParams.mode ?? "") ? searchParams.mode : "entrainement") as string;
  return <Quiz concoursId={params.concoursId} mode={mode} questions={questions} minutes={mode === "examen" ? Number(searchParams.min) || 30 : 0} />;
}
