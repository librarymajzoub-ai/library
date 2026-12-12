import argparse
import json
import os
import re
import sys
import tkinter as tk
import unicodedata
from datetime import datetime
from pathlib import Path
from tkinter import filedialog, messagebox, scrolledtext

import pdfplumber
from pypdf import PdfReader

try:
    import pytesseract
except Exception:  # pragma: no cover
    pytesseract = None

try:
    from pdf2image import convert_from_path
except Exception:  # pragma: no cover
    convert_from_path = None

try:
    from openpyxl import Workbook
except Exception:  # pragma: no cover
    Workbook = None


ARABIC_DIGIT_MAP = str.maketrans("\u0660\u0661\u0662\u0663\u0664\u0665\u0666\u0667\u0668\u0669", "0123456789")
BOOK_HEADER_ALIASES = {
    "barcode": ["barcode", "isbn", "code", "\u0628\u0627\u0631\u0643\u0648\u062f", "\u0631\u0645\u0632"],
    "title": [
        "title",
        "book",
        "name",
        "\u0639\u0646\u0648\u0627\u0646",
        "\u0627\u0633\u0645",
        "\u0643\u062a\u0627\u0628",
    ],
    "description": ["description", "desc", "\u0648\u0635\u0641", "\u0628\u064a\u0627\u0646"],
    "price": ["price", "sale price", "amount", "\u0633\u0639\u0631", "\u0627\u0644\u0633\u0639\u0631", "\u062b\u0645\u0646"],
    "quantity": ["qty", "quantity", "count", "\u0643\u0645\u064a\u0629", "\u0639\u062f\u062f"],
}
NOISE_KEYWORDS = [
    "tel",
    "fax",
    "cell",
    "email",
    "e-mail",
    "facebook",
    "instagram",
    "discount",
    "librairies",
    "schools",
    "ecoles",
    "publishing",
    "distributing",
]


def normalize_digits(value: str) -> str:
    return (value or "").translate(ARABIC_DIGIT_MAP)


def compact_spaces(value: str) -> str:
    return re.sub(r"\s+", " ", value or "").strip()


def normalize_arabic_text(value: str) -> str:
    value = unicodedata.normalize("NFKC", value or "")
    value = normalize_digits(value or "")
    value = value.replace("\u200f", " ").replace("\u200e", " ").replace("\ufeff", " ")
    value = value.replace("\u0640", "")
    value = value.replace("\u00a0", " ")
    return compact_spaces(value)


def is_arabic_text(value: str) -> bool:
    return bool(re.search(r"[\u0600-\u06FF]", value or ""))


def has_letter_text(value: str) -> bool:
    return any(char.isalpha() for char in (value or ""))


def clean_fragment(value: str) -> str:
    value = normalize_arabic_text(value)
    value = re.sub(r"^[\$\u20ac\u00a3\u00a5]+", "", value)
    value = re.sub(r"[\$\u20ac\u00a3\u00a5]+$", "", value)
    return compact_spaces(value)


def clean_line(line: str) -> str:
    return normalize_arabic_text(line)


def normalize_header_token(value: str) -> str:
    value = normalize_arabic_text(value).lower()
    value = value.replace("-", " ").replace("_", " ")
    return compact_spaces(value)


def extract_text_from_pdf(pdf_path: Path) -> str:
    chunks = []

    try:
        with pdfplumber.open(str(pdf_path)) as pdf:
            for page in pdf.pages:
                chunks.append(page.extract_text() or "")
    except Exception:
        pass

    if any(chunk.strip() for chunk in chunks):
        return "\n".join(chunks)

    try:
        reader = PdfReader(str(pdf_path))
        return "\n".join((page.extract_text() or "") for page in reader.pages)
    except Exception:
        return ""


def resolve_tesseract(config: dict) -> bool:
    if pytesseract is None:
        return False

    tessdata_prefix = compact_spaces(config.get("tessdata_prefix", ""))
    if tessdata_prefix and os.path.isdir(tessdata_prefix):
        os.environ["TESSDATA_PREFIX"] = tessdata_prefix

    configured = compact_spaces(config.get("tesseract_path", ""))
    candidates = [
        configured,
        r"C:\Program Files\Tesseract-OCR\tesseract.exe",
        r"C:\Program Files (x86)\Tesseract-OCR\tesseract.exe",
    ]

    for candidate in candidates:
        if candidate and os.path.isfile(candidate):
            pytesseract.pytesseract.tesseract_cmd = candidate
            return True

    return False


