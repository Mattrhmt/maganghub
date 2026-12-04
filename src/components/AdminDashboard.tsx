"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  CheckCircle2,
  Download,
  ExternalLink,
  FileText,
  FileUp,
  Loader2,
  LogOut,
  RefreshCw,
  Save,
  Search,
  Settings,
  Users,
} from "lucide-react";
import type { PageSettings, Position, Submission } from "@/lib/types";

interface AdminDashboardProps {
  initialSettings: PageSettings;
  positions: Position[];
  initialSubmissions: Submission[];
  adminUsername: string;
}

export default function AdminDashboard({
  initialSettings,
  positions,
  initialSubmissions,
  adminUsername,
}: AdminDashboardProps) {
  const router = useRouter();
  const [activeTab, setActiveTab] = useState<"submissions" | "cms">("submissions");

  // CMS state
  const [settings, setSettings] = useState<PageSettings>(initialSettings);
  const [savingSettings, setSavingSettings] = useState(false);
  const [uploadingDoc, setUploadingDoc] = useState<"stage1" | "stage2" | null>(null);
  const [settingsMsg, setSettingsMsg] = useState<{ type: "ok" | "err"; text: string } | null>(
    null
  );

  // Submissions state
  const [submissions, setSubmissions] = useState<Submission[]>(initialSubmissions);
  const [searchQuery, setSearchQuery] = useState("");
  const [loadingSubs, setLoadingSubs] = useState(false);

  async function fetchSubmissions(search: string) {
    setLoadingSubs(true);
    try {
      const params = new URLSearchParams();
      if (search.trim()) params.set("search", search.trim());
      const res = await fetch(`/api/admin/submissions?${params.toString()}`);
      if (res.status === 401) {
        router.push("/admin/login");
        return;
      }
      const data = (await res.json()) as { submissions?: Submission[] };
      if (data.submissions) {
        setSubmissions(data.submissions);
      }
    } finally {
      setLoadingSubs(false);
    }
  }

  async function handleDocUpload(target: "stage1" | "stage2", file: File | null) {
    if (!file) return;
    setUploadingDoc(target);
    setSettingsMsg(null);
    try {
      const formData = new FormData();
      formData.append("target", target);
      formData.append("file", file);
      const res = await fetch("/api/admin/settings/upload", {
        method: "POST",
        body: formData,
      });
      const data = (await res.json()) as { settings?: PageSettings; error?: string };
      if (!res.ok) {
        setSettingsMsg({ type: "err", text: data.error || "Gagal mengunggah PDF." });
        return;
      }
      if (data.settings) setSettings(data.settings);
      setSettingsMsg({
        type: "ok",
        text:
          target === "stage1"
            ? "Draf PDF Ketentuan Seleksi berhasil diunggah!"
            : "Draf PDF Informasi Wawancara berhasil diunggah!",
      });
    } catch {
      setSettingsMsg({ type: "err", text: "Gagal terhubung ke server saat upload PDF." });
    } finally {
      setUploadingDoc(null);
    }
  }

  async function handleSaveSettings(e: React.FormEvent) {
    e.preventDefault();
    setSavingSettings(true);
    setSettingsMsg(null);
    try {
      const res = await fetch("/api/admin/settings", {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(settings),
      });
      const data = (await res.json()) as { settings?: PageSettings; error?: string };
      if (!res.ok) {
        setSettingsMsg({ type: "err", text: data.error || "Gagal menyimpan perubahan." });
        return;
      }
      if (data.settings) setSettings(data.settings);
      setSettingsMsg({ type: "ok", text: "Pengaturan halaman publik berhasil diperbarui!" });
    } catch {
      setSettingsMsg({ type: "err", text: "Gagal terhubung ke server." });
    } finally {
      setSavingSettings(false);
    }
  }

  async function handleLogout() {
    await fetch("/api/admin/logout", { method: "POST" });
    router.push("/admin/login");
    router.refresh();
  }

  const exportUrl = (() => {
    const params = new URLSearchParams();
    if (searchQuery.trim()) params.set("search", searchQuery.trim());
    const qs = params.toString();
    return `/api/admin/submissions/export${qs ? `?${qs}` : ""}`;
  })();

  const primaryPosition = positions[0] || {
    id: 1,
    name: "Asistensi Publisitas dan Kehumasan",
    quota: 1,
    notes: "Ramah Disabilitas",
    sort_order: 1,
  };

  return (
    <div className="min-h-screen bg-slate-950 text-slate-100">
      {/* Top Bar */}
      <header className="border-b border-white/10 bg-[#07172E]">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
          <div className="flex items-center gap-3">
            <div className="flex h-10 w-10 items-center justify-center rounded-full bg-white p-1.5">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src="/Logo_BPS.png"
                alt="Logo BPS"
                className="h-full w-full object-contain"
              />
            </div>
            <div>
              <h1 className="text-base font-bold text-white">
                Dashboard Panitia — MagangHub BPS Barru
              </h1>
              <p className="text-xs text-sky-200/75">Login sebagai: {adminUsername}</p>
            </div>
          </div>

          <div className="flex items-center gap-2">
            <Link
              href="/"
              target="_blank"
              className="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-xs font-semibold text-white transition hover:bg-white/20"
            >
              <ExternalLink className="h-3.5 w-3.5" />
              Lihat Portal Publik
            </Link>
            <button
              type="button"
              onClick={handleLogout}
              className="inline-flex items-center gap-1.5 rounded-full border border-rose-400/30 bg-rose-500/15 px-4 py-2 text-xs font-semibold text-rose-200 transition hover:bg-rose-500/25"
            >
              <LogOut className="h-3.5 w-3.5" />
              Keluar
            </button>
          </div>
        </div>
      </header>

      <main className="mx-auto max-w-6xl px-4 py-6">
        {/* Tabs */}
        <div className="mb-6 flex gap-2 border-b border-white/10 pb-3">
          <button
            type="button"
            onClick={() => setActiveTab("submissions")}
            className={`inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold transition ${
              activeTab === "submissions"
                ? "bg-white text-slate-900 shadow"
                : "bg-white/5 text-slate-300 hover:bg-white/10"
            }`}
          >
            <Users className="h-4 w-4" />
            Rekap Pelamar ({submissions.length})
          </button>
          <button
            type="button"
            onClick={() => setActiveTab("cms")}
            className={`inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold transition ${
              activeTab === "cms"
                ? "bg-white text-slate-900 shadow"
                : "bg-white/5 text-slate-300 hover:bg-white/10"
            }`}
          >
            <Settings className="h-4 w-4" />
            Pengaturan Halaman (CMS)
          </button>
        </div>

        {/* TAB 1: REKAP PELAMAR */}
        {activeTab === "submissions" && (
          <div className="space-y-5">
            {/* Ringkasan Formasi */}
            <div className="rounded-2xl border border-white/10 bg-slate-900/80 p-5">
              <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                  <p className="text-xs font-medium uppercase tracking-wider text-sky-300">
                    Formasi Aktif
                  </p>
                  <h2 className="mt-1 text-lg font-bold text-white">
                    {primaryPosition.name}
                    {primaryPosition.notes ? (
                      <span className="ml-2 rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-xs font-semibold text-emerald-300">
                        {primaryPosition.notes}
                      </span>
                    ) : null}
                  </h2>
                </div>
                <div className="flex items-baseline gap-6">
                  <div>
                    <p className="text-xs text-slate-400">Total Pelamar</p>
                    <p className="text-3xl font-extrabold text-white">
                      {initialSubmissions.length}
                    </p>
                  </div>
                  <div>
                    <p className="text-xs text-slate-400">Kuota</p>
                    <p className="text-3xl font-extrabold text-sky-300">
                      {primaryPosition.quota}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            {/* Filter & Export Bar */}
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/10 bg-slate-900/80 p-4">
              <div className="flex flex-wrap items-center gap-2.5">
                <div className="relative">
                  <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                  <input
                    type="text"
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    onKeyDown={(e) => {
                      if (e.key === "Enter") {
                        void fetchSubmissions(searchQuery);
                      }
                    }}
                    placeholder="Cari nama, NIK, kampus, kode..."
                    className="w-64 rounded-xl border border-white/15 bg-slate-800 py-2 pl-9 pr-3 text-sm text-white placeholder-slate-500 outline-none focus:border-sky-400"
                  />
                </div>

                <button
                  type="button"
                  onClick={() => void fetchSubmissions(searchQuery)}
                  disabled={loadingSubs}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-sky-500 disabled:opacity-60"
                >
                  <RefreshCw className={`h-4 w-4 ${loadingSubs ? "animate-spin" : ""}`} />
                  Muat
                </button>
              </div>

              <a
                href={exportUrl}
                className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
              >
                <Download className="h-4 w-4" />
                Export CSV / Excel
              </a>
            </div>

            {/* Tabel Pelamar */}
            <div className="overflow-x-auto rounded-2xl border border-white/10 bg-slate-900/80">
              <table className="w-full min-w-[820px] text-left text-sm">
                <thead className="border-b border-white/10 bg-slate-900 text-xs uppercase text-slate-400">
                  <tr>
                    <th className="px-4 py-3.5">No. Bukti &amp; Waktu</th>
                    <th className="px-4 py-3.5">Pelamar</th>
                    <th className="px-4 py-3.5">Formasi</th>
                    <th className="px-4 py-3.5">Kampus &amp; Jurusan</th>
                    <th className="px-4 py-3.5">Berkas &amp; Portofolio</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-white/10">
                  {submissions.length === 0 ? (
                    <tr>
                      <td colSpan={5} className="px-4 py-10 text-center text-slate-400">
                        Belum ada data pelamar yang sesuai filter.
                      </td>
                    </tr>
                  ) : (
                    submissions.map((sub) => (
                      <tr key={sub.id} className="hover:bg-white/[0.03]">
                        <td className="px-4 py-3.5 align-top">
                          <span className="font-mono text-xs font-bold text-sky-300">
                            {sub.receipt_code}
                          </span>
                          <p className="mt-1 text-xs text-slate-400">
                            {new Date(sub.created_at).toLocaleString("id-ID", {
                              dateStyle: "medium",
                              timeStyle: "short",
                            })}
                          </p>
                        </td>
                        <td className="px-4 py-3.5 align-top">
                          <p className="font-semibold text-white">{sub.full_name}</p>
                          <p className="text-xs text-slate-400">NIK/Reg: {sub.nik_or_reg_no}</p>
                          <p className="text-xs text-emerald-300">WA: {sub.whatsapp}</p>
                        </td>
                        <td className="px-4 py-3.5 align-top">
                          <span className="inline-block rounded-full bg-white/10 px-2.5 py-1 text-xs font-medium text-sky-100">
                            {sub.position_name}
                          </span>
                        </td>
                        <td className="px-4 py-3.5 align-top text-slate-200">
                          {sub.university_major}
                        </td>
                        <td className="px-4 py-3.5 align-top">
                          <div className="flex flex-col gap-1.5">
                            {sub.file_path && (
                              <a
                                href={`/api/admin/files/${encodeURIComponent(sub.file_path)}`}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex w-fit items-center gap-1.5 rounded-lg bg-sky-500/20 px-2.5 py-1 text-xs font-semibold text-sky-300 transition hover:bg-sky-500/30"
                              >
                                <FileText className="h-3.5 w-3.5" />
                                Lihat / Unduh PDF
                              </a>
                            )}
                            {sub.portfolio_link && (
                              <a
                                href={sub.portfolio_link}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex w-fit items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-semibold text-slate-200 transition hover:bg-white/20"
                              >
                                <ExternalLink className="h-3.5 w-3.5" />
                                Link Portofolio
                              </a>
                            )}
                          </div>
                        </td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </div>
        )}

        {/* TAB 2: CMS PENGATURAN HALAMAN */}
        {activeTab === "cms" && (
          <form
            onSubmit={handleSaveSettings}
            className="space-y-6 rounded-2xl border border-white/10 bg-slate-900/80 p-6"
          >
            {settingsMsg && (
              <div
                className={`flex items-center gap-2 rounded-xl border px-4 py-3 text-sm ${
                  settingsMsg.type === "ok"
                    ? "border-emerald-500/40 bg-emerald-500/15 text-emerald-200"
                    : "border-rose-500/40 bg-rose-500/15 text-rose-200"
                }`}
              >
                {settingsMsg.type === "ok" && <CheckCircle2 className="h-4 w-4" />}
                <span>{settingsMsg.text}</span>
              </div>
            )}

            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div>
                <label className="mb-1 block text-xs font-semibold text-slate-300">
                  Judul Utama Header
                </label>
                <input
                  type="text"
                  required
                  value={settings.header_title}
                  onChange={(e) =>
                    setSettings({ ...settings, header_title: e.target.value })
                  }
                  className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400"
                />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold text-slate-300">
                  Subjudul / Keterangan Periode
                </label>
                <input
                  type="text"
                  value={settings.header_subtitle}
                  onChange={(e) =>
                    setSettings({ ...settings, header_subtitle: e.target.value })
                  }
                  className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400"
                />
              </div>
            </div>

            {/* Tahap 1 */}
            <div className="space-y-4 rounded-2xl border border-white/10 bg-slate-950/50 p-4">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-sm font-bold text-sky-300">
                  Tahap 1 — Seleksi Portofolio &amp; Berkas
                </h2>
                <label className="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-200">
                  <input
                    type="checkbox"
                    checked={settings.is_form_open}
                    onChange={(e) =>
                      setSettings({ ...settings, is_form_open: e.target.checked })
                    }
                    className="h-4 w-4 accent-emerald-500"
                  />
                  Aktifkan Tombol Formulir Submit
                </label>
              </div>

              <div>
                <label className="mb-1 block text-xs font-semibold text-slate-300">
                  Label Jadwal Tahap 1
                </label>
                <input
                  type="text"
                  required
                  value={settings.stage1_label}
                  onChange={(e) =>
                    setSettings({ ...settings, stage1_label: e.target.value })
                  }
                  className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400"
                />
              </div>

              <div>
                <label className="mb-1 block text-xs font-semibold text-slate-300">
                  Draf PDF Ketentuan Seleksi Portofolio &amp; Berkas (Maks. 10 MB)
                </label>
                <div className="flex flex-wrap items-center gap-3">
                  <label className="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-dashed border-sky-400/50 bg-sky-500/10 px-4 py-2.5 text-xs font-semibold text-sky-200 transition hover:bg-sky-500/20">
                    {uploadingDoc === "stage1" ? (
                      <Loader2 className="h-4 w-4 animate-spin" />
                    ) : (
                      <FileUp className="h-4 w-4" />
                    )}
                    {uploadingDoc === "stage1"
                      ? "Mengunggah PDF..."
                      : settings.stage1_rules_pdf
                        ? "Ganti File PDF Ketentuan"
                        : "Upload File PDF Ketentuan"}
                    <input
                      type="file"
                      accept="application/pdf,.pdf"
                      className="hidden"
                      disabled={uploadingDoc !== null}
                      onChange={(e) => {
                        void handleDocUpload("stage1", e.target.files?.[0] || null);
                        e.target.value = "";
                      }}
                    />
                  </label>
                  {settings.stage1_rules_pdf ? (
                    <a
                      href={`/api/docs/${encodeURIComponent(settings.stage1_rules_pdf)}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/15 px-3 py-2 text-xs font-semibold text-emerald-300 hover:bg-emerald-500/25"
                    >
                      <FileText className="h-3.5 w-3.5" />
                      Lihat PDF Aktif ({settings.stage1_rules_pdf})
                    </a>
                  ) : (
                    <span className="text-xs text-slate-400">Belum ada PDF diunggah.</span>
                  )}
                </div>
              </div>
            </div>

            {/* Tahap 2 */}
            <div className="space-y-4 rounded-2xl border border-white/10 bg-slate-950/50 p-4">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-sm font-bold text-amber-300">
                  Tahap 2 — Seleksi Wawancara
                </h2>
                <label className="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-200">
                  <input
                    type="checkbox"
                    checked={settings.is_zoom_active}
                    onChange={(e) =>
                      setSettings({ ...settings, is_zoom_active: e.target.checked })
                    }
                    className="h-4 w-4 accent-emerald-500"
                  />
                  Aktifkan Tombol Zoom Wawancara
                </label>
              </div>

              <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                  <label className="mb-1 block text-xs font-semibold text-slate-300">
                    Label Jadwal Wawancara
                  </label>
                  <input
                    type="text"
                    required
                    value={settings.stage2_label}
                    onChange={(e) =>
                      setSettings({ ...settings, stage2_label: e.target.value })
                    }
                    className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400"
                  />
                </div>
                <div>
                  <label className="mb-1 block text-xs font-semibold text-slate-300">
                    URL Zoom / Google Meet Wawancara
                  </label>
                  <input
                    type="url"
                    value={settings.zoom_url}
                    onChange={(e) =>
                      setSettings({ ...settings, zoom_url: e.target.value })
                    }
                    placeholder="https://zoom.us/j/..."
                    className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400"
                  />
                </div>
              </div>

              <div>
                <label className="mb-1 block text-xs font-semibold text-slate-300">
                  Draf PDF Informasi Seleksi Wawancara (Maks. 10 MB)
                </label>
                <div className="flex flex-wrap items-center gap-3">
                  <label className="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-dashed border-amber-400/50 bg-amber-500/10 px-4 py-2.5 text-xs font-semibold text-amber-200 transition hover:bg-amber-500/20">
                    {uploadingDoc === "stage2" ? (
                      <Loader2 className="h-4 w-4 animate-spin" />
                    ) : (
                      <FileUp className="h-4 w-4" />
                    )}
                    {uploadingDoc === "stage2"
                      ? "Mengunggah PDF..."
                      : settings.stage2_info_pdf
                        ? "Ganti File PDF Wawancara"
                        : "Upload File PDF Wawancara"}
                    <input
                      type="file"
                      accept="application/pdf,.pdf"
                      className="hidden"
                      disabled={uploadingDoc !== null}
                      onChange={(e) => {
                        void handleDocUpload("stage2", e.target.files?.[0] || null);
                        e.target.value = "";
                      }}
                    />
                  </label>
                  {settings.stage2_info_pdf ? (
                    <a
                      href={`/api/docs/${encodeURIComponent(settings.stage2_info_pdf)}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/15 px-3 py-2 text-xs font-semibold text-emerald-300 hover:bg-emerald-500/25"
                    >
                      <FileText className="h-3.5 w-3.5" />
                      Lihat PDF Aktif ({settings.stage2_info_pdf})
                    </a>
                  ) : (
                    <span className="text-xs text-slate-400">Belum ada PDF diunggah.</span>
                  )}
                </div>
              </div>
            </div>

            {/* Footer Contact */}
            <div>
              <label className="mb-1 block text-xs font-semibold text-slate-300">
                Informasi Kontak Narahubung (Footer)
              </label>
              <input
                type="text"
                value={settings.contact_info}
                onChange={(e) =>
                  setSettings({ ...settings, contact_info: e.target.value })
                }
                className="w-full rounded-xl border border-white/15 bg-slate-800 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400"
              />
            </div>

            <div className="flex justify-end">
              <button
                type="submit"
                disabled={savingSettings}
                className="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-bold text-slate-900 shadow-lg transition hover:bg-slate-100 disabled:opacity-60"
              >
                {savingSettings ? (
                  <Loader2 className="h-4 w-4 animate-spin" />
                ) : (
                  <Save className="h-4 w-4" />
                )}
                {savingSettings ? "Menyimpan..." : "Simpan Pengaturan"}
              </button>
            </div>
          </form>
        )}
      </main>
    </div>
  );
}
