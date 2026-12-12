"use client";
import { useState } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { supabaseBrowser } from "@/lib/supabase-browser";
import { safeNext } from "@/lib/utils";
export default function LoginForm() {
  const router = useRouter(); const sp = useSearchParams(); const next = safeNext(sp.get("next"));
  const [inscription, setInscription] = useState(sp.get("mode") === "inscription");
  const [email, setEmail] = useState(""); const [pwd, setPwd] = useState(""); const [pseudo, setPseudo] = useState("");
  const [msg, setMsg] = useState(""); const [busy, setBusy] = useState(false);
  async function submit(e: React.FormEvent) {
    e.preventDefault(); setBusy(true); setMsg(""); const sb = supabaseBrowser();
    if (inscription) {
      const { data, error } = await sb.auth.signUp({ email, password: pwd, options: { data: { pseudo }, emailRedirectTo: `${location.origin}/auth/callback?next=/dashboard` } });
      setBusy(false);
      if (error) return setMsg(error.message.includes("profiles_pseudo_key") ? "Ce pseudonyme est déjà pris." : error.message);
      if (data.session) { router.push(next); router.refresh(); return; }
      return setMsg("Compte créé. Vérifiez votre e-mail pour confirmer, puis connectez-vous.");
    }
    const { error } = await sb.auth.signInWithPassword({ email, password: pwd });
    setBusy(false);
    if (error) return setMsg(error.message === "Invalid login credentials" ? "E-mail ou mot de passe incorrect." : error.message);
    router.push(next); router.refresh();
  }
  async function reset() {
    if (!email) return setMsg("Saisissez votre e-mail d'abord.");
    const { error } = await supabaseBrowser().auth.resetPasswordForEmail(email, { redirectTo: `${location.origin}/auth/callback?next=/auth/update-password` });
    setMsg(error ? error.message : "E-mail de réinitialisation envoyé.");
  }
  const f = "w-full rounded-lg border border-nuit/20 p-3";
  return (<form onSubmit={submit} className="mx-auto mt-8 max-w-sm space-y-3 rounded-2xl bg-white p-6 shadow-sm">
    <h1 className="text-xl font-bold">{inscription ? "Créer un compte" : "Se connecter"}</h1>
    {inscription && <input className={f} placeholder="Pseudonyme (visible au classement)" value={pseudo} onChange={e => setPseudo(e.target.value)} required minLength={3} maxLength={30} />}
    <input className={f} type="email" placeholder="E-mail" value={email} onChange={e => setEmail(e.target.value)} required />
    <input className={f} type="password" minLength={8} placeholder="Mot de passe (8 caractères min.)" value={pwd} onChange={e => setPwd(e.target.value)} required />
    <button disabled={busy} className="w-full rounded-lg bg-elec p-3 font-semibold text-white disabled:opacity-60">{busy ? "Patientez…" : inscription ? "Créer mon compte" : "Me connecter"}</button>
    {msg && <p role="alert" className="text-sm text-violet">{msg}</p>}
    <div className="flex justify-between text-sm"><button type="button" onClick={() => setInscription(!inscription)} className="underline">{inscription ? "J'ai déjà un compte" : "Créer un compte"}</button>{!inscription && <button type="button" onClick={reset} className="underline">Mot de passe oublié</button>}</div>
  </form>);
}
