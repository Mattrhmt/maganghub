import fs from "fs/promises";
import path from "path";
import { NextResponse } from "next/server";
import { getAdminSession } from "@/lib/auth";
import { getDbPool } from "@/lib/db";
import { getPageSettings } from "@/lib/portal-data";

export const runtime = "nodejs";
const MAX_DOC_BYTES = 10 * 1024 * 1024; // 10 MB

export async function POST(request: Request) {
  const session = await getAdminSession();
  if (!session) {
    return NextResponse.json({ error: "Unauthorized" }, { status: 401 });
  }

  try {
    const formData = await request.formData();
    const target = String(formData.get("target") || "").trim();
    const file = formData.get("file");

    if (target !== "stage1" && target !== "stage2") {
      return NextResponse.json(
        { error: "Target dokumen harus 'stage1' atau 'stage2'." },
        { status: 400 }
      );
    }

    if (!(file instanceof File) || file.size === 0) {
      return NextResponse.json(
        { error: "Mohon pilih file PDF untuk diunggah." },
        { status: 400 }
      );
    }

    if (file.size > MAX_DOC_BYTES) {
      return NextResponse.json(
        { error: "Ukuran file PDF maksimal 10 MB." },
        { status: 400 }
      );
    }

    const buffer = Buffer.from(await file.arrayBuffer());
    const isPdfMagic = buffer.subarray(0, 5).toString("ascii") === "%PDF-";
    const isPdfExt = file.name.toLowerCase().endsWith(".pdf");
    if (!isPdfMagic || !isPdfExt) {
      return NextResponse.json(
        { error: "File yang diunggah harus berformat PDF yang valid." },
        { status: 400 }
      );
    }

    const docsDir = path.join(process.cwd(), "storage", "docs");
    await fs.mkdir(docsDir, { recursive: true });

    const prefix = target === "stage1" ? "ketentuan-seleksi" : "info-wawancara";
    const savedFileName = `${prefix}-${Date.now()}.pdf`;
    await fs.writeFile(path.join(docsDir, savedFileName), buffer);

    const column = target === "stage1" ? "stage1_rules_pdf" : "stage2_info_pdf";
    const pool = getDbPool();
    await pool.query(`UPDATE page_settings SET ${column} = ? WHERE id = 1`, [
      savedFileName,
    ]);

    const updated = await getPageSettings();
    return NextResponse.json({
      success: true,
      filename: savedFileName,
      settings: updated,
    });
  } catch (err) {
    console.error("POST /api/admin/settings/upload error:", err);
    return NextResponse.json(
      { error: "Gagal mengunggah dokumen PDF." },
      { status: 500 }
    );
  }
}
