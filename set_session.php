<?php
require_once 'config.php';

// This file is called by Firebase JS after a successful login.
// It sets the PHP session variables so the rest of the site knows the user is logged in.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (isset($data['uid'])) {
        $_SESSION['user_id'] = $data['uid'];
        $_SESSION['email'] = $data['email'] ?? '';
        $_SESSION['first_name'] = $data['firstName'] ?? '';
        $_SESSION['last_name'] = $data['lastName'] ?? '';
        
        $role = $data['role'] ?? 'Member';
        
        if ($role === 'Member') {
            $_SESSION['user_type'] = 'Member';
            $_SESSION['mem_type'] = $data['memType'] ?? 'Premium';
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            echo json_encode(['success' => true, 'redirect' => '/landers2/member/dashboard.php']);
        } else {
            // Employee roles (Head_Admin, Branch_Admin, Admin, Staff, Delivery)
            $_SESSION['user_type'] = 'Employee';
            $_SESSION['role'] = $role;
            $_SESSION['branch_id'] = $data['branchId'] ?? 1;
            $_SESSION['branch_name'] = $data['branchName'] ?? 'Main Branch';
            
            if ($role === 'Delivery') {
                echo json_encode(['success' => true, 'redirect' => '/landers2/delivery/dashboard.php']);
            } else {
                echo json_encode(['success' => true, 'redirect' => '/landers2/admin/dashboard.php']);
            }
        }
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'Invalid Request']);
