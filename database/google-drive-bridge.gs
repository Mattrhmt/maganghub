/**
 * Google Apps Script — Auto-Upload Portofolio ke Google Drive
 *
 * Cara Pasang (2 Menit):
 * 1. Buka https://script.google.com -> klik "New project"
 * 2. Hapus isi default, lalu paste seluruh kode di bawah ini.
 * 3. Ganti FOLDER_ID dengan ID folder Google Drive Anda
 *    (dari URL: https://drive.google.com/drive/folders/INI_ADALAH_FOLDER_ID)
 * 4. Klik "Deploy" -> "New deployment" -> Type: "Web app"
 *    - Execute as: Me
 *    - Who has access: Anyone
 * 5. Klik "Deploy", izinkan akses Google Drive, lalu salin URL Web App
 *    dan tempel di Dashboard Admin (/admin/) -> kolom "URL Auto-Upload Google Drive".
 */

const FOLDER_ID = 'GANTI_DENGAN_ID_FOLDER_GOOGLE_DRIVE_ANDA';

function doPost(e) {
  try {
    const data = JSON.parse(e.postData.contents);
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
