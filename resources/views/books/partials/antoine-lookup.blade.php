<div class="antoine-card mt-4" data-lookup-url="{{ route('books.antoine.search') }}">
    <div class="d-flex flex-column flex-lg-row gap-3 align-items-lg-end">
        <div class="flex-grow-1">
            <label for="antoineLookupQuery" class="antoine-label mb-2">Antoine Lookup</label>
            <input
                type="text"
                id="antoineLookupQuery"
                class="antoine-input"
                placeholder="Search Antoine by ISBN, title, or publisher keyword">
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <button type="button" id="antoineSearchBtn" class="antoine-button antoine-button-primary px-4">Search Antoine</button>
            <button type="button" id="antoineSchoolBtn" class="antoine-button antoine-button-secondary px-4">Browse School Shelf</button>
        </div>
    </div>

    <p id="antoineStatus" class="antoine-status mb-0 mt-3">Use Antoine to prefill title and price before saving locally.</p>
</div>

<div id="antoineModal" class="antoine-modal" hidden>
    <div class="antoine-modal-backdrop" data-antoine-close></div>
    <div class="antoine-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="antoineModalTitle">
        <div class="antoine-modal-header">
            <div>
                <div class="antoine-modal-kicker">Antoine Search</div>
                <h2 id="antoineModalTitle" class="antoine-modal-title">Search Results</h2>
            </div>
            <button type="button" class="antoine-modal-close" data-antoine-close aria-label="Close Antoine results">&times;</button>
        </div>

        <div id="antoineSuggestions" class="antoine-chip-list mt-3" hidden></div>
        <div id="antoineResults" class="antoine-results mt-3" hidden></div>
    </div>
</div>

<style>
.antoine-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 20px;
}

.antoine-label {
    display: inline-block;
    font-size: 0.7rem;
    color: #94a3b8;
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 0.08em;
}

.antoine-input {
    width: 100%;
    background: rgba(2, 6, 23, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 14px;
    color: #f8fafc;
    padding: 12px 16px;
    font-size: 0.95rem;
}

.antoine-input:focus {
    outline: none;
    border-color: rgba(56, 189, 248, 0.8);
    box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.12);
}

.antoine-button {
    border: none;
    border-radius: 14px;
    min-height: 48px;
    color: #f8fafc;
    font-weight: 700;
}

.antoine-button-primary {
    background: #0ea5e9;
    color: #082f49;
}

.antoine-button-secondary {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.antoine-status {
    color: #94a3b8;
    font-size: 0.85rem;
}

.antoine-chip-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.antoine-chip {
    border: 1px solid rgba(56, 189, 248, 0.2);
    background: rgba(14, 165, 233, 0.08);
    color: #e0f2fe;
    border-radius: 999px;
    padding: 6px 12px;
    font-size: 0.8rem;
    cursor: pointer;
}

.antoine-results {
    overflow-x: auto;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    background: rgba(2, 6, 23, 0.35);
}

.antoine-table {
    width: 100%;
    min-width: 860px;
    border-collapse: collapse;
}

.antoine-table th,
.antoine-table td {
    padding: 14px 16px;
    vertical-align: middle;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.antoine-table th {
    background: rgba(15, 23, 42, 0.92);
    color: #cbd5e1;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    white-space: nowrap;
}

.antoine-table tbody tr:nth-child(even) {
    background: rgba(255, 255, 255, 0.02);
}

.antoine-table tbody tr:hover {
    background: rgba(14, 165, 233, 0.08);
}

.antoine-result-cover {
    width: 88px;
    height: 118px;
    border-radius: 12px;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    justify-content: center;
}

.antoine-result-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.antoine-result-cover-placeholder {
    color: #94a3b8;
    font-size: 0.7rem;
    text-align: center;
    line-height: 1.4;
    padding: 8px;
}

.antoine-result-title {
    color: #f8fafc;
    font-weight: 700;
    line-height: 1.4;
}

.antoine-result-meta {
    color: #94a3b8;
    font-size: 0.82rem;
}

.antoine-result-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.antoine-empty {
    padding: 18px;
    color: #cbd5e1;
}

.antoine-empty-title {
    color: #f8fafc;
    font-weight: 700;
    margin-bottom: 6px;
}

.antoine-link {
    color: #7dd3fc;
    text-decoration: none;
}

.antoine-link:hover {
    color: #bae6fd;
}

.antoine-modal {
    position: fixed;
    inset: 0;
    z-index: 2000;
}

.antoine-modal-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(2, 6, 23, 0.72);
    backdrop-filter: blur(6px);
}

.antoine-modal-dialog {
    position: relative;
    width: min(1100px, calc(100vw - 32px));
    max-height: calc(100vh - 32px);
    margin: 16px auto;
    background: linear-gradient(180deg, rgba(15, 23, 42, 0.98), rgba(2, 6, 23, 0.98));
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 24px;
    padding: 20px;
    overflow: auto;
    box-shadow: 0 24px 80px rgba(0, 0, 0, 0.45);
}

.antoine-modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
}

.antoine-modal-kicker {
    color: #7dd3fc;
    font-size: 0.72rem;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    font-weight: 700;
}

.antoine-modal-title {
    color: #f8fafc;
    font-size: 1.45rem;
    margin: 4px 0 0;
}

.antoine-modal-close {
    border: none;
    background: rgba(255, 255, 255, 0.08);
    color: #f8fafc;
    width: 42px;
    height: 42px;
    border-radius: 999px;
    font-size: 1.6rem;
    line-height: 1;
}

@media (max-width: 640px) {
    .antoine-result-cover {
        width: 72px;
        height: 96px;
    }
}
</style>
