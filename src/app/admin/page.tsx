import { redirect } from "next/navigation";
import { getAdminSession } from "@/lib/auth";
import { getPageSettings, getPositions, getSubmissions } from "@/lib/portal-data";
import AdminDashboard from "@/components/AdminDashboard";

export const dynamic = "force-dynamic";

export default async function AdminPage() {
  const session = await getAdminSession();
  if (!session) {
    redirect("/admin/login");
  }

  const [settings, positions, submissions] = await Promise.all([
    getPageSettings(),
    getPositions(),
    getSubmissions(),
  ]);

  return (
    <AdminDashboard
      initialSettings={settings}
      positions={positions}
      initialSubmissions={submissions}
      adminUsername={session.sub}
    />
  );
}
