import PortalClient from "@/components/PortalClient";
import { getPageSettings, getPositions } from "@/lib/portal-data";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  const [settings, positions] = await Promise.all([
    getPageSettings(),
    getPositions(),
  ]);

  return <PortalClient settings={settings} positions={positions} />;
}
