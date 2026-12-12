"use client";
import { useState } from "react";
import { useRouter } from "next/navigation";
import { supabaseBrowser } from "@/lib/supabase-browser";
export default function UpdatePassword() {
  const router = useRouter(); const [pwd, setPwd] = useState(""); const [msg, setMsg] = useState("");
  async function submit(e: React.FormEvent) {
    e.preventDefault(); const { error } = await supabaseBrowser().auth.updateUser({ password: pwd });
    if (error) return setMsg(error.message); router.push("/dashboard"); router.refresh();
  }
  return (<form onSubmit={submit} className="mx-auto mt-8 max-w-sm space-y-3 rounded-2xl bg-white p-6 shadow-sm">
    <h1 className="text-xl font-bold">Nouveau mot de passe</h1>
    <input type="password" minLength={8} required value={pwd} onChange={e => setPwd(e.target.value)} placeholder="Nouveau mot de passe (8 caractères min.)" className="w-full rounded-lg border border-nuit/20 p-3" />
    <button className="w-full rounded-lg bg-elec p-3 font-semibold text-white">Enregistrer</button>
    {msg && <p role="alert" className="text-sm text-violet">{msg}</p>}
  </form>);
}
