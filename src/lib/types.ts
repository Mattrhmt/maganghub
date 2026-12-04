export interface PageSettings {
  id: number;
  header_title: string;
  header_subtitle: string;
  stage1_label: string;
  stage1_rules_content: string;
  stage1_rules_pdf: string | null;
  is_form_open: boolean;
  stage2_label: string;
  stage2_info_content: string;
  stage2_info_pdf: string | null;
  zoom_url: string;
  is_zoom_active: boolean;
  contact_info: string;
  updated_at?: string;
}

export interface Position {
  id: number;
  name: string;
  quota: number;
  notes: string | null;
  sort_order: number;
}

export interface Submission {
  id: string;
  receipt_code: string;
  position_id: number;
  position_name?: string;
  full_name: string;
  nik_or_reg_no: string;
  whatsapp: string;
  university_major: string;
  file_path: string | null;
  original_filename: string | null;
  portfolio_link: string | null;
  created_at: string;
}
