"use client";

import { useState } from "react";
import Link from "next/link";
import {
  Calendar,
  Download,
  ExternalLink,
  FileText,
  Lock,
  Send,
  ShieldCheck,
  Users,
  Video,
  X,
} from "lucide-react";
import type { PageSettings, Position } from "@/lib/types";
import SubmissionModal from "./SubmissionModal";

interface PortalClientProps {
  settings: PageSettings;
  positions: Position[];
}

export default function PortalClient({ settings, positions }: PortalClientProps) {
  const [pdfModal, setPdfModal] = useState<{
    title: string;
    pdfFile: string;
  } | null>(null);
  const [isSubmitOpen, setIsSubmitOpen] = useState(false);

  return (
    <main className="relative flex min-h-screen flex-col items-center justify-between overflow-hidden bg-gradient-to-b from-[#07172E] via-[#0C2344] to-[#061224] px-4 py-10 text-slate-100">
      {/* Subtle decorative radial glow */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute -top-32 left-1/2 h-80 w-80 -translate-x-1/2 rounded-full bg-sky-500/15 blur-3xl"
      />

      <div className="relative z-10 w-full max-w-[520px]">
        {/* Header Profil */}
        <header className="flex flex-col items-center text-center">
          <div className="mb-4 flex h-24 w-24 items-center justify-center rounded-full bg-white p-3 shadow-xl ring-4 ring-white/15">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src="/Logo_BPS.png"
              alt="Logo BPS Kabupaten Barru"
              className="h-full w-full object-contain"
            />
          </div>

          <h1 className="text-2xl font-extrabold tracking-tight text-white sm:text-[26px]">
            {settings.header_title}
          </h1>
          <p className="mt-1.5 max-w-md text-sm text-sky-100/80">
            {settings.header_subtitle}
          </p>

          {/* Ringkasan 4 Formasi */}
          {positions.length > 0 && (
            <div className="mt-4 flex flex-wrap justify-center gap-1.5">
              {positions.map((pos) => (
                <span
                  key={pos.id}
                  className="inline-flex items-center gap-1 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-medium text-sky-100 backdrop-blur-sm"
                >
                  {pos.name}
                  {pos.notes && (
                    <span className="rounded-full bg-emerald-400/20 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-300">
                      {pos.notes}
                    </span>
                  )}
                </span>
              ))}
            </div>
          )}
        </header>

        {/* Bagian 1 — Tahap Seleksi Administrasi / Portofolio */}
        <section className="mt-8">
          <div className="mb-3 flex items-center justify-center gap-2 text-center text-xs font-semibold uppercase tracking-wider text-sky-200/90">
            <Calendar className="h-3.5 w-3.5 text-sky-400" />
            <span>{settings.stage1_label}</span>
          </div>

          <div className="space-y-3">
            {/* Tombol 1: Ketentuan Seleksi (PDF Only) */}
            {settings.stage1_rules_pdf ? (
              <button
                type="button"
                onClick={() =>
                  setPdfModal({
                    title: "Ketentuan Seleksi Portofolio & Berkas",
                    pdfFile: settings.stage1_rules_pdf!,
                  })
                }
                className="group flex w-full items-center justify-between rounded-full bg-white/95 px-6 py-4 text-left text-sm font-bold text-slate-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-white active:translate-y-0"
              >
                <span className="flex items-center gap-3">
                  <FileText className="h-5 w-5 text-[#1D63B8]" />
                  <span>Ketentuan Seleksi Portofolio &amp; Berkas</span>
                </span>
                <span className="text-xs font-semibold text-slate-400 transition group-hover:text-slate-700">
                  PDF
                </span>
              </button>
            ) : (
              <div className="flex w-full cursor-not-allowed items-center justify-between rounded-full border border-white/15 bg-white/10 px-6 py-4 text-left text-sm font-semibold text-slate-300">
                <span className="flex items-center gap-3">
                  <Lock className="h-5 w-5 text-slate-400" />
                  <span>Ketentuan Seleksi Portofolio &amp; Berkas</span>
                </span>
                <span className="rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] text-slate-300">
                  Belum Tersedia
                </span>
              </div>
            )}

            {/* Tombol 2: Formulir Submit */}
            {settings.is_form_open ? (
              <button
                type="button"
                onClick={() => setIsSubmitOpen(true)}
                className="group flex w-full items-center justify-between rounded-full bg-white/95 px-6 py-4 text-left text-sm font-bold text-slate-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-white active:translate-y-0"
              >
                <span className="flex items-center gap-3">
                  <Send className="h-5 w-5 text-emerald-600" />
                  <span>Formulir Submit Portofolio &amp; Berkas</span>
                </span>
                <span className="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                  Dibuka
                </span>
              </button>
            ) : (
              <div className="flex w-full cursor-not-allowed items-center justify-between rounded-full border border-white/15 bg-white/10 px-6 py-4 text-left text-sm font-semibold text-slate-300">
                <span className="flex items-center gap-3">
                  <Lock className="h-5 w-5 text-slate-400" />
                  <span>Formulir Submit Portofolio &amp; Berkas</span>
                </span>
                <span className="rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] text-slate-300">
                  Ditutup
                </span>
              </div>
            )}
          </div>
        </section>

        {/* Bagian 2 — Tahap Seleksi Wawancara */}
        <section className="mt-8">
          <div className="mb-3 flex items-center justify-center gap-2 text-center text-xs font-semibold uppercase tracking-wider text-sky-200/90">
            <Calendar className="h-3.5 w-3.5 text-amber-400" />
            <span>{settings.stage2_label}</span>
          </div>

          <div className="space-y-3">
            {/* Tombol 3: Informasi Seleksi Wawancara (PDF Only) */}
            {settings.stage2_info_pdf ? (
              <button
                type="button"
                onClick={() =>
                  setPdfModal({
                    title: "Informasi Seleksi Wawancara",
                    pdfFile: settings.stage2_info_pdf!,
                  })
                }
                className="group flex w-full items-center justify-between rounded-full bg-white/95 px-6 py-4 text-left text-sm font-bold text-slate-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-white active:translate-y-0"
              >
                <span className="flex items-center gap-3">
                  <Users className="h-5 w-5 text-[#1D63B8]" />
                  <span>Informasi Seleksi Wawancara</span>
                </span>
                <span className="text-xs font-semibold text-slate-400 transition group-hover:text-slate-700">
                  PDF
                </span>
              </button>
            ) : (
              <div className="flex w-full cursor-not-allowed items-center justify-between rounded-full border border-white/15 bg-white/10 px-6 py-4 text-left text-sm font-semibold text-slate-300">
                <span className="flex items-center gap-3">
                  <Lock className="h-5 w-5 text-slate-400" />
                  <span>Informasi Seleksi Wawancara</span>
                </span>
                <span className="rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] text-slate-300">
                  Belum Tersedia
                </span>
              </div>
            )}

            {/* Tombol 4: Zoom Wawancara */}
            {settings.is_zoom_active && settings.zoom_url ? (
              <a
                href={settings.zoom_url}
                target="_blank"
                rel="noopener noreferrer"
                className="group flex w-full items-center justify-between rounded-full bg-white/95 px-6 py-4 text-left text-sm font-bold text-slate-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-white active:translate-y-0"
              >
                <span className="flex items-center gap-3">
                  <Video className="h-5 w-5 text-sky-600" />
                  <span>Zoom Wawancara</span>
                </span>
                <ExternalLink className="h-4 w-4 text-slate-400 transition group-hover:text-slate-700" />
              </a>
            ) : (
              <div className="flex w-full cursor-not-allowed items-center justify-between rounded-full border border-white/15 bg-white/10 px-6 py-4 text-left text-sm font-semibold text-slate-300">
                <span className="flex items-center gap-3">
                  <Lock className="h-5 w-5 text-slate-400" />
                  <span>Zoom Wawancara</span>
                </span>
                <span className="rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] text-slate-300">
                  Belum Aktif
                </span>
              </div>
            )}
          </div>
        </section>
      </div>

      {/* Footer */}
      <footer className="relative z-10 mt-12 w-full max-w-[520px] border-t border-white/10 pt-5 text-center text-xs text-slate-400">
        <p>{settings.contact_info}</p>
        <div className="mt-3 flex items-center justify-center gap-3">
          <span>&copy; {new Date().getFullYear()} BPS Kabupaten Barru</span>
          <span>&bull;</span>
          <Link
            href="/admin"
            className="inline-flex items-center gap-1 text-slate-300 underline-offset-4 transition hover:text-white hover:underline"
          >
            <ShieldCheck className="h-3.5 w-3.5" />
            Login Panitia
          </Link>
        </div>
      </footer>

      {/* Modal PDF Viewer */}
      {pdfModal && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm"
          role="dialog"
          aria-modal="true"
        >
          <div className="relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-white/15 bg-slate-900 p-6 text-slate-100 shadow-2xl">
            <button
              type="button"
              onClick={() => setPdfModal(null)}
              className="absolute right-4 top-4 rounded-full p-2 text-slate-400 transition hover:bg-white/10 hover:text-white"
              aria-label="Tutup"
            >
              <X className="h-5 w-5" />
            </button>
            <h3 className="pr-8 text-lg font-bold text-white">{pdfModal.title}</h3>

            <div className="mt-4 flex flex-1 flex-col gap-3 overflow-hidden">
              <div className="h-[60vh] w-full overflow-hidden rounded-2xl border border-white/15 bg-slate-950">
                <iframe
                  src={`/api/docs/${encodeURIComponent(pdfModal.pdfFile)}`}
                  title={pdfModal.title}
                  className="h-full w-full"
                />
              </div>
              <div className="flex flex-wrap gap-2">
                <a
                  href={`/api/docs/${encodeURIComponent(pdfModal.pdfFile)}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-sky-500 py-2.5 text-sm font-bold text-white transition hover:bg-sky-400"
                >
                  <Download className="h-4 w-4" />
                  Buka / Unduh PDF
                </a>
                <button
                  type="button"
                  onClick={() => setPdfModal(null)}
                  className="inline-flex flex-1 items-center justify-center rounded-full bg-white py-2.5 text-sm font-bold text-slate-900 transition hover:bg-slate-100"
                >
                  Tutup
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Modal Formulir Submit */}
      <SubmissionModal
        isOpen={isSubmitOpen}
        onClose={() => setIsSubmitOpen(false)}
        positions={positions}
      />
    </main>
  );
}
