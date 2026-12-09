<?php

return [
    'enabled' => env('PRIVATE_OFFICE_CONTRACTS_ENABLED', false),
    'max_months' => 60,
    'template_version' => 'po-2026-10-v1',
    'disk' => 'local',
    'directory' => 'private-office',
    'notifications_enabled' => env('PRIVATE_OFFICE_NOTIFICATIONS_ENABLED', false),
    'verification_token_days' => (int) env('PRIVATE_OFFICE_VERIFICATION_TOKEN_DAYS', 3650),
    'max_final_pdf_kb' => (int) env('PRIVATE_OFFICE_MAX_FINAL_PDF_KB', 8192),
    'max_final_pdf_pages' => (int) env('PRIVATE_OFFICE_MAX_FINAL_PDF_PAGES', 40),
    'minimum_pdf_text_similarity' => (float) env('PRIVATE_OFFICE_MIN_PDF_TEXT_SIMILARITY', 0.92),
];
