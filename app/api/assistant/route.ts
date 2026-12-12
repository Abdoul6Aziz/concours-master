import { NextResponse } from "next/server";
import { supabaseServer } from "@/lib/supabase-server";
export const runtime = "nodejs"; export const dynamic = "force-dynamic";
const SYSTEM = "Tu es l'assistant de révision de Concours Master, pour des candidats aux concours et examens du Burkina Faso. Réponds en français, de façon claire, courte et pédagogique (exemples simples, étapes). Tu aides à comprendre le cours et à corriger un raisonnement. Règles strictes : n'invente jamais de sujet officiel, de date, de quota, de statistique ou de règlement d'un concours ; si tu n'es pas sûr, dis-le et invite à vérifier auprès de l'organisme officiel ou du cours. Ne fais pas les devoirs notés à la place de l'étudiant sans expliquer la méthode.";
export async function POST(req: Request) {
  const sb = supabaseServer(); const { data: { user } } = await sb.auth.getUser();
  if (!user) return NextResponse.json({ error: "Connectez-vous pour utiliser l'assistant." }, { status: 401 });
  if (!process.env.ANTHROPIC_API_KEY) return NextResponse.json({ error: "Assistant non configuré par l'administrateur." }, { status: 503 });
  let body: any; try { body = await req.json(); } catch { return NextResponse.json({ error: "Requête invalide." }, { status: 400 }); }
  let msgs: { role: string; content: string }[] = (Array.isArray(body?.messages) ? body.messages : []).slice(-10)
    .filter((m: any) => (m?.role === "user" || m?.role === "assistant") && typeof m.content === "string" && m.content.trim())
    .map((m: any) => ({ role: m.role, content: m.content.slice(0, 2000) }));
  while (msgs.length && msgs[0].role !== "user") msgs.shift();
  if (!msgs.length || msgs[msgs.length - 1].role !== "user") return NextResponse.json({ error: "Message vide." }, { status: 400 });
  const { data: ok } = await sb.rpc("assistant_quota");
  if (!ok) return NextResponse.json({ error: "Limite atteinte : 20 messages par 24 h. Revenez demain." }, { status: 429 });
  try {
    const r = await fetch("https://api.anthropic.com/v1/messages", { method: "POST",
      headers: { "content-type": "application/json", "x-api-key": process.env.ANTHROPIC_API_KEY, "anthropic-version": "2023-06-01" },
      body: JSON.stringify({ model: process.env.ANTHROPIC_MODEL || "claude-sonnet-5-5", max_tokens: 800, system: SYSTEM, messages: msgs }) });
    const d = await r.json();
    if (!r.ok) return NextResponse.json({ error: "L'assistant est indisponible pour le moment." }, { status: 502 });
    const reply = (d.content ?? []).filter((b: any) => b.type === "text").map((b: any) => b.text).join("\n");
    return NextResponse.json({ reply });
  } catch { return NextResponse.json({ error: "Connexion impossible. Réessayez." }, { status: 502 }); }
}
