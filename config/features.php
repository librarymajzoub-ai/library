<?php

return [
    // Additive, read-only catalog. Legacy books/stationeries/collections remain
    // authoritative even when this flag is enabled.
    'unified_product_catalog' => (bool) env('UNIFIED_PRODUCT_CATALOG_ENABLED', false),
];
