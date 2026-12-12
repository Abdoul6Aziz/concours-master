import "./globals.css";
import Link from "next/link";
export const metadata = { title: "Concours Master — Préparez vos concours", description: "Cours, QCM et examens blancs pour les concours du Burkina Faso." };
export default function Root({ children }: { children: React.ReactNode }) {
  return (<html lang="fr"><body>
    <header className="bg-nuit text-white"><nav className="mx-auto flex max-w-5xl items-center justify-between p-4">
      <Link href="/" className="font-bold">Concours Master</Link>
      <div className="flex gap-4 text-sm"><Link href="/concours">Concours</Link><Link href="/dashboard">Tableau de bord</Link><Link href="/login" className="rounded-full bg-elec px-3 py-1">Connexion</Link></div>
    </nav></header>
    <main className="mx-auto max-w-5xl p-4">{children}</main>
    <footer className="mx-auto max-w-5xl p-6 text-sm text-nuit/60">© Concours Master. Les contenus marqués « exemple » ne sont pas des sujets officiels.</footer>
  </body></html>);
}