def extract_text_with_ocr(pdf_path: Path, config: dict) -> tuple[str, list[str]]:
    warnings = []

    if pytesseract is None or convert_from_path is None:
        warnings.append("OCR fallback is unavailable because pytesseract or pdf2image is missing.")
        return "", warnings

    if not resolve_tesseract(config):
        warnings.append("Tesseract executable was not found. Install it or set its path in the desktop config.")
        return "", warnings

    poppler_path = compact_spaces(config.get("poppler_path", ""))
    if poppler_path and not os.path.isdir(poppler_path):
        warnings.append("Configured Poppler path was not found. OCR fallback was skipped.")
        return "", warnings

    try:
        images = convert_from_path(
            str(pdf_path),
            dpi=220,
            poppler_path=poppler_path or None,
        )
    except Exception as exc:
        warnings.append(f"OCR fallback could not convert the PDF pages: {exc}")
        return "", warnings

    language = compact_spaces(config.get("default_language", "ara+eng")) or "ara+eng"
    chunks = []

    for image in images:
        try:
            chunks.append(pytesseract.image_to_string(image, lang=language))
        except Exception as exc:
            warnings.append(f"OCR failed on a page: {exc}")

    return "\n".join(chunks), warnings


def extract_barcode(value: str) -> str:
    matches = re.findall(r"(?<!\d)(97[89]\d{10}|\d{8,14})(?!\d)", normalize_digits(value))
    return matches[0] if matches else ""


def is_book_barcode(value: str) -> bool:
    value = normalize_digits(value or "")
    return bool(re.fullmatch(r"97[89]\d{10}", value))


def extract_price(value: str) -> str:
    value = normalize_digits(value)
    matches = re.findall(r"(?<!\d)(\d+(?:[.,]\d{1,2})?)(?!\d)", value)
    if not matches:
        return ""

    for candidate in reversed(matches):
        if "." in candidate or "," in candidate:
            return candidate.replace(",", ".")

    return matches[-1]


def looks_like_header(line: str) -> bool:
    lowered = normalize_header_token(line)
    aliases = [
        "barcode",
        "description",
        "price",
        "qty",
        "quantity",
        "invoice",
        "total",
        "isbn",
        "\u0627\u0644\u0639\u0646\u0648\u0627\u0646",
        "\u0627\u0644\u0648\u0635\u0641",
        "\u0627\u0644\u0628\u0627\u0631\u0643\u0648\u062f",
        "\u0627\u0644\u0633\u0639\u0631",
    ]
    return any(alias in lowered for alias in aliases)


def reverse_arabic_token(token: str) -> str:
    if not is_arabic_text(token):
        return token
    return token[::-1]


def repair_visual_arabic(text: str) -> str:
    text = normalize_arabic_text(text)
    if not is_arabic_text(text):
        return text

    tokens = text.split()
    result = []
    group = []

    def flush_group():
        nonlocal group
        if not group:
            return
        repaired = [reverse_arabic_token(token) for token in reversed(group)]
        result.extend(repaired)
        group = []

    for token in tokens:
        if is_arabic_text(token):
            group.append(token)
        else:
            flush_group()
            result.append(token)

    flush_group()
    return compact_spaces(" ".join(result))


def split_author_suffix(text: str) -> tuple[str, str]:
    text = compact_spaces(text)
    if not text:
        return "", ""

    match = re.search(r"\s+([A-Za-z][A-Za-z.\-']*(?:\s+[A-Za-z][A-Za-z.\-']*){1,5})$", text)
    if not match:
        return text, ""

    title = compact_spaces(text[:match.start()])
    author = compact_spaces(match.group(1))
    return title, author


def is_noise_text(text: str) -> bool:
    lowered = normalize_header_token(text)
    return any(keyword in lowered for keyword in NOISE_KEYWORDS)


