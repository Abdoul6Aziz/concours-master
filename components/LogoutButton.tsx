"use client";
import { useRouter } from "next/navigation";
import { supabaseBrowser } from "@/lib/supabase-browser";
export default function LogoutButton() {
  const router = useRouter();
  return <button onClick={async () => { await supabaseBrowser().auth.signOut(); router.push("/"); router.refresh(); }} className="rounded-full border border-white/40 px-3 py-1">Déconnexion</button>;
}
