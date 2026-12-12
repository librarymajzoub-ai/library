"""Export Kedemos ISBNs from the Laravel app and match them to kedemoseducation.com.

Input: storage/app/kedemos-books.json (JSON from the Laravel books table)
Output: the Windows Desktop/Kedemos_ISBN_Title_Matches.xlsx
"""

from __future__ import annotations

import json
import html
import os
import re
import sys
import time
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path
from typing import Any
from urllib.parse import urlencode
from urllib.request import Request, urlopen

from openpyxl import Workbook
from openpyxl.styles import Alignment, Font, PatternFill
from openpyxl.utils import get_column_letter


ROOT = Path(__file__).resolve().parents[1]
INPUT = ROOT / "storage" / "app" / "kedemos-books.json"
DESKTOP = Path(os.environ.get("USERPROFILE", str(Path.home()))) / "OneDrive" / "Desktop"
if not DESKTOP.exists():
    DESKTOP = Path(os.environ.get("USERPROFILE", str(Path.home()))) / "Desktop"
OUTPUT = DESKTOP / "Kedemos_ISBN_Title_Matches.xlsx"
API_BASE = "https://kedemoseducation.com/fr/wp-json/wc/store/v1/products"


def get_json(url: str, retries: int = 3) -> Any:
    last_error: Exception | None = None
    for attempt in range(retries):
        try:
            request = Request(url, headers={"User-Agent": "Library ISBN export/1.0"})
            with urlopen(request, timeout=45) as response:
                return json.loads(response.read().decode("utf-8"))
        except Exception as exc:  # network interruptions are retried
            last_error = exc
            time.sleep(1.5 * (attempt + 1))
    raise RuntimeError(f"Could not read {url}: {last_error}")


def fetch_page(page: int) -> list[dict[str, Any]]:
    query = urlencode({"per_page": 100, "page": page})
    result = get_json(f"{API_BASE}?{query}")
    return result if isinstance(result, list) else []


def fetch_catalog() -> list[dict[str, Any]]:
    # The API is paginated; fetch several pages concurrently and stop when no
    # additional products are returned.
    pages: dict[int, list[dict[str, Any]]] = {}
    with ThreadPoolExecutor(max_workers=5) as pool:
        futures = {pool.submit(fetch_page, page): page for page in range(1, 11)}
        for future in as_completed(futures):
            page = futures[future]
            try:
                pages[page] = future.result()
            except Exception as exc:
                print(f"Warning: catalog page {page} failed: {exc}", file=sys.stderr)
                pages[page] = []
    products: list[dict[str, Any]] = []
    for page in sorted(pages):
        if not pages[page]:
            break
        products.extend(pages[page])
    return products


def normalize_isbn(value: Any) -> str:
    return "".join(ch for ch in str(value or "") if ch.isdigit())


def full_product_name(product: dict[str, Any]) -> str:
    """Prefer the complete H1 heading used on the product page.

    WooCommerce's API `name` is often shortened (for example, just
    ``Grande Section - Manuel de Maths``), while the first H1 in the product
    description contains the collection name (``Arc-en-ciel`` or ``La Boîte
    aux Lettres``).  Keep the API name as a fallback for products without an
    H1 heading.
    """
    description = str(product.get("description") or "")
    heading = re.search(r"<h1\b[^>]*>(.*?)</h1>", description, flags=re.I | re.S)
    if heading:
        value = html.unescape(re.sub(r"<[^>]+>", "", heading.group(1)))
        value = re.sub(r"\s+", " ", value).strip()
        if value:
            return value
    return str(product.get("name") or "").strip()


def main() -> int:
    if not INPUT.exists():
        raise SystemExit(f"Input file not found: {INPUT}")
    with INPUT.open("r", encoding="utf-8-sig") as handle:
        books = json.load(handle)

    products = fetch_catalog()
    by_sku: dict[str, list[dict[str, Any]]] = {}
    for product in products:
        sku = normalize_isbn(product.get("sku"))
        if sku:
            by_sku.setdefault(sku, []).append(product)

    rows: list[list[str]] = []
    matched = 0
    for book in books:
        isbn = normalize_isbn(book.get("code"))
        candidates = by_sku.get(isbn, [])
        if candidates:
            matched += 1
            names = " / ".join(dict.fromkeys(full_product_name(item) for item in candidates))
            urls = " / ".join(dict.fromkeys(str(item.get("permalink") or "").strip() for item in candidates))
            status = "Matched" if len(candidates) == 1 else f"Matched ({len(candidates)} products)"
        else:
            names = ""
            urls = ""
            status = "Not found on Kedemos website"
        rows.append([
            str(book.get("id") or ""),
            isbn,
            str(book.get("title") or ""),
            names,
            status,
            urls,
        ])

    workbook = Workbook()
    sheet = workbook.active
    sheet.title = "Kedemos ISBN Matches"
    headers = ["Book ID", "ISBN", "Current App Title", "Kedemos Title", "Match Status", "Kedemos Product URL"]
    sheet.append(headers)
    for row in rows:
        sheet.append(row)

    header_fill = PatternFill("solid", fgColor="1F4E78")
    for cell in sheet[1]:
        cell.font = Font(color="FFFFFF", bold=True)
        cell.fill = header_fill
        cell.alignment = Alignment(horizontal="center", vertical="center")
    for row in sheet.iter_rows(min_row=2):
        row[1].number_format = "@"  # preserve leading zeros if a future ISBN has one
        row[5].hyperlink = row[5].value or None
        row[5].style = "Hyperlink" if row[5].value else "Normal"
        for cell in row:
            cell.alignment = Alignment(vertical="top", wrap_text=True)

    widths = [10, 18, 55, 55, 27, 90]
    for index, width in enumerate(widths, 1):
        sheet.column_dimensions[get_column_letter(index)].width = width
    sheet.freeze_panes = "A2"
    sheet.auto_filter.ref = sheet.dimensions
    sheet.row_dimensions[1].height = 24

    summary = workbook.create_sheet("Summary")
    summary.append(["Source", "Value"])
    summary.append(["Generated at", time.strftime("%Y-%m-%d %H:%M:%S")])
    summary.append(["App Kedemos books", len(books)])
    summary.append(["Matched on Kedemos website", matched])
    summary.append(["Not found", len(books) - matched])
    for cell in summary[1]:
        cell.font = Font(color="FFFFFF", bold=True)
        cell.fill = header_fill
    summary.column_dimensions["A"].width = 32
    summary.column_dimensions["B"].width = 24

    OUTPUT.parent.mkdir(parents=True, exist_ok=True)
    workbook.save(OUTPUT)
    print(f"Created: {OUTPUT}")
    print(f"Books: {len(books)} | Matched: {matched} | Not found: {len(books) - matched}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
