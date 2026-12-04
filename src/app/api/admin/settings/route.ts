import { NextResponse } from "next/server";
import { getAdminSession } from "@/lib/auth";
import { getDbPool } from "@/lib/db";
import { getPageSettings } from "@/lib/portal-data";

export const dynamic = "force-dynamic";

export async function GET() {
  const session = await getAdminSession();
  if (!session) {
    return NextResponse.json({ error: "Unauthorized" }, { status: 401 });
  }

  try {
    const settings = await getPageSettings();
    return NextResponse.json({ settings });
  } catch (err) {
    console.error("GET /api/admin/settings error:", err);
    return NextResponse.json({ error: "Gagal memuat pengaturan." }, { status: 500 });
  }
}

export async function PUT(request: Request) {
  const session = await getAdminSession();
  if (!session) {
    return NextResponse.json({ error: "Unauthorized" }, { status: 401 });
  }

  try {
    const body = (await request.json()) as Record<string, unknown>;
    const headerTitle = String(body.header_title || "").trim();
    const headerSubtitle = String(body.header_subtitle || "").trim();
    const stage1Label = String(body.stage1_label || "").trim();
    const isFormOpen = Boolean(body.is_form_open) ? 1 : 0;
    const stage2Label = String(body.stage2_label || "").trim();
    const zoomUrl = String(body.zoom_url || "").trim();
    const isZoomActive = Boolean(body.is_zoom_active) ? 1 : 0;
    const contactInfo = String(body.contact_info || "").trim();

    if (!headerTitle || !stage1Label || !stage2Label) {
      return NextResponse.json(
        { error: "Judul utama serta label Tahap 1 & Tahap 2 wajib diisi." },
        { status: 400 }
      );
    }

    const pool = getDbPool();
    await pool.query(
      `UPDATE page_settings
       SET header_title = ?,
           header_subtitle = ?,
           stage1_label = ?,
           is_form_open = ?,
           stage2_label = ?,
           zoom_url = ?,
           is_zoom_active = ?,
           contact_info = ?
       WHERE id = 1`,
      [
        headerTitle,
        headerSubtitle,
        stage1Label,
        isFormOpen,
        stage2Label,
        zoomUrl,
        isZoomActive,
        contactInfo,
      ]
    );

    const updated = await getPageSettings();
    return NextResponse.json({ success: true, settings: updated });
  } catch (err) {
    console.error("PUT /api/admin/settings error:", err);
    return NextResponse.json({ error: "Gagal menyimpan pengaturan." }, { status: 500 });
  }
}
