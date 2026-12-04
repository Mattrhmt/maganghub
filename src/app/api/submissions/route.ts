import crypto from "crypto";
import fs from "fs/promises";
import path from "path";
import { NextResponse } from "next/server";
import type { RowDataPacket } from "mysql2";
import { getDbPool } from "@/lib/db";
import { getPageSettings } from "@/lib/portal-data";

export const runtime = "nodejs";
const MAX_PDF_BYTES = 5 * 1024 * 1024; // 5 MB

function generateReceiptCode(): string {
  const year = new Date().getFullYear();
  const rand = crypto.randomBytes(3).toString("hex").toUpperCase();
  return `MGH-${year}-${rand}`;
}

export async function POST(request: Request) {
  try {
    const settings = await getPageSettings();
    if (!settings.is_form_open) {
      return NextResponse.json(
        { error: "Maaf, formulir pendaftaran saat ini sedang ditutup." },
        { status: 403 }
      );
    }

    const formData = await request.formData();
    const fullName = String(formData.get("full_name") || "").trim();
    const nikOrRegNo = String(formData.get("nik_or_reg_no") || "").trim();
    const whatsapp = String(formData.get("whatsapp") || "").trim();
    const universityMajor = String(formData.get("university_major") || "").trim();
    const positionIdInput = Number(formData.get("position_id") || 1);
    const portfolioLink = String(formData.get("portfolio_link") || "").trim();
    const file = formData.get("file");

    if (!fullName || !nikOrRegNo || !whatsapp || !universityMajor) {
      return NextResponse.json(
        { error: "Semua kolom wajib (Nama, NIK/No. Reg, WhatsApp, Kampus & Jurusan) harus diisi." },
        { status: 400 }
      );
    }

    if (portfolioLink && !/^https?:\/\//i.test(portfolioLink)) {
      return NextResponse.json(
        { error: "Tautan portofolio harus diawali dengan http:// atau https://." },
        { status: 400 }
      );
    }

    const hasFile = file instanceof File && file.size > 0;
    if (!hasFile) {
      return NextResponse.json(
        { error: "Mohon unggah file PDF CV + Portofolio (maks. 5 MB)." },
        { status: 400 }
      );
    }

    const pool = getDbPool();
    const [posRows] = await pool.query<RowDataPacket[]>(
      "SELECT id, name FROM positions WHERE id = ? LIMIT 1",
      [positionIdInput]
    );
    const [fallbackRows] = posRows.length
      ? [posRows]
      : await pool.query<RowDataPacket[]>(
          "SELECT id, name FROM positions ORDER BY sort_order ASC, id ASC LIMIT 1"
        );
    if (!fallbackRows.length) {
      return NextResponse.json(
        { error: "Formasi belum tersedia di database." },
        { status: 400 }
      );
    }
    const positionId = Number(fallbackRows[0].id);
    const positionName = String(fallbackRows[0].name);

    let savedFileName: string | null = null;
    let originalFilename: string | null = null;

    if (hasFile) {
      if (file.size > MAX_PDF_BYTES) {
        return NextResponse.json(
          { error: "Ukuran file PDF melebihi batas maksimal 5 MB." },
          { status: 400 }
        );
      }

      const arrayBuffer = await file.arrayBuffer();
      const buffer = Buffer.from(arrayBuffer);

      // Verify PDF magic bytes (%PDF-)
      const isPdfMagic = buffer.subarray(0, 5).toString("ascii") === "%PDF-";
      const isPdfExt = file.name.toLowerCase().endsWith(".pdf");
      if (!isPdfMagic || !isPdfExt) {
        return NextResponse.json(
          { error: "File yang diunggah harus berformat PDF yang valid." },
          { status: 400 }
        );
      }

      const uploadDir = path.join(process.cwd(), "storage", "uploads");
      await fs.mkdir(uploadDir, { recursive: true });

      const idPrefix = crypto.randomUUID();
      savedFileName = `${idPrefix}.pdf`;
      originalFilename = path.basename(file.name).slice(0, 200);

      await fs.writeFile(path.join(uploadDir, savedFileName), buffer);
    }

    const submissionId = crypto.randomUUID();
    const receiptCode = generateReceiptCode();

    await pool.query(
      `INSERT INTO submissions
        (id, receipt_code, position_id, full_name, nik_or_reg_no, whatsapp, university_major, file_path, original_filename, portfolio_link)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      [
        submissionId,
        receiptCode,
        positionId,
        fullName,
        nikOrRegNo,
        whatsapp,
        universityMajor,
        savedFileName,
        originalFilename,
        portfolioLink || null,
      ]
    );

    return NextResponse.json(
      {
        success: true,
        receipt_code: receiptCode,
        position_name: positionName,
        full_name: fullName,
      },
      { status: 201 }
    );
  } catch (err) {
    console.error("POST /api/submissions error:", err);
    return NextResponse.json(
      { error: "Terjadi kesalahan saat menyimpan berkas. Silakan coba lagi." },
      { status: 500 }
    );
  }
}
