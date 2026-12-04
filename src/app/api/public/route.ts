import { NextResponse } from "next/server";
import { getPageSettings, getPositions } from "@/lib/portal-data";

export const dynamic = "force-dynamic";

export async function GET() {
  try {
    const [settings, positions] = await Promise.all([
      getPageSettings(),
      getPositions(),
    ]);
    return NextResponse.json({ settings, positions });
  } catch (err) {
    console.error("GET /api/public error:", err);
    return NextResponse.json(
      { error: "Gagal memuat data portal. Pastikan MySQL lokal aktif." },
      { status: 500 }
    );
  }
}
