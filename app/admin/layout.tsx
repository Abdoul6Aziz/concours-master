import Link from "next/link";
import { redirect } from "next/navigation";
import { currentUser } from "@/lib/session";
export default async function AdminLayout({ children }: { children: React.ReactNode }) {
  const { user, role } = await currentUser();
  if (!user) redirect("/login?next=/admin");
  if (role !== "admin" && role !== "editeur") redirect("/dashboard");
  return (<div className="space-y-4"><div className="flex items-center justify-between rounded-xl bg-white p-3 text-sm shadow-sm"><b>Espace {role === "admin" ? "administrateur" : "éditeur"}</b><Link href="/admin" className="underline">Tous les concours</Link></div>{children}</div>);
}