def sanitize_title_description(title: str, description: str) -> tuple[str, str]:
    title = repair_visual_arabic(title)
    description = repair_visual_arabic(description)

    title = re.sub(r"\b(?:F|X|Y|NA)\b", "", title, flags=re.IGNORECASE)
    description = re.sub(r"\b(?:F|X|Y|NA)\b", "", description, flags=re.IGNORECASE)

    title, author = split_author_suffix(title)
    if author and description:
        cleaned_description = compact_spaces(description)
        if compact_spaces(author.lower()) == compact_spaces(cleaned_description.lower()):
            description = ""

    title = compact_spaces(title)
    description = compact_spaces(description)
    return title, description


def header_matches(value: str, aliases: list[str]) -> bool:
    normalized = normalize_header_token(value)
    return any(alias in normalized for alias in aliases)


def find_table_column(headers: list[str], aliases: list[str]) -> int | None:
    for index, header in enumerate(headers):
        if header_matches(header, aliases):
            return index
    return None


def table_has_book_columns(headers: list[str]) -> bool:
    return (
        find_table_column(headers, BOOK_HEADER_ALIASES["barcode"]) is not None
        and find_table_column(headers, BOOK_HEADER_ALIASES["title"] + BOOK_HEADER_ALIASES["description"]) is not None
        and find_table_column(headers, BOOK_HEADER_ALIASES["price"]) is not None
    )


def parse_table_rows(table: list[list[str | None]]) -> list[dict]:
    if len(table) < 2:
        return []

    headers = [normalize_arabic_text(cell or "") for cell in table[0]]
    if not table_has_book_columns(headers):
        return []

    barcode_index = find_table_column(headers, BOOK_HEADER_ALIASES["barcode"])
    title_index = find_table_column(headers, BOOK_HEADER_ALIASES["title"])
    description_index = find_table_column(headers, BOOK_HEADER_ALIASES["description"])
    price_index = find_table_column(headers, BOOK_HEADER_ALIASES["price"])
    quantity_index = find_table_column(headers, BOOK_HEADER_ALIASES["quantity"])

    if barcode_index is None or price_index is None:
        return []

    rows = []
    for raw_row in table[1:]:
        cells = [normalize_arabic_text(cell or "") for cell in raw_row]
        barcode = extract_barcode(cells[barcode_index] if barcode_index < len(cells) else "")
        if not is_book_barcode(barcode):
            continue

        title = cells[title_index] if title_index is not None and title_index < len(cells) else ""
        description = cells[description_index] if description_index is not None and description_index < len(cells) else ""

        if not title and description:
            title = description
            description = ""

        title, description = sanitize_title_description(title, description)

        price = extract_price(cells[price_index] if price_index < len(cells) else "")
        quantity = 0

        if quantity_index is not None and quantity_index < len(cells):
            qty_value = re.sub(r"[^\d]", "", normalize_digits(cells[quantity_index]))
            quantity = int(qty_value or "0")

        if not barcode or not title or is_noise_text(title) or is_noise_text(description):
            continue

        rows.append({
            "barcode": barcode,
            "title": title,
            "description": description,
            "price": price,
            "quantity": quantity,
            "book_subcategory_id": "",
        })

    return rows


def extract_rows_from_pdf_tables(pdf_path: Path) -> tuple[list[dict], list[str]]:
    warnings: list[str] = []
    rows: list[dict] = []

    table_settings = {
        "vertical_strategy": "lines",
        "horizontal_strategy": "lines",
        "intersection_tolerance": 8,
        "snap_tolerance": 6,
        "join_tolerance": 6,
    }

    try:
        with pdfplumber.open(str(pdf_path)) as pdf:
            for page_number, page in enumerate(pdf.pages, start=1):
                tables = page.extract_tables(table_settings=table_settings) or []
                matched_table = False

                for table in tables:
                    parsed = parse_table_rows(table)
                    if parsed:
                        matched_table = True
                        rows.extend(parsed)

                if tables and not matched_table:
                    warnings.append(f"Page {page_number}: tables were found, but they did not match barcode/title/price headers.")
    except Exception as exc:
        warnings.append(f"Table extraction failed: {exc}")

    unique_rows = []
    seen = set()
    for row in rows:
        key = (row["barcode"], row["title"], row["price"])
        if key in seen:
            continue
        seen.add(key)
        unique_rows.append(row)

    return unique_rows, warnings


