<?php

namespace App\Controllers\Cashier;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use App\Models\CashierModel;

class TestAuth extends BaseController
{
    public function testLogin()
    {
        $cashierModel = new CashierModel();
        
        // Test the cashier authentication
        $username = 'cashierpaxs';
        $password = 'password';
        
        $cashier = $cashierModel->findByUsername($username);
        
        if (!$cashier) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cashier not found',
                'debug' => [
                    'username_searched' => $username
                ]
            ]);
        }
        
        $passwordCheck = $cashierModel->verifyPassword($cashier, $password);
        
        return $this->response->setJSON([
            'success' => $passwordCheck,
            'message' => $passwordCheck ? 'Password verified successfully' : 'Password verification failed',
            'debug' => [
                'username' => $cashier['username'],
                'status' => $cashier['status'],
                'full_name' => $cashier['full_name'],
                'password_hash_length' => strlen($cashier['password_hash']),
                'password_hash_starts_with' => substr($cashier['password_hash'], 0, 10),
                'password_verify_result' => password_verify($password, $cashier['password_hash'])
            ]
        ]);
    }
}