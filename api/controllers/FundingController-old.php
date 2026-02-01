<?php

namespace Controllers;

use Models\UserBankAccount;
use Services\WalletService;

class FundingController extends AaController
{
    /**
     * GET /funding/bank-accounts
     * List all accounts with transfer eligibility
     */
    public function getBankAccountsAction(): \Phalcon\Http\Response
    {
        $auth = $this->jwtService->bouncer();
        if (!$auth['success']) {
            return $this->responseService->error('Auth required', 401);
        }

        $currency = $this->request->get('currency', 'string', 'NGN');
        $accounts = $this->bankAccountService->getUserAccountsByCurrency($auth['payload']->uid, $currency);

        $data = array_map(function($acc) {
            $check = $this->bankAccountService->canTransferToBankAccount($acc->userid, $acc->ai);
            $details = $acc->getDetailsJson();

            return [
                'id' => $acc->bankaccountid,
                'bankName' => $acc->bankname,
                'bankCode' => $acc->bankcode,
                'countryCode' => $acc->countrycode,
                'primaryCurrency' => $acc->primarycurrency,
                'accountName' => $this->decryptAccountName($acc),
                'accountNumber' => $this->decryptAccountNumber($acc),
                'last4' => $acc->accountnumberlast4,
                'isMultiCurrency' => (bool)($acc->ismulticurrency == '1'),
                'status' => $acc->isactive == '1' ? 'active' : 'inactive',
                'isNewAccount' => $acc->isNewAccount(),
                'daysOld' => floor((time() - strtotime($acc->createdat)) / 86400),
                'canTransfer' => $check['can_transfer'],
                'transferReason' => $check['reason'] ?? null,
                'windowExpiresAt' => $check['expires_at'] ?? null,
                'hoursRemainingInWindow' => $check['hours_remaining'] ?? null,
                'transferDetails' => $details['metadata']['transferDetails'] ?? []
            ];
        }, $accounts);

        return $this->responseService->success([
            'accounts' => $data,
            'total' => count($data)
        ], 'Bank accounts retrieved');
    }

    /**
     * GET /funding/bank-account/{id}
     * Get single account detail
     */
    public function getBankAccountAction(string $id): \Phalcon\Http\Response
    {
        $auth = $this->jwtService->bouncer();
        if (!$auth['success']) {
            return $this->responseService->error('Auth required', 401);
        }

        $bankAccount = $this->resolveBankAccount($id);
        if (!$bankAccount || $bankAccount->userid != $auth['payload']->uid) {
            return $this->responseService->error('Account not found', 404);
        }

        $check = $this->bankAccountService->canTransferToBankAccount($bankAccount->userid, $bankAccount->ai);
        $details = $bankAccount->getDetailsJson();

        return $this->responseService->success([
            'id' => $bankAccount->bankaccountid,
            'bankName' => $bankAccount->bankname,
            'bankCode' => $bankAccount->bankcode,
            'countryCode' => $bankAccount->countrycode,
            'primaryCurrency' => $bankAccount->primarycurrency,
            'accountName' => $this->decryptAccountName($bankAccount),
            'accountNumber' => $this->decryptAccountNumber($bankAccount),
            'last4' => $bankAccount->accountnumberlast4,
            'isMultiCurrency' => (bool)($bankAccount->ismulticurrency == '1'),
            'status' => $bankAccount->isactive == '1' ? 'active' : 'inactive',
            'isNewAccount' => $bankAccount->isNewAccount(),
            'daysOld' => floor((time() - strtotime($bankAccount->createdat)) / 86400),
            'addedAt' => date('c', strtotime($bankAccount->createdat)),
            'canTransfer' => $check['can_transfer'],
            'transferReason' => $check['reason'] ?? null,
            'windowExpiresAt' => $check['expires_at'] ?? null,
            'hoursRemainingInWindow' => $check['hours_remaining'] ?? null,
            'transferDetails' => $details['metadata']['transferDetails'] ?? [],
            'usage' => [
                'lastUsed' => $details['last_used'] ?? null,
                'count' => $details['usage_count'] ?? 0
            ]
        ], 'Account details retrieved');
    }

    /**
     * POST /funding/bank-account
     * Add new bank account
     */
    public function addBankAccountAction(): \Phalcon\Http\Response
    {
        $auth = $this->jwtService->bouncer();
        if (!$auth['success']) {
            return $this->responseService->error('Auth required', 401);
        }

        $input = $this->request->getJsonRawBody(true);
        $required = ['accountNumber', 'accountName', 'bankCode', 'bankName', 'countryCode', 'primaryCurrency'];
        
        foreach ($required as $field) {
            if (empty($input[$field])) {
                return $this->responseService->error("{$field} is required", 400);
            }
        }

        $result = $this->bankAccountService->addBankAccount($auth['payload']->uid, [
            'account_number' => preg_replace('/\D/', '', $input['accountNumber']),
            'account_name' => $input['accountName'],
            'bank_code' => $input['bankCode'],
            'bank_name' => $input['bankName'],
            'country_code' => strtoupper($input['countryCode']),
            'primary_currency' => strtoupper($input['primaryCurrency']),
            'transfer_details' => $input['transferDetails'] ?? []
        ]);

        if (!$result) {
            return $this->responseService->error('Failed to add bank account', 500);
        }

        return $this->responseService->success([
            'bankAccountId' => $result->bankaccountid,
            'message' => $result->isNewAccount() 
                ? 'A 24-hour security window has started.' 
                : 'Account added.'
        ], 'Account added');
    }