def parse_rows(text: str) -> list[dict]:
    cleaned_lines = [clean_line(line) for line in text.splitlines()]
    cleaned_lines = [line for line in cleaned_lines if line]

    blocks = []
    current = []

    for line in cleaned_lines:
        if looks_like_header(line) and not extract_barcode(line):
            continue

        if extract_barcode(line):
            if current:
                blocks.append(current)
            current = [line]
        elif current:
            current.append(line)

    if current:
        blocks.append(current)

    rows = []
    for block in blocks:
        full_text = " | ".join(block)
        barcode = extract_barcode(full_text)
        if not barcode or not is_book_barcode(barcode):
            continue

        price = extract_price(full_text)
        without_barcode = re.sub(rf"(?<!\d){re.escape(barcode)}(?!\d)", " ", full_text, count=1)
        without_price = without_barcode

        if price:
            price_pattern = re.escape(price).replace(r"\.", r"[.,]")
            without_price = re.sub(rf"(?<!\d){price_pattern}(?!\d)", " ", without_barcode, count=1)

        fragments = [clean_fragment(part) for part in without_price.split("|")]
        fragments = [part for part in fragments if part]

        title = fragments[0] if fragments else ""
        description = " ".join(fragments[1:]) if len(fragments) > 1 else ""
        title, description = sanitize_title_description(title, description)

        if not title or is_noise_text(title) or is_noise_text(description):
            continue

        rows.append({
            "barcode": barcode,
            "title": title,
            "description": description,
            "price": price,
            "quantity": 0,
            "book_subcategory_id": "",
        })

    unique_rows = []
    seen = set()
    for row in rows:
        key = (row["barcode"], row["title"], row["price"])
        if key in seen:
            continue
        seen.add(key)
        unique_rows.append(row)

    return unique_rows


def parse_price_list_rows(text: str) -> list[dict]:
    rows = []
    price_pattern = re.compile(r"\$\s*(\d+(?:[.,]\d{1,2})?)")

    for raw_line in text.splitlines():
        line = clean_line(raw_line)
        if not line:
            continue

        lowered = normalize_header_token(line)
        if (
            "editions" in lowered
            or "liste des prix" in lowered
            or lowered == "titre du livre prix titre du livre prix"
        ):
            continue

        matches = list(price_pattern.finditer(line))
        if not matches:
            continue

        start = 0
        for match in matches:
            title = clean_fragment(line[start:match.start()])
            price = match.group(1).replace(",", ".")
            start = match.end()

            if not title or looks_like_header(title) or is_noise_text(title):
                continue

            rows.append({
                "barcode": "",
                "title": title,
                "description": "",
                "price": price,
                "quantity": 0,
                "book_subcategory_id": "",
            })

    unique_rows = []
    seen = set()
    for row in rows:
        key = (row["title"].lower(), row["price"])
        if key in seen:
            continue
        seen.add(key)
        unique_rows.append(row)

    return unique_rows


def extract_structured_rows(pdf_path: Path, config: dict) -> tuple[list[dict], list[str], str]:
    table_rows, table_warnings = extract_rows_from_pdf_tables(pdf_path)
    if table_rows:
        return table_rows, table_warnings, "table"

    text = extract_text_from_pdf(pdf_path)
    text_rows = parse_rows(text)
    warnings = list(table_warnings)

    if text_rows:
        warnings.append("No matching table was found, so fallback line parsing was used.")
        return text_rows, warnings, "line"

    price_list_rows = parse_price_list_rows(text)
    if price_list_rows:
        warnings.append("Price-list parsing was used. The PDF did not include book barcodes, so barcode cells are blank.")
        return price_list_rows, warnings, "price-list"

    ocr_text, ocr_warnings = extract_text_with_ocr(pdf_path, config)
    warnings.extend(ocr_warnings)
    ocr_rows = parse_rows(ocr_text)

    if ocr_rows:
        warnings.append("OCR fallback was used because no matching structured table was found.")
        return ocr_rows, warnings, "ocr"

    ocr_price_list_rows = parse_price_list_rows(ocr_text)
    if ocr_price_list_rows:
        warnings.append("OCR price-list parsing was used. The PDF did not include book barcodes, so barcode cells are blank.")
        return ocr_price_list_rows, warnings, "ocr-price-list"

    return [], warnings, "none"


