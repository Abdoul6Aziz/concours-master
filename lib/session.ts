import { supabaseServer } from "./supabase-server";
export async function currentUser() {
  const sb = supabaseServer(); const { data: { user } } = await sb.auth.getUser();
  if (!user) return { user: null, role: null as string | null, pseudo: undefined as string | undefined };
  const { data } = await sb.from("profiles").select("role,pseudo").eq("id", user.id).single();
  return { user, role: (data?.role ?? "etudiant") as string | null, pseudo: data?.pseudo as string | undefined };
}
