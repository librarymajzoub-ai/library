<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Manrope:wght@400;500;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    @php
        $layout = $layout ?? 'classic';
        $layoutLabels = [
            'classic' => 'Classic Sticker Sheet',
            'card' => 'Card Layout',
            'xp-365b' => 'XP-365B 40mm x 25mm',
            'xp-365b-2up' => '30*10',
            'cm-5-8x4' => '5.8 x 4 cm',
        ];
        $contentMode = $contentMode ?? 'barcode';
        $contentModeLabels = [
            'barcode' => 'Barcode',
            'price' => 'Name + Sale Price',
        ];
        $layoutTitle = $layoutLabels[$layout] ?? $layoutLabels['classic'];
        $contentModeTitle = $contentModeLabels[$contentMode] ?? $contentModeLabels['barcode'];
        $priceLabelBackgroundPath = public_path('images/label-price-background.png');
        $priceLabelBackgroundDataUri = is_file($priceLabelBackgroundPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($priceLabelBackgroundPath))
            : asset('images/label-price-background.png');
    @endphp
    <style>
        :root {
            --paper: #fffdfa;
            --ink: #18181b;
            --muted: #52525b;
            --line: #d6d3d1;
            --accent: #9a3412;
            --page-width: 21cm;
            --page-height: 29.7cm;
            --page-margin-top: 0.4cm;
            --page-margin-right: 0.7cm;
            --page-margin-bottom: 0.4cm;
            --page-margin-left: 0.7cm;
            --label-width: 4.9cm;
            --label-height: 1.7cm;
            --label-columns: 4;
            --label-rows: 17;
            --card-columns: 2;
            --card-rows: 4;
            --card-width: 8.7cm;
            --card-height: 6.1cm;
            --xp-label-width: 40mm;
            --xp-label-height: 25mm;
            --xp-padding-x: 1.5mm;
            --xp-padding-y: 1mm;
            --xp-barcode-narrow-width: 1.5;
            --xp-barcode-height: 34;
            --mini-page-width: 30mm;
            --mini-page-height: 10mm;
            --mini-padding-x: 0.2mm;
            --mini-padding-y: 0.2mm;
            --mini-barcode-height: 9.2;
            --mini-barcode-width: 0.92;
            --price-label-bg: url("{{ asset('images/label-price-background.png') }}");
            --inch-label-width: 5.8cm;
            --inch-label-height: 4cm;
            /* Keep important content inside the printable area of common 58 mm thermal printers. */
            --inch-padding-x: 2mm;
            --inch-padding-y: 1.5mm;
            --inch-barcode-height: 48;
            --inch-barcode-width: 1.45;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Manrope', sans-serif;
            color: var(--ink);
            background: #efe9df;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 5;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 18px 24px;
            background: rgba(255, 250, 244, 0.92);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(24, 24, 27, 0.08);
        }

        .toolbar h1 {
            font-family: 'Syne', sans-serif;
            font-size: 1.35rem;
            margin: 0;
        }

        .toolbar p {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 0.92rem;
        }

        .toolbar-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .toolbar a,
        .toolbar button {
            border: none;
            border-radius: 14px;
            padding: 12px 18px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .toolbar a {
            background: #fff;
            color: var(--ink);
            border: 1px solid rgba(24, 24, 27, 0.1);
        }

        .toolbar button {
            background: linear-gradient(135deg, #c2410c, #9a3412);
            color: #fff;
            box-shadow: 0 18px 28px rgba(154, 52, 18, 0.2);
        }

        .layout-pill {
            display: inline-flex;
            align-items: center;
            margin-top: 10px;
            padding: 8px 12px;
            border-radius: 999px;
            background: rgba(154, 52, 18, 0.1);
            color: var(--accent);
            font-size: 0.78rem;
            font-weight: 700;
        }

        .sheet {
            width: min(100%, 1180px);
            margin: 28px auto 60px;
            padding: 0 16px;
        }

        .sheet-note {
            width: min(100%, 1180px);
            margin: 0 auto 18px;
            padding: 14px 16px;
            border-radius: 16px;
            background: rgba(255, 250, 244, 0.92);
            border: 1px solid rgba(24, 24, 27, 0.08);
            color: var(--muted);
            font-size: 0.92rem;
        }

        .print-page {
            background: var(--paper);
            border: 1px solid rgba(24, 24, 27, 0.08);
            box-shadow: 0 10px 30px rgba(24, 24, 27, 0.06);
        }

        .classic-page {
            width: calc(
                (var(--label-columns) * var(--label-width)) +
                var(--page-margin-left) +
                var(--page-margin-right)
            );
            min-height: calc(
                (var(--label-rows) * var(--label-height)) +
                var(--page-margin-top) +
                var(--page-margin-bottom)
            );
            margin: 0 auto 24px;
            padding: var(--page-margin-top) var(--page-margin-right) var(--page-margin-bottom) var(--page-margin-left);
        }

        .classic-grid {
            display: grid;
            grid-template-columns: repeat(var(--label-columns), var(--label-width));
            grid-auto-rows: var(--label-height);
            gap: 0;
        }

        .classic-label {
            width: var(--label-width);
            height: var(--label-height);
            background: #fff;
            border: 0.02cm solid var(--line);
            padding: 0.08cm 0.12cm 0.08cm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            break-inside: avoid;
            page-break-inside: avoid;
            overflow: hidden;
        }

        .label-name {
            font-weight: 800;
            font-size: 0.26cm;
            line-height: 1.05;
            margin: 0 0 0.04cm;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .label-code {
            font-family: 'DM Mono', monospace;
            font-size: 0.18cm;
            letter-spacing: 0.01cm;
            color: #111827;
            margin-top: 0;
            line-height: 1;
        }

        .label-price {
            font-weight: 800;
            font-size: 0.22cm;
            line-height: 1;
            color: var(--accent);
            margin: 0 0 0.04cm;
        }

        .price-unit-name {
            margin-top: 0.04cm;
            color: var(--muted);
            font-size: 0.11in;
            line-height: 1;
            font-weight: 800;
            text-transform: uppercase;
        }

        .price-lines {
            display: grid;
            gap: 0.04cm;
            justify-items: end;
        }

        .price-line {
            display: flex;
            align-items: baseline;
            justify-content: flex-end;
            gap: 0.08cm;
            white-space: nowrap;
        }

        .price-only-label {
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .price-only-label .price-lines {
            justify-items: center;
        }

        .price-only-label .price-line {
            justify-content: center;
        }

        .price-only-label .classic-price-value,
        .price-only-label .xp-price-value,
        .price-only-label .inch-price-value {
            width: 100%;
            text-align: center;
        }

        .price-only-label .price-line-unit {
            font-size: 0.18cm;
        }

        .price-only-label .price-line-value {
            font-size: 0.42cm;
        }

        .price-line-unit {
            color: var(--muted);
            font-size: 0.1in;
            font-weight: 800;
            line-height: 1;
            text-transform: uppercase;
        }

        .price-line-value {
            color: var(--accent);
            font-weight: 800;
            line-height: 1;
        }

        .classic-price-label {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.12cm;
        }

        .classic-price-label .label-name {
            flex: 1 1 auto;
            margin: 0;
        }

        .classic-price-label .label-price {
            flex: 0 0 auto;
            margin: 0;
            font-size: 0.28cm;
        }

        .classic-price-value .price-line-value {
            font-size: 0.25cm;
        }

        .classic-price-value,
        .xp-price-value,
        .inch-price-value {
            flex: 0 0 auto;
            text-align: right;
        }

        body.content-price .classic-label,
        body.content-price .card-label,
        body.content-price .xp-label-page,
        body.content-price .xp-two-up-slot,
        body.content-price .inch-label-page {
            position: relative;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.72), rgba(255, 255, 255, 0.72)),
                var(--price-label-bg);
            background-size: cover, 62% auto;
            background-position: center;
            background-repeat: no-repeat;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .price-label-watermark {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 62%;
            max-width: 62%;
            height: auto;
            transform: translate(-50%, -50%);
            opacity: 0.5;
            object-fit: contain;
            pointer-events: none;
            z-index: 1;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body.layout-cm-5-8x4.content-price .inch-label-page {
            background-image: none;
        }

        body.layout-xp-365b.content-price .xp-label-page {
            background-image: none;
        }

        .classic-price-label,
        .card-price-only,
        .xp-price-label,
        .mini-price-label,
        .inch-price-label {
            position: relative;
            z-index: 2;
        }

        .barcode-shell {
            margin-top: 0.08cm;
            background: #fff;
            padding: 0;
            min-height: 0.66cm;
        }

        .barcode {
            width: 100%;
            height: 0.62cm;
        }

        .card-page {
            width: min(100%, 20cm);
            min-height: 28cm;
            margin: 0 auto 24px;
            padding: 1cm;
        }

        .card-grid {
            display: grid;
            grid-template-columns: repeat(var(--card-columns), var(--card-width));
            grid-auto-rows: var(--card-height);
            gap: 0.7cm;
            justify-content: center;
        }

        .card-label {
            height: var(--card-height);
            padding: 0.42cm;
            border-radius: 0.38cm;
            border: 0.03cm solid #d6c6b8;
            background:
                linear-gradient(160deg, rgba(255,255,255,0.98), rgba(250, 245, 238, 0.96)),
                radial-gradient(circle at top right, rgba(251, 191, 36, 0.18), transparent 28%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .card-kicker {
            font-size: 0.25cm;
            letter-spacing: 0.08cm;
            text-transform: uppercase;
            color: #9a3412;
            font-weight: 800;
            margin-bottom: 0.18cm;
        }

        .card-name {
            font-family: 'Syne', sans-serif;
            font-size: 0.58cm;
            line-height: 1.02;
            margin: 0;
            max-height: 1.8cm;
            overflow: hidden;
        }

        .card-meta {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 0.28cm;
            margin-top: 0.3cm;
        }

        .card-code {
            font-family: 'DM Mono', monospace;
            font-size: 0.28cm;
            line-height: 1.3;
            color: #3f3f46;
        }

        .card-price {
            margin-top: 0.18cm;
            font-size: 0.46cm;
            font-weight: 800;
            color: var(--accent);
        }

        .card-price-only {
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0.42cm;
        }

        .card-price-only .card-name {
            max-height: 2.8cm;
        }

        .card-price-only .card-price {
            margin-top: 0;
            font-size: 0.72cm;
        }

        .card-price-only .price-unit-name {
            font-size: 0.26cm;
        }

        .card-price-only .price-line-value {
            font-size: 0.52cm;
        }

        .card-price-only .price-line-unit {
            font-size: 0.24cm;
        }

        .card-price-only.price-only-label .price-line-value {
            font-size: 1.25cm;
        }

        .card-price-only.price-only-label .price-line-unit {
            font-size: 0.38cm;
        }

        .card-barcode-shell {
            width: 3.7cm;
            padding: 0.1cm 0;
        }

        .card-barcode {
            width: 100%;
            height: 1.05cm;
        }

        .xp-sheet {
            width: min(100%, 720px);
            margin: 28px auto 60px;
            padding: 0 16px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 16px;
        }

        .xp-label-page {
            width: var(--xp-label-width);
            height: var(--xp-label-height);
            margin: 0 auto;
            padding: var(--xp-padding-y) var(--xp-padding-x);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .inch-label-page {
            width: var(--inch-label-width);
            height: var(--inch-label-height);
            margin: 0 auto;
            padding: var(--inch-padding-y) var(--inch-padding-x);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .inch-label-top {
            min-height: 0;
        }

        .inch-label-name {
            margin: 0;
            font-size: 0.155in;
            line-height: 1.08;
            font-weight: 800;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .inch-label-subcategory {
            margin-top: 0.025in;
            font-size: 0.07in;
            line-height: 1.1;
            color: var(--muted);
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .inch-label-code {
            font-family: 'DM Mono', monospace;
            font-size: 0.105in;
            line-height: 1.2;
            font-weight: 700;
            letter-spacing: 0.004in;
            color: #111827;
            margin-bottom: 0.04in;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .inch-barcode-shell {
            width: 100%;
            height: 0.55in;
            padding: 0.02in 0.02in 0;
            border-top: 0.01in solid #e7e5e4;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #fff;
        }

        .inch-barcode {
            width: 100%;
            height: 100%;
        }

        .inch-price-label {
            height: 100%;
            min-height: 0;
            display: grid;
            grid-template-rows: minmax(0, 1fr) auto;
            align-items: center;
            gap: 1.5mm;
            text-align: center;
        }

        .inch-price-label .inch-label-name {
            width: 100%;
            font-size: 4mm;
            line-height: 1.12;
            -webkit-line-clamp: 2;
            overflow-wrap: anywhere;
        }

        .inch-label-price {
            color: #9a3412;
            font-size: 0.235in;
            line-height: 1;
            font-weight: 800;
            white-space: nowrap;
        }

        .inch-price-value .price-line-value {
            font-size: 6.2mm;
            letter-spacing: -0.15mm;
        }

        .inch-price-value .price-line-unit {
            font-size: 2.4mm;
        }

        .inch-price-value {
            width: 100%;
            text-align: center;
        }

        .inch-price-value .price-lines {
            width: 100%;
            gap: 0.8mm;
            justify-items: center;
        }

        .inch-price-value .price-line {
            width: 100%;
            justify-content: center;
            gap: 1.2mm;
        }

        .inch-price-label.price-only-label .price-line-value {
            font-size: 9mm;
        }

        .inch-price-label.price-only-label .price-line-unit {
            font-size: 3mm;
        }

        .xp-label-top {
            min-height: 0;
        }

        .xp-label-name {
            margin: 0;
            font-size: 2.55mm;
            line-height: 1.08;
            font-weight: 800;
            letter-spacing: 0;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .xp-label-subcategory {
            margin-top: 0.3mm;
            font-size: 1.25mm;
            line-height: 1.1;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .xp-label-price {
            margin-top: 0.45mm;
            font-size: 2.1mm;
            line-height: 1;
            color: #9a3412;
            font-weight: 800;
        }

        .xp-price-label {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8mm;
        }

        .xp-price-label .xp-label-name {
            flex: 1 1 auto;
            -webkit-line-clamp: 3;
        }

        .xp-price-label .xp-label-price {
            margin-top: 0;
            font-size: 3.3mm;
        }

        .xp-price-value .price-line-value {
            font-size: 2.35mm;
        }

        .xp-price-value .price-line-unit {
            font-size: 1.25mm;
        }

        .xp-price-label.price-only-label .price-line-value {
            font-size: 8.5mm;
        }

        .xp-price-label.price-only-label .price-line-unit {
            font-size: 2.4mm;
        }

        .xp-label-bottom {
            margin-top: 0.35mm;
        }

        .xp-label-code {
            font-family: 'DM Mono', monospace;
            font-size: 1.8mm;
            line-height: 1.2;
            font-weight: 700;
            letter-spacing: 0;
            color: #111827;
            margin-bottom: 0.25mm;
            padding: 0;
            border: 0;
            background: #fff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .xp-barcode-shell {
            width: 100%;
            height: 12mm;
            padding: 0;
            border: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #fff;
        }

        .xp-barcode {
            width: 100%;
            height: 100%;
        }

        .xp-two-up-page {
            width: var(--mini-page-width);
            height: var(--mini-page-height);
            margin: 0 auto;
            padding: var(--mini-padding-y) var(--mini-padding-x);
            display: flex;
            align-items: stretch;
            justify-content: center;
            overflow: hidden;
        }

        .xp-two-up-slot {
            width: 100%;
            height: 100%;
            border: none;
            border-radius: 0;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            overflow: hidden;
        }

        .xp-two-up-barcode {
            width: 100%;
            height: 100%;
        }

        .mini-price-label {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8mm;
            font-weight: 800;
        }

        .mini-price-name {
            min-width: 0;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            font-size: 2.1mm;
            line-height: 1;
        }

        .mini-price-value {
            flex: 0 0 auto;
            color: #9a3412;
            font-size: 2.4mm;
            line-height: 1;
        }

        .mini-price-label.price-only-label .mini-price-value {
            font-size: 3.6mm;
        }

        .xp-print-warning {
            margin-top: 10px;
            font-size: 0.84rem;
            line-height: 1.5;
            color: #7c2d12;
        }

        .printer-settings {
            margin: 8px 0 0;
            padding-left: 18px;
        }

        .printer-settings li + li {
            margin-top: 3px;
        }

        @media print {
            @page {
                size: {{
                    $layout === 'xp-365b'
                        ? '40mm 25mm'
                        : ($layout === 'xp-365b-2up'
                            ? '30mm 10mm'
                            : ($layout === 'cm-5-8x4' ? '5.8cm 4cm' : '21cm 29.7cm'))
                }};
                margin: 0;
            }

            html,
            body {
                background: #fff;
                margin: 0;
                padding: 0;
            }

            .toolbar,
            .sheet-note {
                display: none;
            }

            .sheet {
                margin: 0;
                padding: 0;
                width: auto;
            }

            .xp-sheet {
                margin: 0;
                padding: 0;
                display: block;
                width: auto;
            }

            .classic-page,
            .card-page,
            .xp-label-page,
            .inch-label-page,
            .xp-two-up-page {
                width: var(--page-width);
                min-height: var(--page-height);
                margin: 0;
                border: none;
                box-shadow: none;
                break-after: page;
                page-break-after: always;
            }

            .classic-page:last-child,
            .card-page:last-child,
            .xp-label-page:last-child,
            .inch-label-page:last-child,
            .xp-two-up-page:last-child {
                break-after: auto;
                page-break-after: auto;
            }

            .classic-page {
                padding: var(--page-margin-top) var(--page-margin-right) var(--page-margin-bottom) var(--page-margin-left);
            }

            .card-page {
                padding: 1cm;
            }

            body.layout-xp-365b .xp-label-page,
            body.layout-cm-5-8x4 .inch-label-page,
            body.layout-xp-365b-2up .xp-two-up-page {
                min-width: 0;
            }

            body.layout-xp-365b .xp-label-page {
                width: var(--xp-label-width);
                min-width: var(--xp-label-width);
                max-width: var(--xp-label-width);
                height: var(--xp-label-height);
                min-height: var(--xp-label-height);
                max-height: var(--xp-label-height);
                margin: 0;
                padding: var(--xp-padding-y) var(--xp-padding-x);
            }

            body.layout-xp-365b-2up .xp-two-up-page {
                width: var(--mini-page-width);
                min-width: var(--mini-page-width);
                max-width: var(--mini-page-width);
                height: var(--mini-page-height);
                min-height: var(--mini-page-height);
            }

            body.layout-cm-5-8x4 .inch-label-page {
                width: var(--inch-label-width);
                min-width: var(--inch-label-width);
                max-width: var(--inch-label-width);
                height: var(--inch-label-height);
                min-height: var(--inch-label-height);
                max-height: var(--inch-label-height);
                padding: var(--inch-padding-y) var(--inch-padding-x);
                overflow: hidden;
            }

            body.layout-xp-365b .print-page,
            body.layout-cm-5-8x4 .print-page,
            body.layout-xp-365b-2up .print-page {
                border: none;
                box-shadow: none;
                background: #fff;
                break-after: auto;
                page-break-after: auto;
            }
        }
    </style>
</head>
<body class="layout-{{ $layout }} content-{{ $contentMode }}">
    @php
        $unitLabel = fn (array $label) => in_array(strtolower(trim((string) ($label['unit_name'] ?? 'Pcs'))), ['piece', 'pieces', 'pcs'], true)
            ? null
            : (string) $label['unit_name'];
        $priceLines = fn (array $label) => ! empty($label['price_lines'])
            ? $label['price_lines']
            : [[
                'name' => $label['unit_name'] ?? 'Pcs',
                'sale_price' => $label['sale_price'] ?? 0,
            ]];
        $hasLabelName = fn (array $label) => trim((string) ($label['name'] ?? '')) !== '';
    @endphp
    <div class="toolbar">
        <div>
            <h1>Item Label Print Sheet</h1>
            <p>{{ $labels->count() }} labels ready for printing.</p>
            <div class="layout-pill">{{ $layoutTitle }} · {{ $contentModeTitle }}</div>
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('item-labels.index') }}">Back</a>
            <button type="button" onclick="window.print()">Print Labels</button>
        </div>
    </div>

    @if($layout === 'classic')
        <div class="sheet-note">
            Classic sheet layout for A4 sticker paper with 4 columns and 17 rows per page.
        </div>

        <div class="sheet">
            @foreach($labels->chunk(68) as $pageLabels)
                <section class="print-page classic-page">
                    <div class="classic-grid">
                        @foreach($pageLabels as $label)
                            <article class="classic-label">
                                @if($contentMode === 'price')
                                    <img class="price-label-watermark" src="{{ $priceLabelBackgroundDataUri }}" alt="">
                                    <div class="classic-price-label{{ $hasLabelName($label) ? '' : ' price-only-label' }}">
                                        @if($hasLabelName($label))
                                            <div class="label-name">{{ $label['name'] }}</div>
                                        @endif
                                        <div class="classic-price-value">
                                            <div class="price-lines">
                                                @foreach($priceLines($label) as $line)
                                                    <div class="price-line">
                                                        @if(! in_array(strtolower(trim((string) ($line['name'] ?? 'Pcs'))), ['piece', 'pieces', 'pcs'], true))
                                                            <span class="price-line-unit">{{ $line['name'] }}</span>
                                                        @else
                                                            <span class="price-line-unit">Pcs</span>
                                                        @endif
                                                        <span class="price-line-value">${{ number_format((float) ($line['sale_price'] ?? 0), 3) }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div>
                                        <div class="label-name">{{ $label['name'] }}</div>
                                        <div class="label-code">{{ $label['code'] }}</div>
                                        <div class="barcode-shell">
                                            <svg class="barcode" data-code="{{ $label['code'] }}"></svg>
                                        </div>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @elseif($layout === 'card')
        <div class="sheet-note">
            Card layout for larger shelf labels, bins, showcases, or display cards on A4 paper.
        </div>

        <div class="sheet">
            @foreach($labels->chunk(8) as $pageLabels)
                <section class="print-page card-page">
                    <div class="card-grid">
                        @foreach($pageLabels as $label)
                            <article class="card-label">
                                @if($contentMode === 'price')
                                    <img class="price-label-watermark" src="{{ $priceLabelBackgroundDataUri }}" alt="">
                                    <div class="card-price-only{{ $hasLabelName($label) ? '' : ' price-only-label' }}">
                                        @if($hasLabelName($label))
                                            <h2 class="card-name">{{ $label['name'] }}</h2>
                                        @endif
                                        <div>
                                            <div class="price-lines">
                                                @foreach($priceLines($label) as $line)
                                                    <div class="price-line">
                                                        <span class="price-line-unit">{{ in_array(strtolower(trim((string) ($line['name'] ?? 'Pcs'))), ['piece', 'pieces', 'pcs'], true) ? 'Pcs' : $line['name'] }}</span>
                                                        <span class="price-line-value">${{ number_format((float) ($line['sale_price'] ?? 0), 3) }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div>
                                        <div class="card-kicker">Library Label</div>
                                        <h2 class="card-name">{{ $label['name'] }}</h2>
                                    </div>
                                    <div class="card-meta">
                                        <div class="card-code">{{ $label['code'] }}</div>
                                        <div class="card-barcode-shell">
                                            <svg class="card-barcode barcode" data-code="{{ $label['code'] }}"></svg>
                                        </div>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @elseif($layout === 'xp-365b')
        <div class="sheet-note">
            XP-365B thermal label layout sized for 40mm x 25mm stickers. Each label prints as its own page so the printer can feed one sticker at a time.
            <div class="xp-print-warning">
                @if($contentMode === 'price')
                    Use <strong>Actual size / 100%</strong> and <strong>1 page per sheet</strong> so the name and price stay aligned on each sticker.
                @else
                    For readable barcodes, set the browser print dialog to <strong>Actual size / 100%</strong> and <strong>1 page per sheet</strong>. If the dialog shrinks 2 labels onto 1 sticker, the barcode may become too small to scan.
                @endif
            </div>
        </div>

        <div class="xp-sheet">
            @foreach($labels as $label)
                <section class="print-page xp-label-page">
                    @if($contentMode === 'price')
                        <div class="xp-price-label{{ $hasLabelName($label) ? '' : ' price-only-label' }}">
                            @if($hasLabelName($label))
                                <h2 class="xp-label-name">{{ $label['name'] }}</h2>
                            @endif
                            <div class="xp-price-value">
                                <div class="price-lines">
                                    @foreach($priceLines($label) as $line)
                                        <div class="price-line">
                                            <span class="price-line-unit">{{ in_array(strtolower(trim((string) ($line['name'] ?? 'Pcs'))), ['piece', 'pieces', 'pcs'], true) ? 'Pcs' : $line['name'] }}</span>
                                            <span class="price-line-value">${{ number_format((float) ($line['sale_price'] ?? 0), 3) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="xp-label-top">
                            <h2 class="xp-label-name">{{ $label['name'] }}</h2>
                            <div class="xp-label-subcategory">{{ $label['subcategory'] ?? 'Item' }}</div>
                        </div>
                        <div class="xp-label-bottom">
                            <div class="xp-label-code">{{ $label['code'] }}</div>
                            <div class="xp-barcode-shell">
                                <svg class="xp-barcode barcode" data-code="{{ $label['code'] }}"></svg>
                            </div>
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    @elseif($layout === 'cm-5-8x4')
        <div class="sheet-note">
            5.8 x 4 cm label layout. Each selected copy prints as its own label page.
            <div class="xp-print-warning">
                @if($contentMode === 'price')
                    Use the following printer settings so the name and sale price fit the label correctly:
                @else
                    Use the following printer settings for a readable barcode:
                @endif
                <ul class="printer-settings">
                    <li>In the <strong>printer driver</strong>, create/select a label stock that is exactly <strong>58 mm wide × 40 mm long</strong>.</li>
                    <li>Do not force Portrait or Landscape. Before printing, confirm the preview page itself measures <strong>58 × 40 mm</strong> (width × height).</li>
                    <li>Scale: <strong>Actual size / 100%</strong>; disable Fit, Shrink, or Scale to fit.</li>
                    <li>Margins: <strong>None / 0</strong>; turn off headers and footers; use <strong>1 page per sheet</strong>. Ensure the printer's label/gap sensor is calibrated for the loaded 40 mm labels.</li>
                </ul>
            </div>
        </div>

        <div class="xp-sheet">
            @foreach($labels as $label)
                <section class="print-page inch-label-page">
                    @if($contentMode === 'price')
                        <div class="inch-price-label{{ $hasLabelName($label) ? '' : ' price-only-label' }}">
                            @if($hasLabelName($label))
                                <h2 class="inch-label-name">{{ $label['name'] }}</h2>
                            @endif
                            <div class="inch-price-value">
                                <div class="price-lines">
                                    @foreach($priceLines($label) as $line)
                                        <div class="price-line">
                                            <span class="price-line-unit">{{ in_array(strtolower(trim((string) ($line['name'] ?? 'Pcs'))), ['piece', 'pieces', 'pcs'], true) ? 'Pcs' : $line['name'] }}</span>
                                            <span class="price-line-value">${{ number_format((float) ($line['sale_price'] ?? 0), 3) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="inch-label-top">
                            <h2 class="inch-label-name">{{ $label['name'] }}</h2>
                            <div class="inch-label-subcategory">{{ $label['subcategory'] ?? 'Item' }}</div>
                        </div>
                        <div>
                            <div class="inch-label-code">{{ $label['code'] }}</div>
                            <div class="inch-barcode-shell">
                                <svg class="inch-barcode barcode" data-code="{{ $label['code'] }}"></svg>
                            </div>
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    @elseif($layout === 'xp-365b-2up')
        <div class="sheet-note">
            30*10 layout. Each page prints one 30mm x 10mm sticker.
            <div class="xp-print-warning">
                @if($contentMode === 'price')
                    Use <strong>Actual size / 100%</strong> and <strong>1 page per sheet</strong>. This layout prints one compact name and price sticker per page.
                @else
                    Use <strong>Actual size / 100%</strong> and <strong>1 page per sheet</strong>. This layout prints one barcode-only sticker per page.
                @endif
            </div>
        </div>

        <div class="xp-sheet">
            @foreach($labels as $pairLabel)
                <section class="print-page xp-two-up-page">
                    <div class="xp-two-up-slot">
                        @if($contentMode === 'price')
                            <img class="price-label-watermark" src="{{ $priceLabelBackgroundDataUri }}" alt="">
                            <div class="mini-price-label{{ $hasLabelName($pairLabel) ? '' : ' price-only-label' }}">
                                @if($hasLabelName($pairLabel))
                                    <span class="mini-price-name">{{ $pairLabel['name'] }}</span>
                                @endif
                                <span class="mini-price-value">
                                    @foreach($priceLines($pairLabel) as $line)
                                        {{ in_array(strtolower(trim((string) ($line['name'] ?? 'Pcs'))), ['piece', 'pieces', 'pcs'], true) ? 'Pcs' : $line['name'] }} ${{ number_format((float) ($line['sale_price'] ?? 0), 3) }}@if(! $loop->last) / @endif
                                    @endforeach
                                </span>
                            </div>
                        @else
                            <svg class="xp-two-up-barcode barcode" data-code="{{ $pairLabel['code'] }}"></svg>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    @else
        <div class="sheet-note">
            Card layout for larger shelf labels, bins, showcases, or display cards on A4 paper.
        </div>

        <div class="sheet">
            @foreach($labels->chunk(8) as $pageLabels)
                <section class="print-page card-page">
                    <div class="card-grid">
                        @foreach($pageLabels as $label)
                            <article class="card-label">
                                @if($contentMode === 'price')
                                    <img class="price-label-watermark" src="{{ $priceLabelBackgroundDataUri }}" alt="">
                                    <div class="card-price-only{{ $hasLabelName($label) ? '' : ' price-only-label' }}">
                                        @if($hasLabelName($label))
                                            <h2 class="card-name">{{ $label['name'] }}</h2>
                                        @endif
                                        <div>
                                            <div class="price-lines">
                                                @foreach($priceLines($label) as $line)
                                                    <div class="price-line">
                                                        <span class="price-line-unit">{{ in_array(strtolower(trim((string) ($line['name'] ?? 'Pcs'))), ['piece', 'pieces', 'pcs'], true) ? 'Pcs' : $line['name'] }}</span>
                                                        <span class="price-line-value">${{ number_format((float) ($line['sale_price'] ?? 0), 3) }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div>
                                        <div class="card-kicker">Library Label</div>
                                        <h2 class="card-name">{{ $label['name'] }}</h2>
                                    </div>
                                    <div class="card-meta">
                                        <div class="card-code">{{ $label['code'] }}</div>
                                        <div class="card-barcode-shell">
                                            <svg class="card-barcode barcode" data-code="{{ $label['code'] }}"></svg>
                                        </div>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
    <script>
        document.querySelectorAll('.barcode').forEach(function (node) {
            const code = node.dataset.code;
            if (!code) {
                return;
            }

            const isCard = node.classList.contains('card-barcode');
            const isXp = node.classList.contains('xp-barcode');
            const isXpTwoUp = node.classList.contains('xp-two-up-barcode');
            const isInch = node.classList.contains('inch-barcode');

            JsBarcode(node, code, {
                format: 'CODE128',
                displayValue: false,
                margin: isXp ? 8 : (isInch ? 2 : (isXpTwoUp ? 0 : 0)),
                lineColor: '#000000',
                height: isXp
                    ? parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--xp-barcode-height')) || 30
                    : (isInch
                        ? parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--inch-barcode-height')) || 48
                        : (isXpTwoUp
                            ? parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--mini-barcode-height')) || 8
                            : (isCard ? 42 : 24))),
                width: isXp
                    ? parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--xp-barcode-narrow-width')) || 1.6
                    : (isInch
                        ? parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--inch-barcode-width')) || 1.45
                        : (isXpTwoUp
                            ? parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--mini-barcode-width')) || 0.82
                            : (isCard ? 1.35 : 1.05)))
            });
        });
    </script>
</body>
</html>
