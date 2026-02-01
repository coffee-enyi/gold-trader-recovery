<?php



// Wallet Top-up with Webhook Verification
// When to use: Any case where you need reliability even if user closes the app.

// Flutter → Backend

// User requests top-up. Backend creates a pending wallet transaction (status = pending).

// Backend → Gateway

// Backend generates a reference and payment request.

// Flutter → Gateway

// App handles payment (WebView, SDK, or external browser).

// Gateway → Backend (Webhook)

// On completion, gateway calls backend webhook. Backend verifies.

// Backend → Wallet

// Backend marks transaction as success and credits wallet.

// Backend → Flutter (Polling / Push)

// Flutter fetches wallet balance or receives push notification.