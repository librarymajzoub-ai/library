import argparse
import json
import sys
from pathlib import Path

from book_importer_app import extract_structured_rows


def load_config(path: str | None) -> dict:
    if not path:
        return {}

    config_path = Path(path)
    if not config_path.is_file():
        return {}

    try:
        return json.loads(config_path.read_text(encoding="utf-8-sig"))
    except Exception:
        return {}


def main():
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8")

    parser = argparse.ArgumentParser()
    parser.add_argument("--input", required=True)
    parser.add_argument("--config")
    args = parser.parse_args()

    rows, warnings, mode = extract_structured_rows(Path(args.input), load_config(args.config))

    print(json.dumps({
        "rows": rows,
        "warnings": warnings,
        "mode": mode,
    }, ensure_ascii=False))


if __name__ == "__main__":
    main()
