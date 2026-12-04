import { NextResponse } from "next/server";
import { getAdminSession } from "@/lib/auth";
import { getSubmissions } from "@/lib/portal-data";

export const dynamic = "force-dynamic";

function csvEscape(value: string | null | undefined): string {
  const str = String(value ?? "");
  if (/[",\r\n]/.test(str)) {
    return `"${str.replace(/"/g, '""')}"`;
  }
  return str;
}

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

    const headers = [
      "No. Bukti",
      "Tanggal Kirim",
      "Formasi",
      "Nama Lengkap",
      "NIK / No. Registrasi",
      "WhatsApp",
      "Kampus & Jurusan",
      "File PDF",
      "Link Portofolio",
    ];

    const lines = [
      headers.map(csvEscape).join(","),
      ...submissions.map((s) =>
        [
          s.receipt_code,
          new Date(s.created_at).toLocaleString("id-ID", { timeZone: "Asia/Makassar" }),
          s.position_name,
          s.full_name,
          s.nik_or_reg_no,
          s.whatsapp,
          s.university_major,
          s.original_filename || s.file_path || "-",
          s.portfolio_link || "-",
        ]
          .map(csvEscape)
          .join(",")
      ),
    ];

    // UTF-8 BOM so Microsoft Excel opens Indonesian characters cleanly
    const csvContent = "\uFEFF" + lines.join("\r\n");
    const dateStamp = new Date().toISOString().slice(0, 10);

    return new NextResponse(csvContent, {
      status: 200,
      headers: {
        "Content-Type": "text/csv; charset=utf-8",
        "Content-Disposition": `attachment; filename="rekap-pelamar-maganghub-bps-barru-${dateStamp}.csv"`,
      },
    });
  } catch (err) {
    console.error("GET /api/admin/submissions/export error:", err);
    return NextResponse.json({ error: "Gagal mengekspor data." }, { status: 500 });
  }
}
