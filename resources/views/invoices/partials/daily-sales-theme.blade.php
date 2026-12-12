<style>
/* Invoice module visual system — aligned with Daily Customer Sales. */
.invoice-screen-shell{max-width:1500px!important;margin:0 auto;padding-top:2rem!important}
.invoice-screen-shell .background-pattern,.invoice-screen-shell~.background-pattern,.ambient-glow{display:none!important}
.invoice-screen-shell .back-btn{min-height:42px;padding:9px 15px;border:1px solid #8f2945;border-radius:2px;background:transparent;color:#d68ca0;text-decoration:none;font-size:.82rem;font-weight:750;letter-spacing:0;box-shadow:none}
.invoice-screen-shell .back-btn:hover{background:rgba(111,16,40,.08);color:#f0b7c7;transform:none}
.invoice-screen-shell .inv-card{overflow:visible;border:1px solid var(--theme-surface-border,rgba(111,16,40,.16));border-radius:0;background:var(--theme-surface,#fff);box-shadow:var(--theme-shadow,0 14px 35px rgba(45,18,28,.07))}
.invoice-screen-shell .inv-card-header{padding:22px 24px 18px;border:0;border-bottom:1px solid var(--theme-table-border,rgba(111,16,40,.12));border-radius:0;background:transparent}
.invoice-screen-shell .inv-card-header::after,.invoice-screen-shell .header-label,.invoice-screen-shell .header-ornament{display:none}
.invoice-screen-shell .header-title{margin:0;color:var(--text-primary,#24191d);font-family:inherit;font-size:clamp(1.65rem,2.6vw,2.35rem);font-weight:800;letter-spacing:-.025em}
.invoice-screen-shell .inv-card-body{padding:22px 24px 26px}
.invoice-screen-shell .invoice-overview-strip{display:none}
.invoice-screen-shell .invoice-workspace{display:grid;grid-template-columns:minmax(0,1fr) minmax(310px,25%);gap:18px;align-items:start}
.invoice-screen-shell .invoice-main-column,.invoice-screen-shell .invoice-side-column{min-width:0}
.invoice-screen-shell .invoice-side-column{position:sticky;top:18px;padding-left:18px;border-left:1px solid var(--theme-table-border,rgba(111,16,40,.12))}
.invoice-screen-shell .section-block{margin:0 0 22px;padding:0;border:0;border-radius:0;background:transparent;box-shadow:none}
.invoice-screen-shell .section-label{display:flex;align-items:center;gap:9px;margin:0 0 14px;padding:0 0 9px;border-bottom:1px solid #8f2945;color:#9a1738;font-family:inherit;font-size:1rem;font-weight:800;letter-spacing:0;text-transform:none}
.invoice-screen-shell .section-label span{display:none}
.invoice-screen-shell .field-label{display:block;margin:0 0 6px;color:var(--text-primary,#24191d);font-family:inherit;font-size:.76rem;font-weight:750;letter-spacing:0;text-transform:none}
.invoice-screen-shell .inv-input,.invoice-screen-shell .inv-select{min-height:43px;padding:9px 11px;border:1px solid var(--theme-input-border,rgba(111,16,40,.22));border-radius:2px;background:var(--theme-input-bg,#fff);color:var(--text-primary,#24191d);font-family:inherit;font-size:.84rem;box-shadow:none}
.invoice-screen-shell textarea.inv-input{min-height:43px;resize:vertical}
.invoice-screen-shell .inv-input:focus,.invoice-screen-shell .inv-select:focus{border-color:#8f2945;box-shadow:0 0 0 3px rgba(111,16,40,.1);outline:0}
.invoice-screen-shell .inv-input[readonly],.invoice-screen-shell .inv-input:disabled,.invoice-screen-shell .inv-select:disabled{background:rgba(111,16,40,.035);opacity:.8}
.invoice-screen-shell .add-item-stack{padding:0;border:0;border-radius:0;background:transparent}
.invoice-screen-shell .icon-btn,.invoice-screen-shell .add-btn{min-height:43px;border:1px solid #8f2945;border-radius:2px;background:transparent;color:#d68ca0;font-family:inherit;font-size:.8rem;font-weight:750;box-shadow:none}
.invoice-screen-shell .add-btn{background:#6f1028;color:#fff}
.invoice-screen-shell .icon-btn:hover,.invoice-screen-shell .add-btn:hover{background:#851633;color:#fff;transform:none}
.invoice-screen-shell .landscape-table-shell{border:1px solid var(--theme-table-border,rgba(111,16,40,.12));border-radius:0;background:transparent}
.invoice-screen-shell .inv-table{min-width:850px;border-collapse:collapse;color:var(--text-primary,#24191d)}
.invoice-screen-shell .inv-table thead{background:rgba(111,16,40,.065)}
.invoice-screen-shell .inv-table th{padding:10px 11px;border:0;border-bottom:1px solid rgba(111,16,40,.18);color:var(--text-primary,#24191d);font-family:inherit;font-size:.69rem;font-weight:800;letter-spacing:.035em;text-transform:uppercase}
.invoice-screen-shell .inv-table td{padding:9px 11px;border:0;border-bottom:1px solid var(--theme-table-border,rgba(111,16,40,.1));background:transparent;color:var(--text-primary,#24191d);font-size:.79rem}
.invoice-screen-shell .inv-table tbody tr:hover td{background:rgba(111,16,40,.035)}
.invoice-screen-shell .line-items-quantity-total{padding:10px 12px;border:0;background:rgba(111,16,40,.04);color:var(--text-primary,#24191d);font-size:.78rem}
.invoice-screen-shell .section-block-table{margin-bottom:0}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table){margin-bottom:10px}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .section-label{margin-bottom:8px;padding-bottom:6px;font-size:.88rem}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .row{--bs-gutter-x:.55rem;--bs-gutter-y:.35rem}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .field-label{margin-bottom:3px;font-size:.7rem}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .inv-input,.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .inv-select,.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .icon-btn,.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .add-btn{min-height:34px;height:34px;padding:5px 8px;font-size:.77rem}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) textarea.inv-input{min-height:34px;height:34px;padding-top:6px;resize:none}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .mb-3{margin-bottom:.45rem!important}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) label.d-flex{align-items:center!important;max-width:none!important}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) label.d-flex .form-check-input{margin-top:0!important}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) label.d-flex small{display:inline!important;margin-left:7px;font-size:.68rem;line-height:1.2}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .add-item-stack{display:grid;gap:4px}
.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .add-item-stock{display:flex;align-items:center}
.invoice-screen-shell .section-block-table .landscape-table-shell{max-height:572px;overflow:auto;scrollbar-gutter:stable}
.invoice-screen-shell .section-block-table .inv-table thead th{position:sticky;top:0;z-index:3;height:32px;padding:5px 7px;background:var(--theme-surface,#fff);box-shadow:inset 0 -1px rgba(111,16,40,.18)}
.invoice-screen-shell .section-block-table .inv-table td{height:34px;padding:3px 7px;line-height:1.15;vertical-align:middle}
.invoice-screen-shell .section-block-table .item-description-cell{max-width:280px;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;overflow-wrap:normal;line-height:1.15}
.invoice-screen-shell .section-block-table .item-description-cell .item-barcode{display:none}
.invoice-edit-shell .section-block-table .item-description-cell .item-full-name{display:inline}
.invoice-edit-shell .section-block-table .item-description-cell .item-full-name+.item-barcode{display:inline;margin-left:8px;color:var(--text-muted,#766b70);font-size:.68rem;font-weight:600}
.invoice-screen-shell .section-block-table .row-input,.invoice-screen-shell .section-block-table .item-qty,.invoice-screen-shell .section-block-table input:not([type="hidden"]){min-height:26px!important;height:26px;padding:2px 5px;border-radius:2px;font-size:.74rem;line-height:1}
.invoice-screen-shell .section-block-table .del-btn{min-height:26px!important;height:26px;padding:2px 7px;border-radius:2px;line-height:1}
.invoice-screen-shell .section-block-table .line-items-quantity-total{position:sticky;bottom:0;z-index:3;min-height:30px;padding:6px 9px;background:var(--theme-surface,#fff);color:var(--text-primary,#24191d)!important;box-shadow:inset 0 1px var(--theme-table-border,rgba(111,16,40,.1))}
.invoice-screen-shell .section-block-table .line-items-quantity-total strong,.invoice-screen-shell #total-item-quantity{color:#d68ca0!important;font-weight:850;text-shadow:none}
.invoice-screen-shell .invoice-side-column .section-block{margin:0}
.invoice-screen-shell .totals-grid{display:grid!important;grid-template-columns:1fr!important;gap:0!important}
.invoice-screen-shell .totals-grid>[class*="col-"]{display:grid;grid-template-columns:minmax(115px,1fr) minmax(120px,1fr);align-items:center;width:100%!important;padding:8px 0!important;border-bottom:1px solid var(--theme-table-border,rgba(111,16,40,.1))}
.invoice-screen-shell .totals-grid .field-label{margin:0;padding-right:10px}
.invoice-screen-shell .totals-grid .inv-input{min-height:39px;text-align:right!important}
.invoice-screen-shell .save-btn{min-height:52px;margin-top:16px!important;border:0;border-radius:2px;background:#6f1028;color:#fff;font-family:inherit;font-size:.9rem;font-weight:800;box-shadow:none}
.invoice-screen-shell .save-btn:hover{background:#851633;transform:none}
.invoice-screen-shell .invoice-bubble{border-radius:2px;box-shadow:none}
.invoice-screen-shell .form-check-input{border-color:#8f2945;border-radius:2px;accent-color:#6f1028}

/* Invoice ledger/list */
.invoice-ledger-theme.detail-shell{min-height:100vh;background:transparent;color:var(--text-primary,#24191d)}
.invoice-ledger-theme .detail-orb{display:none}
.invoice-ledger-theme .detail-title{color:var(--text-primary,#24191d);font-family:inherit;font-size:clamp(1.7rem,3vw,2.5rem);font-weight:800;letter-spacing:-.025em}
.invoice-ledger-theme .detail-kicker{display:none}
.invoice-ledger-theme .glass-panel{border:1px solid var(--theme-surface-border,rgba(111,16,40,.16))!important;border-radius:0;background:var(--theme-surface,#fff);box-shadow:var(--theme-shadow,0 14px 35px rgba(45,18,28,.07));backdrop-filter:none}
.invoice-ledger-theme .metric-label{color:var(--text-primary,#24191d);font-family:inherit;font-size:.74rem;font-weight:750;letter-spacing:0;text-transform:none}
.invoice-ledger-theme .pro-input{min-height:43px;border:1px solid var(--theme-input-border,rgba(111,16,40,.22));border-radius:2px;background:var(--theme-input-bg,#fff);color:var(--text-primary,#24191d);font-family:inherit;font-size:.82rem}
.invoice-ledger-theme .action-link{min-height:42px;padding:9px 15px;border-radius:2px;font-family:inherit;font-size:.78rem;font-weight:750}
.invoice-ledger-theme .action-link-primary{background:#6f1028;color:#fff}
.invoice-ledger-theme .action-link-muted,.invoice-ledger-theme .action-link-warm{border:1px solid #8f2945;background:transparent;color:#d68ca0}
.invoice-ledger-theme .invoice-list{padding:0}
.invoice-ledger-theme .invoice-card{border:0;border-bottom:1px solid var(--theme-table-border,rgba(111,16,40,.1));border-radius:0;background:transparent}
.invoice-ledger-theme .invoice-card-toggle{padding:14px 18px;color:var(--text-primary,#24191d)}
.invoice-ledger-theme .invoice-card-toggle:hover,.invoice-ledger-theme .invoice-card-toggle[aria-expanded="true"]{background:rgba(111,16,40,.055)}
.invoice-ledger-theme .invoice-number-badge,.invoice-ledger-theme .invoice-toggle-indicator,.invoice-ledger-theme .invoice-count-badge{border:1px solid rgba(111,16,40,.22);border-radius:2px;background:rgba(111,16,40,.05);color:#d68ca0;font-family:inherit}
.invoice-ledger-theme .invoice-entity,.invoice-ledger-theme .text-white,.invoice-ledger-theme .text{color:var(--text-primary,#24191d)!important}
.invoice-ledger-theme .invoice-amount{color:#d68ca0;font-size:.95rem}
.invoice-ledger-theme .invoice-card-panel{border-color:var(--theme-table-border,rgba(111,16,40,.1));background:rgba(111,16,40,.025);color:var(--text-primary,#24191d)}
.invoice-ledger-theme .invoice-meta-label,.invoice-ledger-theme .barcode-input-hint{color:var(--text-muted,#766b70);font-family:inherit;letter-spacing:0;text-transform:none}
.invoice-ledger-theme .item-pill{border:1px solid rgba(111,16,40,.14);border-radius:2px;background:rgba(111,16,40,.04);color:var(--text-muted,#766b70)}
.invoice-ledger-theme .bulk-check-label,.invoice-ledger-theme #selectedInvoicesCount{color:var(--text-muted,#766b70)!important}

@media(max-width:1050px){.invoice-screen-shell .invoice-workspace{grid-template-columns:1fr}.invoice-screen-shell .invoice-side-column{position:static;padding:20px 0 0;border-left:0;border-top:1px solid var(--theme-table-border,rgba(111,16,40,.12))}}
@media(max-width:767px){.invoice-screen-shell{max-width:100%!important;padding:1rem 12px!important;overflow:hidden}.invoice-screen-shell .inv-card,.invoice-screen-shell .inv-card-body,.invoice-screen-shell .invoice-workspace,.invoice-screen-shell .invoice-main-column,.invoice-screen-shell .section-block,.invoice-screen-shell .row>*{min-width:0;max-width:100%}.invoice-screen-shell .inv-card-header,.invoice-screen-shell .inv-card-body{padding:18px 14px}.invoice-screen-shell label.d-flex>span{min-width:0;overflow-wrap:anywhere}.invoice-screen-shell .add-item-info-row .d-flex{display:grid!important;grid-template-columns:minmax(0,1fr) 36px 36px!important;width:100%;max-width:100%;overflow:hidden}.invoice-screen-shell .add-item-info-row .d-flex .inv-input{min-width:0!important;width:100%!important}.invoice-screen-shell .add-item-info-row .d-flex .icon-btn{width:36px;min-width:36px;padding:0}.invoice-screen-shell .totals-grid>[class*="col-"]{grid-template-columns:1fr;gap:6px}.invoice-screen-shell .inv-table{min-width:0}.invoice-screen-shell #items-table tbody tr{border:1px solid var(--theme-table-border,rgba(111,16,40,.12));border-radius:2px;background:transparent}.invoice-ledger-theme .invoice-card-toggle{align-items:stretch}.invoice-ledger-theme .invoice-card-side{justify-content:space-between}}
@media(max-width:767px){.invoice-screen-shell{width:100%!important;max-width:100%!important;margin:0!important;padding:1rem 12px!important;box-sizing:border-box}.invoice-screen-shell .inv-card{width:100%!important;max-width:100%!important}.invoice-screen-shell .add-item-info-row .d-flex{grid-template-columns:1fr 1fr!important}.invoice-screen-shell #single-item-code{grid-column:1/-1}.invoice-screen-shell .add-item-info-row .d-flex .icon-btn{width:100%;min-width:0}.invoice-screen-shell label.d-flex small{white-space:normal!important;overflow-wrap:anywhere}}
@media(max-width:767px){.invoice-screen-shell .section-block-table .landscape-table-shell{max-height:none}.invoice-screen-shell .section-block-table .inv-table td{height:auto;padding:0}.invoice-screen-shell .section-block-table .item-description-cell{max-width:none;white-space:normal!important;overflow:visible!important;text-overflow:clip!important}.invoice-screen-shell .section-block-table .item-description-cell .item-barcode{display:block}.invoice-screen-shell .section-block-table .row-input,.invoice-screen-shell .section-block-table .item-qty,.invoice-screen-shell .section-block-table input:not([type="hidden"]),.invoice-screen-shell .section-block-table .del-btn{min-height:42px!important;height:42px}.invoice-screen-shell .section-block-table .line-items-quantity-total{position:static}}
@media(max-width:767px){.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table){margin-bottom:18px}.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .section-label{margin-bottom:12px;padding-bottom:8px;font-size:.95rem}.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .row{--bs-gutter-y:.75rem}.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .field-label{margin-bottom:6px;font-size:.74rem}.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .inv-input,.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .inv-select,.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .icon-btn,.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) .add-btn{min-height:43px;height:43px;padding:9px 11px}.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) textarea.inv-input{min-height:58px;height:58px}.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) label.d-flex{align-items:flex-start!important}.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) label.d-flex .form-check-input{margin-top:.25rem!important}.invoice-screen-shell .invoice-main-column>.section-block:not(.section-block-table) label.d-flex small{display:block!important;margin:3px 0 0;font-size:.72rem;line-height:1.45}}
</style>