def rows_to_tsv(rows: list[dict]) -> str:
    lines = ["barcode\ttitle\tdescription\tprice\tquantity\tsubcategory_id"]
    for row in rows:
        parts = [
            str(row.get("barcode", "")).replace("\t", " ").replace("\n", " "),
            str(row.get("title", "")).replace("\t", " ").replace("\n", " "),
            str(row.get("description", "")).replace("\t", " ").replace("\n", " "),
            str(row.get("price", "")),
            str(row.get("quantity", 0)),
            str(row.get("book_subcategory_id", "")),
        ]
        lines.append("\t".join(parts))
    return "\n".join(lines)


def tsv_to_rows(value: str) -> list[dict]:
    lines = [line.rstrip() for line in value.splitlines() if line.strip()]
    if not lines:
        return []

    rows = []
    for line in lines[1:]:
        parts = line.split("\t")
        while len(parts) < 6:
            parts.append("")

        rows.append({
            "barcode": compact_spaces(parts[0]),
            "title": compact_spaces(parts[1]),
            "description": compact_spaces(parts[2]),
            "price": compact_spaces(parts[3]),
            "quantity": int(compact_spaces(parts[4]) or "0"),
            "book_subcategory_id": compact_spaces(parts[5]),
        })
    return rows


class BookImporterApp:
    def __init__(self, root: tk.Tk, args: argparse.Namespace):
        self.root = root
        self.args = args
        self.config = self.load_config(args.config)
        self.state_path = Path(args.state).resolve()
        self.pdf_path = Path(args.input).resolve() if args.input else None

        self.root.title("Library Book PDF Importer")
        self.root.geometry("1120x760")
        self.root.configure(bg="#08131c")

        self.status_var = tk.StringVar(value="Ready. Choose a PDF or use the uploaded file from Laravel.")
        self.file_var = tk.StringVar(value=str(self.pdf_path) if self.pdf_path else "")
        self.session_var = tk.StringVar()

        self.build_ui()
        self.populate_from_existing_state()
        self.refresh_session_label()

    def load_config(self, config_path: str | None) -> dict:
        if not config_path:
            return {}

        path = Path(config_path)
        if not path.is_file():
            return {}

        try:
            return json.loads(path.read_text(encoding="utf-8-sig"))
        except Exception:
            return {}

    def build_ui(self):
        shell = tk.Frame(self.root, bg="#08131c")
        shell.pack(fill="both", expand=True, padx=18, pady=18)

        header = tk.Frame(shell, bg="#08131c")
        header.pack(fill="x", pady=(0, 12))

        tk.Label(
            header,
            text="Desktop Arabic Book Importer",
            font=("Segoe UI", 22, "bold"),
            fg="#ecfeff",
            bg="#08131c",
        ).pack(anchor="w")

        tk.Label(
            header,
            text="Extract table rows for barcode, title, description, and price, then save the review file back to Laravel.",
            font=("Segoe UI", 10),
            fg="#93c5fd",
            bg="#08131c",
        ).pack(anchor="w", pady=(4, 0))

        controls = tk.Frame(shell, bg="#0f172a", highlightbackground="#1e293b", highlightthickness=1)
        controls.pack(fill="x", pady=(0, 12))

        tk.Label(controls, text="PDF File", fg="#e2e8f0", bg="#0f172a", font=("Segoe UI", 10, "bold")).grid(row=0, column=0, sticky="w", padx=12, pady=12)
        tk.Entry(controls, textvariable=self.file_var, width=96, bg="#020617", fg="#f8fafc", insertbackground="#f8fafc").grid(row=0, column=1, sticky="ew", padx=(0, 10), pady=12)
        tk.Button(controls, text="Browse", command=self.choose_pdf, bg="#155e75", fg="white", relief="flat", padx=16, pady=8).grid(row=0, column=2, padx=(0, 12), pady=12)

        button_row = tk.Frame(controls, bg="#0f172a")
        button_row.grid(row=1, column=0, columnspan=3, sticky="w", padx=12, pady=(0, 12))

        tk.Button(button_row, text="Extract Tables/OCR", command=self.extract_rows, bg="#0f766e", fg="white", relief="flat", padx=18, pady=10).pack(side="left", padx=(0, 10))
        tk.Button(button_row, text="Save for Laravel Review", command=self.save_for_laravel, bg="#0284c7", fg="white", relief="flat", padx=18, pady=10).pack(side="left", padx=(0, 10))
        tk.Button(button_row, text="Export Excel", command=self.export_excel, bg="#16a34a", fg="white", relief="flat", padx=18, pady=10).pack(side="left", padx=(0, 10))
        tk.Button(button_row, text="Connect Laravel Session", command=self.choose_state_file, bg="#7c3aed", fg="white", relief="flat", padx=18, pady=10).pack(side="left", padx=(0, 10))
        tk.Button(button_row, text="Open Config Folder", command=self.open_config_folder, bg="#334155", fg="white", relief="flat", padx=18, pady=10).pack(side="left")

        controls.grid_columnconfigure(1, weight=1)

        tk.Label(shell, textvariable=self.session_var, fg="#fcd34d", bg="#08131c", font=("Segoe UI", 9, "bold"), justify="left", anchor="w").pack(fill="x", pady=(0, 8))
        tk.Label(shell, text="Review Rows (tab-separated, editable)", fg="#e2e8f0", bg="#08131c", font=("Segoe UI", 10, "bold")).pack(anchor="w", pady=(6, 6))

        self.editor = scrolledtext.ScrolledText(
            shell,
            wrap="none",
            undo=True,
            bg="#020617",
            fg="#f8fafc",
            insertbackground="#f8fafc",
            font=("Consolas", 11),
        )
        self.editor.pack(fill="both", expand=True)

        footer = tk.Frame(shell, bg="#08131c")
        footer.pack(fill="x", pady=(12, 0))

        tk.Label(
            footer,
            textvariable=self.status_var,
            fg="#a5f3fc",
            bg="#08131c",
            justify="left",
            anchor="w",
        ).pack(fill="x")

    def choose_pdf(self):
        selected = filedialog.askopenfilename(filetypes=[("PDF files", "*.pdf")])
        if selected:
            self.file_var.set(selected)

    def choose_state_file(self):
        selected = filedialog.askopenfilename(
            title="Choose Laravel state.json",
            filetypes=[("JSON files", "*.json")],
            initialdir=str(Path.cwd() / "storage" / "app" / "private" / "book-imports"),
        )
        if selected:
            self.state_path = Path(selected).resolve()
            self.populate_from_existing_state()
            self.refresh_session_label()
            self.status_var.set("Connected to the selected Laravel import session.")

    def populate_from_existing_state(self):
        if not self.state_path.is_file():
            self.editor.delete("1.0", tk.END)
            self.editor.insert("1.0", rows_to_tsv([]))
            return

        try:
            payload = json.loads(self.state_path.read_text(encoding="utf-8"))
        except Exception:
            self.editor.delete("1.0", tk.END)
            self.editor.insert("1.0", rows_to_tsv([]))
            return

        rows = payload.get("rows") or []
        self.editor.delete("1.0", tk.END)
        self.editor.insert("1.0", rows_to_tsv(rows))

    def refresh_session_label(self):
        path_text = str(self.state_path)
        if self.state_path.name == "manual-state.json":
            self.session_var.set(
                "Standalone mode: this save will NOT update the browser automatically. "
                "Use 'Connect Laravel Session' or open the app from the review page."
            )
        else:
            self.session_var.set(f"Connected session file: {path_text}")

    def extract_rows(self):
        path = Path(self.file_var.get().strip())
        if not path.is_file():
            messagebox.showerror("Missing PDF", "Choose a valid PDF file first.")
            return

        self.status_var.set("Reading PDF tables...")
        self.root.update_idletasks()

        rows, warnings, mode = extract_structured_rows(path, self.config)
        self.editor.delete("1.0", tk.END)
        self.editor.insert("1.0", rows_to_tsv(rows))

        mode_note = {
            "table": "Structured table extraction was used.",
            "line": "No matching table was found, so fallback line parsing was used.",
            "price-list": "Price-list parsing was used.",
            "ocr": "OCR fallback was used because no matching structured table was found.",
            "ocr-price-list": "OCR price-list parsing was used.",
            "none": "No usable rows were found.",
        }.get(mode, "Extraction finished.")
        warning_note = " ".join(warnings) if warnings else "No extractor warnings."
        self.status_var.set(f"Extracted {len(rows)} row(s). {mode_note} {warning_note}")

    def save_for_laravel(self):
        try:
            rows = tsv_to_rows(self.editor.get("1.0", tk.END))
        except Exception as exc:
            messagebox.showerror("Invalid Review Table", f"Could not parse the edited rows: {exc}")
            return

        if self.state_path.name == "manual-state.json":
            proceed = messagebox.askyesno(
                "Standalone Mode",
                "This app is currently saving to manual-state.json, not the live Laravel review session.\n\n"
                "Choose Yes to save anyway, or No and then click 'Connect Laravel Session'.",
            )
            if not proceed:
                return

        payload = self.read_state()
        payload.update({
            "status": "ready",
            "rows": rows,
            "warnings": self.build_warnings(rows),
            "error": None,
            "updated_at": datetime.utcnow().isoformat() + "Z",
        })

        self.state_path.parent.mkdir(parents=True, exist_ok=True)
        self.state_path.write_text(
            json.dumps(payload, ensure_ascii=False, indent=2),
            encoding="utf-8",
        )

        self.status_var.set(f"Saved {len(rows)} row(s) for Laravel review.")
        messagebox.showinfo("Saved", "The extracted rows were saved. Return to the Laravel review page and refresh if needed.")

    def export_excel(self):
        if Workbook is None:
            messagebox.showerror("Excel Export Unavailable", "The openpyxl Python package is not installed.")
            return

        try:
            rows = tsv_to_rows(self.editor.get("1.0", tk.END))
        except Exception as exc:
            messagebox.showerror("Invalid Review Table", f"Could not parse the edited rows: {exc}")
            return

        initial_name = "books-import.xlsx"
        pdf_path = Path(self.file_var.get().strip())
        if pdf_path.name:
            initial_name = f"{pdf_path.stem}.xlsx"

        selected = filedialog.asksaveasfilename(
            title="Export Excel",
            defaultextension=".xlsx",
            initialfile=initial_name,
            filetypes=[("Excel workbook", "*.xlsx")],
        )
        if not selected:
            return

        workbook = Workbook()
        sheet = workbook.active
        sheet.title = "Books"
        sheet.append(["barcode", "title", "description", "price", "quantity", "subcategory_id"])

        for row in rows:
            sheet.append([
                row.get("barcode", ""),
                row.get("title", ""),
                row.get("description", ""),
                row.get("price", ""),
                row.get("quantity", 0),
                row.get("book_subcategory_id", ""),
            ])

        widths = {"A": 18, "B": 48, "C": 32, "D": 12, "E": 12, "F": 16}
        for column, width in widths.items():
            sheet.column_dimensions[column].width = width

        workbook.save(selected)
        self.status_var.set(f"Exported {len(rows)} row(s) to Excel.")
        messagebox.showinfo("Exported", "The Excel file was created.")

    def build_warnings(self, rows: list[dict]) -> list[str]:
        warnings = []

        if not rows:
            warnings.append("No rows were extracted. Manual review is required.")
            return warnings

        if all(not row.get("barcode") for row in rows):
            warnings.append("The PDF did not include book barcodes. Rows were extracted for Excel conversion, but barcodes must be added before importing into inventory.")

        for index, row in enumerate(rows, start=1):
            if not row.get("title"):
                warnings.append(f"Row {index} is missing a title.")
            if row.get("title") and not has_letter_text(row.get("title", "")):
                warnings.append(f"Row {index} title does not appear to contain letters. Confirm it is correct.")

        return warnings

    def read_state(self) -> dict:
        if self.state_path.is_file():
            try:
                return json.loads(self.state_path.read_text(encoding="utf-8"))
            except Exception:
                return {}
        return {}

    def open_config_folder(self):
        target = self.state_path.parent
        if sys.platform.startswith("win"):
            os.startfile(target)  # type: ignore[attr-defined]
        else:
            messagebox.showinfo("Folder", str(target))


def parse_args():
    parser = argparse.ArgumentParser()
    parser.add_argument("--input", help="PDF file path")
    parser.add_argument("--state", required=True, help="State JSON path shared with Laravel")
    parser.add_argument("--config", help="Desktop config path")
    parser.add_argument("--session", help="Session id for display/logging")
    return parser.parse_args()


def main():
    args = parse_args()
    root = tk.Tk()
    app = BookImporterApp(root, args)
    root.mainloop()


if __name__ == "__main__":
    main()
