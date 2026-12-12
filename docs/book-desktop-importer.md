# Desktop Book Importer

This workflow keeps PDF upload in Laravel and extraction in a visible Windows desktop app.

## Flow

1. Open `Books`.
2. Upload a supplier PDF from the new import card.
3. Open the desktop importer from the review page.
4. Extract rows in the desktop window.
5. Save the rows back to Laravel review.
6. Refresh the review page, correct Arabic text if needed, then confirm import.

## Local setup

Run:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup-book-importer.ps1
```

Optional desktop shortcut:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\create-book-importer-desktop-shortcut.ps1
```

## Best results for Arabic PDFs

- Install `Tesseract OCR` with the Arabic language pack.
- Install `Poppler for Windows` so `pdf2image` can convert scanned PDF pages for OCR.
- If the PDF already contains selectable Arabic text, the app will usually parse it without OCR.
- Always review the extracted rows before confirming import.
