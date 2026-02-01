<?php

namespace Controllers;

class WalletController extends AaController
{
    
    /**
     * GET /wallet
     * Unified: balance + recent transactions
     */
    public function indexAction()
    {
        $auth = $this->jwtService->bouncer();
        if (!$auth['success']) {
            return $this->responseService->error('Auth required', 401);
        }

        $result = $this->walletService->getWalletSummary($auth['payload']->uid);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 500);
        }

        return $this->responseService->success($result['data'], $result['message']);
    }

    /**
     * GET /wallet/transactions
     */
    public function transactionsAction()
    {
        $auth = $this->jwtService->bouncer();
        if (!$auth['success']) {
            return $this->responseService->error('Auth required', 401);
        }

        $limit = (int)($this->request->get('limit') ?? 10);
        $offset = (int)($this->request->get('offset') ?? 0);

        $result = $this->walletService->getTransactions($auth['payload']->uid, $limit, $offset);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 500);
        }

        return $this->responseService->success($result['data'], $result['message']);
    }

    /**
     * GET /wallet/balance
     */
    public function balanceAction()
    {
        $auth = $this->jwtService->bouncer();
        if (!$auth['success']) {
            return $this->responseService->error('Auth required', 401);
        }

        $result = $this->walletService->getBalances($auth['payload']->uid);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 500);
        }

        return $this->responseService->success(['balances' => $result['data']], 'Balances retrieved');
    }
}