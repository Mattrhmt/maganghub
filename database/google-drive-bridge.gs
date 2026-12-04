/**
 * Google Apps Script — Auto-Upload & Auto-Delete Portofolio di Google Drive
 *
 * Cara Update Deployment (URL tetap sama!):
 * 1. Paste kode ini di https://script.google.com
 * 2. Klik "Deploy" -> "Manage deployments" -> klik ikon Pensil (Edit)
 * 3. Version: pilih "New version" -> klik "Deploy"
 */

const FOLDER_ID = '1_tPWtw1-93RbAxFpx14d_kAbZTmTWARC';

function doPost(e) {
  try {
    const data = JSON.parse(e.postData.contents);

    // Hapus file di Google Drive (pindah ke Trash)
    if (data.action === 'delete' && data.fileId) {
      const file = DriveApp.getFileById(data.fileId);
      file.setTrashed(true);
      return ContentService
        .createTextOutput(JSON.stringify({ success: true, deleted: true }))
        .setMimeType(ContentService.MimeType.JSON);
    }

    // Upload file baru ke folder Google Drive
    const bytes = Utilities.base64Decode(data.fileBase64);
    const blob = Utilities.newBlob(
      bytes,
      data.mimeType || 'application/pdf',
      data.filename || 'portofolio.pdf'
    );

    const folder = DriveApp.getFolderById(FOLDER_ID);
    const created = folder.createFile(blob);

    return ContentService
      .createTextOutput(JSON.stringify({
        success: true,
        fileId: created.getId(),
        fileUrl: created.getUrl()
      }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService
      .createTextOutput(JSON.stringify({
        success: false,
        error: String(err)
      }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}
