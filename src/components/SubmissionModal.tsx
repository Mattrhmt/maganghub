"use client";

import { useState } from "react";
import { CheckCircle2, Copy, FileUp, Link2, Loader2, X } from "lucide-react";
import type { Position } from "@/lib/types";

interface SubmissionModalProps {
  isOpen: boolean;
  onClose: () => void;
  positions: Position[];
}

interface ReceiptData {
  receipt_code: string;
  position_name: string;
  full_name: string;
}

const MAX_SIZE_BYTES = 5 * 1024 * 1024;

export default function SubmissionModal({
  isOpen,
  onClose,
  positions,
}: SubmissionModalProps) {
  const [fullName, setFullName] = useState("");
  const [nikOrRegNo, setNikOrRegNo] = useState("");
  const [universityMajor, setUniversityMajor] = useState("");
  const [whatsapp, setWhatsapp] = useState("");
  const primaryPosition = positions[0] || {
    id: 1,
    name: "Asistensi Publisitas dan Kehumasan",
    quota: 1,
    notes: "Ramah Disabilitas",
    sort_order: 1,
  };
  const [positionId] = useState<string>(String(primaryPosition.id));
  const [portfolioLink, setPortfolioLink] = useState("");
  const [file, setFile] = useState<File | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [receipt, setReceipt] = useState<ReceiptData | null>(null);
  const [copied, setCopied] = useState(false);

  if (!isOpen) return null;

  function resetAndClose() {
    setError(null);
    setReceipt(null);
    setCopied(false);
    setFullName("");
    setNikOrRegNo("");
    setUniversityMajor("");
    setWhatsapp("");
    setPortfolioLink("");
    setFile(null);
    onClose();
  }

  function handleFileChange(e: React.ChangeEvent<HTMLInputElement>) {
    setError(null);
    const selected = e.target.files?.[0] || null;
    if (!selected) {
      setFile(null);
      return;
    }
    if (!selected.name.toLowerCase().endsWith(".pdf")) {
      setError("File harus berformat PDF (.pdf).");
      setFile(null);
      e.target.value = "";
      return;
    }
    if (selected.size > MAX_SIZE_BYTES) {
      setError("Ukuran file PDF maksimal 5 MB.");
      setFile(null);
      e.target.value = "";
      return;
    }
    setFile(selected);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setError(null);

    if (!file) {
      setError("Mohon unggah file PDF CV + Portofolio (maks. 5 MB).");
      return;
    }

    setSubmitting(true);
    try {
      const formData = new FormData();
      formData.append("full_name", fullName.trim());
      formData.append("nik_or_reg_no", nikOrRegNo.trim());
      formData.append("university_major", universityMajor.trim());
      formData.append("whatsapp", whatsapp.trim());
      formData.append("position_id", positionId);
      if (portfolioLink.trim()) {
        formData.append("portfolio_link", portfolioLink.trim());
      }
      if (file) {
        formData.append("file", file);
      }

      const res = await fetch("/api/submissions", {
        method: "POST",
        body: formData,
      });
      const data = (await res.json()) as {
        error?: string;
        receipt_code?: string;
        position_name?: string;
        full_name?: string;
      };

      if (!res.ok) {
        setError(data.error || "Gagal mengirim berkas.");
        return;
      }

      setReceipt({
        receipt_code: data.receipt_code || "-",
        position_name: data.position_name || "-",
        full_name: data.full_name || fullName,
      });
    } catch {
      setError("Gagal terhubung ke server. Periksa koneksi Anda.");
    } finally {
      setSubmitting(false);
    }
  }

  async function copyReceipt() {
    if (!receipt) return;
    try {
      await navigator.clipboard.writeText(receipt.receipt_code);
      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    } catch {
      // ignore clipboard errors
    }
  }

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm"
      role="dialog"
      aria-modal="true"
    >
      <div className="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-3xl border border-white/15 bg-slate-900 p-6 text-slate-100 shadow-2xl">
        <button
          type="button"
          onClick={resetAndClose}
          className="absolute right-4 top-4 rounded-full p-2 text-slate-400 transition hover:bg-white/10 hover:text-white"
          aria-label="Tutup"
        >
          <X className="h-5 w-5" />
        </button>

        {receipt ? (
          <div className="py-4 text-center">
            <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-500/20 text-emerald-400">
              <CheckCircle2 className="h-8 w-8" />
            </div>
            <h3 className="text-xl font-bold text-white">Berkas Berhasil Dikirim!</h3>
            <p className="mt-2 text-sm text-slate-300">
              Terima kasih, <span className="font-semibold text-white">{receipt.full_name}</span>.
              Lamaran Anda untuk formasi{" "}
              <span className="font-semibold text-sky-300">{receipt.position_name}</span> telah
              tercatat di database panitia.
            </p>

            <div className="mt-5 rounded-2xl border border-emerald-400/30 bg-emerald-950/40 p-4">
              <p className="text-xs uppercase tracking-wider text-emerald-300">
                Nomor Bukti Pengiriman
              </p>
              <div className="mt-2 flex items-center justify-center gap-2">
                <span className="font-mono text-2xl font-bold tracking-wider text-white">
                  {receipt.receipt_code}
                </span>
                <button
                  type="button"
                  onClick={copyReceipt}
                  className="rounded-lg bg-white/10 p-2 text-slate-200 transition hover:bg-white/20"
                  title="Salin nomor bukti"
                >
                  <Copy className="h-4 w-4" />
                </button>
              </div>
              {copied && (
                <p className="mt-1 text-xs text-emerald-300">Nomor bukti disalin!</p>
              )}
              <p className="mt-2 text-xs text-slate-400">
                Simpan atau screenshot nomor bukti ini sebagai tanda terima pendaftaran.
              </p>
            </div>

            <button
              type="button"
              onClick={resetAndClose}
              className="mt-6 w-full rounded-full bg-white py-3 text-sm font-semibold text-slate-900 transition hover:bg-slate-100"
            >
              Selesai & Kembali ke Portal
            </button>
          </div>
        ) : (
          <>
            <h3 className="pr-8 text-lg font-bold text-white">
              Formulir Submit Portofolio & Berkas
            </h3>
            <p className="mt-1 text-xs text-slate-400">
              Lengkapi data diri dan unggah berkas CV + Portofolio dalam format PDF (maks. 5 MB).
            </p>

            {error && (
              <div className="mt-4 rounded-xl border border-rose-500/40 bg-rose-500/15 px-3.5 py-2.5 text-xs text-rose-200">
                {error}
              </div>
            )}

            <form onSubmit={handleSubmit} className="mt-4 space-y-3.5">
              <div className="rounded-xl border border-sky-400/25 bg-sky-500/10 px-3.5 py-2.5">
                <p className="text-[11px] font-medium uppercase tracking-wider text-sky-300">
                  Formasi Pendaftaran
                </p>
                <p className="mt-0.5 text-sm font-bold text-white">
                  {primaryPosition.name}
                  {primaryPosition.notes ? (
                    <span className="ml-2 rounded-full bg-emerald-400/20 px-2 py-0.5 text-[10px] font-semibold text-emerald-300">
                      {primaryPosition.notes}
                    </span>
                  ) : null}
                </p>
              </div>

              <div>
                <label className="mb-1 block text-xs font-medium text-slate-300">
                  Nama Lengkap <span className="text-rose-400">*</span>
                </label>
                <input
                  type="text"
                  required
                  value={fullName}
                  onChange={(e) => setFullName(e.target.value)}
                  placeholder="Sesuai KTP"
                  className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 outline-none focus:border-sky-400"
                />
              </div>

              <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div>
                  <label className="mb-1 block text-xs font-medium text-slate-300">
                    NIK / No. Registrasi MagangHub <span className="text-rose-400">*</span>
                  </label>
                  <input
                    type="text"
                    required
                    value={nikOrRegNo}
                    onChange={(e) => setNikOrRegNo(e.target.value)}
                    placeholder="Contoh: 7311xxxxxxxx"
                    className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 outline-none focus:border-sky-400"
                  />
                </div>
                <div>
                  <label className="mb-1 block text-xs font-medium text-slate-300">
                    Nomor WhatsApp Aktif <span className="text-rose-400">*</span>
                  </label>
                  <input
                    type="tel"
                    required
                    value={whatsapp}
                    onChange={(e) => setWhatsapp(e.target.value)}
                    placeholder="08xxxxxxxxxx"
                    className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 outline-none focus:border-sky-400"
                  />
                </div>
              </div>

              <div>
                <label className="mb-1 block text-xs font-medium text-slate-300">
                  Asal Kampus & Jurusan <span className="text-rose-400">*</span>
                </label>
                <input
                  type="text"
                  required
                  value={universityMajor}
                  onChange={(e) => setUniversityMajor(e.target.value)}
                  placeholder="Contoh: Universitas Hasanuddin — Statistika"
                  className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 outline-none focus:border-sky-400"
                />
              </div>

              <div>
                <label className="mb-1 block text-xs font-medium text-slate-300">
                  Unggah CV + Portofolio (PDF, maks. 5 MB){" "}
                  <span className="text-rose-400">*</span>
                </label>
                <label className="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-white/25 bg-slate-800/70 px-3.5 py-3 text-sm text-slate-300 transition hover:border-sky-400 hover:bg-slate-800">
                  <FileUp className="h-5 w-5 shrink-0 text-sky-400" />
                  <span className="truncate">
                    {file
                      ? `${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`
                      : "Pilih file PDF dari perangkat Anda..."}
                  </span>
                  <input
                    type="file"
                    accept="application/pdf,.pdf"
                    onChange={handleFileChange}
                    className="hidden"
                  />
                </label>
              </div>

              <div>
                <label className="mb-1 block text-xs font-medium text-slate-300">
                  Tautan Portofolio Tambahan (Opsional — Google Drive / GitHub / Behance)
                </label>
                <div className="relative">
                  <Link2 className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                  <input
                    type="url"
                    value={portfolioLink}
                    onChange={(e) => setPortfolioLink(e.target.value)}
                    placeholder="https://drive.google.com/..."
                    className="w-full rounded-xl border border-white/15 bg-slate-800 py-2.5 pl-10 pr-3.5 text-sm text-white placeholder-slate-500 outline-none focus:border-sky-400"
                  />
                </div>
              </div>

              <button
                type="submit"
                disabled={submitting}
                className="mt-2 flex w-full items-center justify-center gap-2 rounded-full bg-white py-3 text-sm font-bold text-slate-900 shadow-lg transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60"
              >
                {submitting && <Loader2 className="h-4 w-4 animate-spin" />}
                {submitting ? "Mengirim Berkas..." : "Kirim Portofolio & Berkas"}
              </button>
            </form>
          </>
        )}
      </div>
    </div>
  );
}
