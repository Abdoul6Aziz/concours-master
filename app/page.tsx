import Link from "next/link";
export default function Home() {
  return (<div className="space-y-10 py-8">
    <section className="rounded-3xl bg-nuit p-8 text-white md:p-14">
      <h1 className="max-w-xl text-4xl font-bold md:text-5xl">Préparez votre concours, question après question.</h1>
      <p className="mt-4 max-w-lg text-white/80">QCM corrigés, examens blancs chronométrés et suivi de votre progression, pensés pour les candidats du Burkina Faso.</p>
      <div className="mt-6 flex flex-wrap gap-3"><Link href="/login?mode=inscription" className="rounded-full bg-elec px-5 py-3 font-semibold">Commencer gratuitement</Link><Link href="/concours" className="rounded-full border border-white/40 px-5 py-3">Découvrir les concours</Link></div>
    </section>
    <section className="grid gap-4 md:grid-cols-3">
      {[["QCM en 3 modes","Apprentissage, entraînement ou examen : choisissez la correction immédiate ou finale."],["Examens blancs","Chronomètre, sauvegarde automatique et soumission à la fin du temps."],["Suivi réel","Score moyen et historique calculés à partir de vos tentatives."]].map(([t,d])=>(<div key={t} className="rounded-xl bg-white p-5 shadow-sm"><h2 className="font-semibold">{t}</h2><p className="mt-2 text-sm text-nuit/70">{d}</p></div>))}
    </section></div>);
}