    /**
     * POST /funding/withdraw
     * Withdraw to existing or new account
     */
    public function withdrawAction(): \Phalcon\Http\Response
    {
        $auth = $this->jwtService->bouncer();
        if (!$auth['success']) {
            return $this->responseService->error('Auth required', 401);
        }

        $input = $this->request->getJsonRawBody(true);
        $amount = (float)($input['amount'] ?? 0);
        $currency = $input['currency'] ?? 'NGN';
        $newAccount = !empty($input['newAccount']);

        if ($amount <= 0) {
            return $this->responseService->error('Valid amount required', 400);
        }

        if ($newAccount) {
            $accountData = $input['accountDetails'] ?? [];
            $result = $this->handleNewAccountWithdrawal($auth['payload']->uid, $accountData, $amount, $currency);
        } else {
            $bankAccountIdPublic = $input['bankAccountId'] ?? '';
            $result = $this->handleExistingAccountWithdrawal($auth['payload']->uid, $bankAccountIdPublic, $amount, $currency);
        }

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 400, $result['data'] ?? null);
        }

        return $this->responseService->success($result['data'], $result['message']);
    }

    // ─────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────

    private function resolveBankAccount(string $publicId): ?UserBankAccount
    {
        if (strpos($publicId, 'BKA-') !== 0) return null;
        return UserBankAccount::findFirst(['bankaccountid = ?0', 'bind' => [$publicId]]);
    }

    private function decryptAccountName(UserBankAccount $acc): string
    {
        try {
            $raw = $this->encryptionService->decryptAccountToken($acc->accounttoken);
            return $raw['account_name'] ?? 'Unknown';
        } catch (\Exception $e) {
            return 'Decryption failed';
        }
    }

    private function decryptAccountNumber(UserBankAccount $acc): string
    {
        try {
            $raw = $this->encryptionService->decryptAccountToken($acc->accounttoken);
            return $raw['account_number'] ?? 'Error';
        } catch (\Exception $e) {
            return 'Error';
        }
    }

    private function handleNewAccountWithdrawal(int $userid, array $accountData, float $amount, string $currency): array
    {
        // Validate required fields
        $required = ['accountNumber', 'accountName', 'bankCode', 'bankName', 'countryCode', 'primaryCurrency'];
        foreach ($required as $field) {
            if (empty($accountData[$field])) {
                return ['success' => false, 'message' => "{$field} is required"];
            }
        }

        // Nigeria-specific validation
        $transferDetails = $accountData['transferDetails'] ?? [];
        if (!preg_match('/^\d{11}$/', $transferDetails['bvn'] ?? '')) {
            return ['success' => false, 'message' => '11-digit BVN required'];
        }
        if (!preg_match('/^\+234\d{10}$/', $transferDetails['mobileNumber'] ?? '')) {
            return ['success' => false, 'message' => 'Valid +234 mobile number required'];
        }

        // Add account
        $result = $this->bankAccountService->addBankAccount($userid, [
            'account_number' => preg_replace('/\D/', '', $accountData['accountNumber']),
            'account_name' => $accountData['accountName'],
            'bank_code' => $accountData['bankCode'],
            'bank_name' => $accountData['bankName'],
            'country_code' => strtoupper($accountData['countryCode']),
            'primary_currency' => strtoupper($accountData['primaryCurrency']),
            'transfer_details' => $transferDetails
        ]);

        if (!$result) {
            return ['success' => false, 'message' => 'Failed to add bank account'];
        }

        // Start 24h window
        $this->bankAccountService->sendNewAccountNotification($userid, $result->ai);

        return [
            'success' => true,
            'message' => 'A 24-hour security window has started. No transfer will be processed until it expires or is blocked.',
            'data' => [
                'status' => 'security_window_started',
                'bankAccountId' => $result->bankaccountid
            ]
        ];
    }

    private function handleExistingAccountWithdrawal(int $userid, string $bankAccountIdPublic, float $amount, string $currency): array
    {
        $bankAccount = $this->resolveBankAccount($bankAccountIdPublic);
        if (!$bankAccount || $bankAccount->userid != $userid) {
            return ['success' => false, 'message' => 'Invalid bank account'];
        }

        $walletBalance = $this->getWalletBalance($userid, $currency);
        if ($walletBalance < $amount) {
            return ['success' => false, 'message' => 'Insufficient balance'];
        }

        $policy = $this->bankAccountService->canTransferToBankAccount($userid, $bankAccount->ai);
        if (!$policy['can_transfer']) {
            return ['success' => false, 'message' => $this->getPolicyMessage($policy)];
        }

        $result = $this->bankAccountService->initiateTransfer($userid, $bankAccount->ai, $amount, $currency);
        return $result;
    }

    private function getWalletBalance(int $userid, string $currency): float
    {
        $wallet = Wallets::findFirst([
            'conditions' => 'userid = ?0 AND currency = ?1 AND status = ?2',
            'bind' => [$userid, $currency, Wallets::STATUS_ACTIVE]
        ]);
        return $wallet ? DBMoneyFormat::fromDB($wallet->balance, $currency) : 0.0;
    }

    private function getPolicyMessage(array $policy): string
    {
        switch ($policy['reason']) {
            case 'notification_required':
                return 'A 24-hour security window has started.';
            case 'notification_window_active':
                return "This account is under review. Window expires in {$policy['hours_remaining']} hours.";
            case 'account_blocked':
                return "This account has been blocked by {$policy['blocked_by']}.";
            default:
                return 'Transfer not allowed.';
        }
    }
}