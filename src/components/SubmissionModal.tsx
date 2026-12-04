"use client";

import { useState } from "react";
import { CheckCircle2, Copy, FileUp, Loader2, X } from "lucide-react";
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
  const [whatsapp, setWhatsapp] = useState("");
  const primaryPosition = positions[0] || {
    id: 1,
    name: "Asistensi Publisitas dan Kehumasan",
    quota: 1,
    notes: null,
    sort_order: 1,
  };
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
    setWhatsapp("");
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
      formData.append("whatsapp", whatsapp.trim());
      formData.append("position_id", String(primaryPosition.id));
      formData.append("file", file);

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
        position_name: data.position_name || primaryPosition.name,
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
      className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
      role="dialog"
      aria-modal="true"
    >
      <div className="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-3xl border border-slate-200 bg-white p-6 text-slate-900 shadow-2xl">
        <button
          type="button"
          onClick={resetAndClose}
          className="absolute right-4 top-4 rounded-full p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
          aria-label="Tutup"
        >
          <X className="h-5 w-5" />
        </button>

        {receipt ? (
          <div className="py-4 text-center">
            <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
              <CheckCircle2 className="h-8 w-8" />
            </div>
            <h3 className="text-xl font-bold text-slate-900">Berkas Berhasil Dikirim!</h3>
            <p className="mt-2 text-sm text-slate-600">
              Terima kasih, <span className="font-semibold text-slate-900">{receipt.full_name}</span>.
              Berkas Anda untuk formasi{" "}
              <span className="font-semibold text-[#1D63B8]">{receipt.position_name}</span> telah
              diterima.
            </p>

            <div className="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
              <p className="text-xs font-semibold uppercase tracking-wider text-emerald-700">
                Nomor Bukti Pengiriman
              </p>
              <div className="mt-2 flex items-center justify-center gap-2">
                <span className="font-mono text-2xl font-bold tracking-wider text-slate-900">
                  {receipt.receipt_code}
                </span>
                <button
                  type="button"
                  onClick={copyReceipt}
                  className="rounded-lg bg-white p-2 text-slate-600 shadow-sm transition hover:bg-slate-100"
                  title="Salin nomor bukti"
                >
                  <Copy className="h-4 w-4" />
                </button>
              </div>
              {copied && (
                <p className="mt-1 text-xs font-medium text-emerald-700">Nomor bukti disalin!</p>
              )}
              <p className="mt-2 text-xs text-slate-500">
                Simpan atau screenshot nomor bukti ini sebagai tanda terima.
              </p>
            </div>

            <button
              type="button"
              onClick={resetAndClose}
              className="mt-6 w-full rounded-full bg-[#1D63B8] py-3 text-sm font-bold text-white transition hover:bg-[#17529b]"
            >
              Selesai &amp; Kembali ke Portal
            </button>
          </div>
        ) : (
          <>
            <h3 className="pr-8 text-lg font-bold text-slate-900">
              Formulir Submit Portofolio &amp; Berkas
            </h3>
            <p className="mt-1 text-xs text-slate-500">
              Isi nama, nomor HP/WhatsApp, dan unggah file PDF (maks. 5 MB).
            </p>

            {error && (
              <div className="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                {error}
              </div>
            )}

            <form onSubmit={handleSubmit} className="mt-4 space-y-4">
              <div className="rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5">
                <p className="text-[11px] font-semibold uppercase tracking-wider text-[#1D63B8]">
                  Formasi
                </p>
                <p className="mt-0.5 text-sm font-bold text-slate-900">
                  {primaryPosition.name}
                </p>
              </div>

              <div>
                <label className="mb-1 block text-xs font-semibold text-slate-700">
                  Nama Lengkap <span className="text-rose-500">*</span>
                </label>
                <input
                  type="text"
                  required
                  value={fullName}
                  onChange={(e) => setFullName(e.target.value)}
                  placeholder="Masukkan nama lengkap Anda"
                  className="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 outline-none focus:border-[#1D63B8] focus:ring-2 focus:ring-sky-100"
                />
              </div>

              <div>
                <label className="mb-1 block text-xs font-semibold text-slate-700">
                  Nomor HP / WhatsApp <span className="text-rose-500">*</span>
                </label>
                <input
                  type="tel"
                  required
                  value={whatsapp}
                  onChange={(e) => setWhatsapp(e.target.value)}
                  placeholder="08xxxxxxxxxx"
                  className="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 outline-none focus:border-[#1D63B8] focus:ring-2 focus:ring-sky-100"
                />
              </div>

              <div>
                <label className="mb-1 block text-xs font-semibold text-slate-700">
                  Unggah File PDF (maks. 5 MB) <span className="text-rose-500">*</span>
                </label>
                <label className="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3.5 py-3.5 text-sm text-slate-600 transition hover:border-[#1D63B8] hover:bg-sky-50/50">
                  <FileUp className="h-5 w-5 shrink-0 text-[#1D63B8]" />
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

              <button
                type="submit"
                disabled={submitting}
                className="mt-2 flex w-full items-center justify-center gap-2 rounded-full bg-[#1D63B8] py-3 text-sm font-bold text-white shadow-md transition hover:bg-[#17529b] disabled:cursor-not-allowed disabled:opacity-60"
              >
                {submitting && <Loader2 className="h-4 w-4 animate-spin" />}
                {submitting ? "Mengirim Berkas..." : "Kirim Berkas"}
              </button>
            </form>
          </>
        )}
      </div>
    </div>
  );
}
