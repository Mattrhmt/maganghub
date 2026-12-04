import { NextResponse } from "next/server";
import { getAdminSession } from "@/lib/auth";
import { getSubmissions } from "@/lib/portal-data";

export const dynamic = "force-dynamic";

export async function GET(request: Request) {
  const session = await getAdminSession();
  if (!session) {
    return NextResponse.json({ error: "Unauthorized" }, { status: 401 });
  }

  try {
    const { searchParams } = new URL(request.url);
    const positionIdParam = searchParams.get("position_id");
    const search = searchParams.get("search");
    const positionId = positionIdParam ? Number(positionIdParam) : null;

    const submissions = await getSubmissions({
      positionId: positionId && !Number.isNaN(positionId) ? positionId : null,
      search,
    });

    return NextResponse.json({ submissions });
  } catch (err) {
    console.error("GET /api/admin/submissions error:", err);
    return NextResponse.json({ error: "Gagal memuat daftar pelamar." }, { status: 500 });
  }
}
