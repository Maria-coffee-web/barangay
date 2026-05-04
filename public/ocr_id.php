<?php
// This file is no longer used.
// OCR is now handled client-side via Tesseract.js in register.php
http_response_code(404);
echo json_encode(['error' => 'Not used']);
