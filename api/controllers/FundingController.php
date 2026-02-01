<?php

namespace Controllers;

use Models\Traxns;
use Models\DBMoneyFormat;
use Services\FundingService;
use Services\WalletService;

class FundingController extends AaController
{
    /**
     * GET /funding/bank-accounts
     * Get all linked bank accounts with security status
     */
    public function getBankAccountsAction()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error($auth['message'], $auth['code']);
        }

        try {
            $userid = $auth['user']->intid;
            $currency = $this->request->getQuery('currency', 'string', 'NGN');

            $accounts = $this->fundingService->getBankAccounts($userid, $currency);

            return $this->responseService->success([
                'accounts' => $accounts,
                'total' => count($accounts)
            ], 'Bank accounts retrieved');
        } catch (\Exception $e) {
            error_log("getBankAccounts failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve bank accounts', 500);
        }
    }

    /**
     * POST /funding/bank-account
     * Link new bank account (triggers 24h security window)
     */
    public function addBankAccountAction()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error($auth['message'], $auth['code']);
        }

        $userid = $auth['user']->intid;
        $data = $this->request->getJsonRawBody(true);

        // Validate input
        $accountNumber = $data['accountNumber'] ?? null;
        $accountName = $data['accountName'] ?? null;
        $bankCode = $data['bankCode'] ?? null;
        $bankName = $data['bankName'] ?? null;
        $countryCode = $data['countryCode'] ?? 'NG';
        $primaryCurrency = $data['primaryCurrency'] ?? 'NGN';
        $transferDetails = $data['transferDetails'] ?? [];

        if (!$accountNumber || !$accountName || !$bankCode || !$bankName) {
            return $this->responseService->error('Missing required fields', 400);
        }

        if (!preg_match('/^\d{10,12}$/', $accountNumber)) {
            return $this->responseService->error('Invalid account number', 400);
        }

        if ($countryCode === 'NG') {
            $bvn = $transferDetails['bvn'] ?? null;
            if (!$bvn || !preg_match('/^\d{11}$/', $bvn)) {
                return $this->responseService->error('BVN must be 11 digits', 400);
            }
        }

        try {
            $result = $this->fundingService->addBankAccount(
                $userid,
                $accountNumber,
                $accountName,
                $bankCode,
                $bankName,
                $countryCode,
                $primaryCurrency,
                $transferDetails
            );

            return $this->responseService->success([
                'bankAccountId' => $result['bankAccountId'],
                'message' => 'A 24-hour security window has started.'
            ], 'Account added');
        } catch (\Exception $e) {
            error_log("addBankAccount failed: " . $e->getMessage());
            return $this->responseService->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /funding/withdraw
     * Withdraw to existing or new bank account
     */
    public function withdrawAction()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error($auth['message'], $auth['code']);
        }

        $userid = $auth['user']->intid;
        $data = $this->request->getJsonRawBody(true);

        $amount = $data['amount'] ?? null;
        $currency = $data['currency'] ?? 'NGN';
        $newAccount = (bool)($data['newAccount'] ?? false);
        $bankAccountId = $data['bankAccountId'] ?? null;
        $accountDetails = $data['accountDetails'] ?? null;

        if (!$amount || !is_numeric($amount) || $amount <= 0) {
            return $this->responseService->error('Valid amount is required', 400);
        }

        if (!$newAccount && !$bankAccountId) {
            return $this->responseService->error('Either bankAccountId or newAccount must be provided', 400);
        }

        if ($newAccount && !$accountDetails) {
            return $this->responseService->error('accountDetails required when adding new account', 400);
        }

        try {
            $result = $this->fundingService->initiateWithdrawal(
                $userid,
                $amount,
                $currency,
                $newAccount,
                $bankAccountId,
                $accountDetails
            );

            return $this->responseService->success($result['data'], $result['message']);
        } catch (\Exception $e) {
            error_log("withdraw failed: " . $e->getMessage());
            return $this->responseService->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /funding/withdraw/{id}
     * Get withdrawal status by transaction ID
     */
    public function getWithdrawalStatusAction($trxnId)
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error($auth['message'], $auth['code']);
        }

        $userid = $auth['user']->intid;

        // Parse TRX-2509-8882 → 25098882
        $numericId = Traxns::parseFromDisplay($trxnId);
        if (!$numericId) {
            return $this->responseService->error('Invalid transaction ID format', 400);
        }

        try {
            $trxn = Traxns::findFirst([
                'conditions' => 'trxnid = ?0 AND userid = ?1',
                'bind' => [$numericId, $userid]
            ]);

            if (!$trxn) {
                return $this->responseService->error('Transaction not found', 404);
            }

            $bankAccount = null;
            if ($trxn->desttype == Traxns::TYPE_BANK && $trxn->destid > 0) {
                $bankAccount = $this->fundingService->getBankAccountById($trxn->destid);
            }

            $toInfo = [
                'bankName' => $bankAccount?->bankname ?? 'Unknown Bank',
                'accountName' => $bankAccount?->accountname ?? '',
                'last4' => substr($bankAccount?->accountnumber ?? '', -4) ?: ''
            ];

            return $this->responseService->success([
                'id' => Traxns::formatForDisplay($trxn->trxnid),
                'amount' => DBMoneyFormat::fromDBasNumeric($trxn->amount, $trxn->currency),
                'formattedAmount' => DBMoneyFormat::fromDB($trxn->amount, $trxn->currency, true),
                'currency' => $trxn->currency,
                'status' => $trxn->getStatusText(),
                'to' => $toInfo,
                'reference' => $trxn->reference,
                'notes' => $trxn->notes,
                'createdat' => $trxn->createdat,
                'updatedat' => $trxn->updatedat
            ], 'Withdrawal details retrieved');
        } catch (\Exception $e) {
            error_log("getWithdrawalStatus failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve withdrawal status', 500);
        }
    }

    /**
     * GET /funding/history
     * Unified transaction history: money + gold
     */
    public function getHistoryAction()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error($auth['message'], $auth['code']);
        }

        $userid = $auth['user']->intid;
        $limit = min((int)$this->request->getQuery('limit', 'int', 10), 50);
        $offset = (int)$this->request->getQuery('offset', 'int', 0);

        try {
            $history = $this->fundingService->getUnifiedHistory($userid, $limit, $offset);

            return $this->responseService->success($history, 'Transaction history retrieved');
        } catch (\Exception $e) {
            error_log("getHistory failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve transaction history', 500);
        }
    }
}