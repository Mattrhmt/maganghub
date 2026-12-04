import type { RowDataPacket } from "mysql2";
import { getDbPool } from "./db";
import type { PageSettings, Position, Submission } from "./types";

const DEFAULT_SETTINGS: PageSettings = {
  id: 1,
  header_title: "MagangHub BPS Kabupaten Barru",
  header_subtitle: "Seleksi Formasi Asistensi Publisitas dan Kehumasan — BPS Kabupaten Barru",
  stage1_label: "Seleksi Portofolio & Berkas: 31 Juli - 3 Agustus 2026",
  stage1_rules_content:
    "Dokumen PDF ketentuan seleksi belum diunggah oleh panitia.",
  stage1_rules_pdf: null,
  is_form_open: true,
  stage2_label: "Seleksi Wawancara: 4 Agustus 2026",
  stage2_info_content:
    "Dokumen PDF informasi seleksi wawancara belum diunggah oleh panitia.",
  stage2_info_pdf: null,
  zoom_url: "https://zoom.us",
  is_zoom_active: false,
  contact_info: "Narahubung Panitia: WA 0812-3456-7890 | bps7311@bps.go.id",
};

export async function getPageSettings(): Promise<PageSettings> {
  const pool = getDbPool();
  const [rows] = await pool.query<RowDataPacket[]>(
    "SELECT * FROM page_settings WHERE id = 1 LIMIT 1"
  );
  if (!rows.length) return DEFAULT_SETTINGS;
  const row = rows[0];
  return {
    id: Number(row.id),
    header_title: String(row.header_title),
    header_subtitle: String(row.header_subtitle),
    stage1_label: String(row.stage1_label),
    stage1_rules_content: String(row.stage1_rules_content),
    stage1_rules_pdf: row.stage1_rules_pdf ? String(row.stage1_rules_pdf) : null,
    is_form_open: Boolean(row.is_form_open),
    stage2_label: String(row.stage2_label),
    stage2_info_content: String(row.stage2_info_content),
    stage2_info_pdf: row.stage2_info_pdf ? String(row.stage2_info_pdf) : null,
    zoom_url: String(row.zoom_url),
    is_zoom_active: Boolean(row.is_zoom_active),
    contact_info: String(row.contact_info || DEFAULT_SETTINGS.contact_info),
    updated_at: row.updated_at ? new Date(row.updated_at).toISOString() : undefined,
  };
}

export async function getPositions(): Promise<Position[]> {
  const pool = getDbPool();
  const [rows] = await pool.query<RowDataPacket[]>(
    "SELECT id, name, quota, notes, sort_order FROM positions ORDER BY sort_order ASC, id ASC"
  );
  return rows.map((row) => ({
    id: Number(row.id),
    name: String(row.name),
    quota: Number(row.quota),
    notes: row.notes ? String(row.notes) : null,
    sort_order: Number(row.sort_order),
  }));
}

export async function getSubmissions(filters?: {
  positionId?: number | null;
  search?: string | null;
}): Promise<Submission[]> {
  const pool = getDbPool();
  const conditions: string[] = [];
  const params: (string | number)[] = [];

  if (filters?.positionId) {
    conditions.push("s.position_id = ?");
    params.push(filters.positionId);
  }
  if (filters?.search && filters.search.trim()) {
    const q = `%${filters.search.trim()}%`;
    conditions.push(
      "(s.full_name LIKE ? OR s.nik_or_reg_no LIKE ? OR s.university_major LIKE ? OR s.receipt_code LIKE ?)"
    );
    params.push(q, q, q, q);
  }

  const whereClause = conditions.length ? `WHERE ${conditions.join(" AND ")}` : "";
  const [rows] = await pool.query<RowDataPacket[]>(
    `SELECT s.id, s.receipt_code, s.position_id, p.name AS position_name,
            s.full_name, s.nik_or_reg_no, s.whatsapp, s.university_major,
            s.file_path, s.original_filename, s.portfolio_link, s.created_at
     FROM submissions s
     JOIN positions p ON p.id = s.position_id
     ${whereClause}
     ORDER BY s.created_at DESC`,
    params
  );

  return rows.map((row) => ({
    id: String(row.id),
    receipt_code: String(row.receipt_code),
    position_id: Number(row.position_id),
    position_name: String(row.position_name),
    full_name: String(row.full_name),
    nik_or_reg_no: String(row.nik_or_reg_no),
    whatsapp: String(row.whatsapp),
    university_major: String(row.university_major),
    file_path: row.file_path ? String(row.file_path) : null,
    original_filename: row.original_filename ? String(row.original_filename) : null,
    portfolio_link: row.portfolio_link ? String(row.portfolio_link) : null,
    created_at: new Date(row.created_at).toISOString(),
  }));
}
