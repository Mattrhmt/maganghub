import fs from "fs/promises";
import path from "path";
import { NextResponse } from "next/server";

export const runtime = "nodejs";

export async function GET(
  _request: Request,
  context: { params: Promise<{ filename: string }> }
) {
  const { filename } = await context.params;
  const safeName = path.basename(filename);
  if (!safeName || !safeName.toLowerCase().endsWith(".pdf")) {
    return NextResponse.json({ error: "Dokumen tidak valid." }, { status: 400 });
  }

  const filePath = path.join(process.cwd(), "storage", "docs", safeName);
  try {
    const fileBuffer = await fs.readFile(filePath);
    return new NextResponse(fileBuffer, {
      status: 200,
      headers: {
        "Content-Type": "application/pdf",
        "Content-Disposition": `inline; filename="${safeName}"`,
        "Cache-Control": "public, max-age=300",
      },
    });
  } catch {
    return NextResponse.json({ error: "Dokumen tidak ditemukan." }, { status: 404 });
  }
}
