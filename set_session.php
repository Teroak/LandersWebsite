<?php
require_once 'config.php';

// This file is called by Firebase JS after a successful login.
// It sets the PHP session variables so the rest of the site knows the user is logged in.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (isset($data['uid'])) {
        $_SESSION['user_id'] = $data['uid'];
        $_SESSION['email'] = $data['email'] ?? $data['Mem_Email'] ?? '';
        $_SESSION['first_name'] = $data['firstName'] ?? $data['first_name'] ?? $data['Mem_FirstName'] ?? '';
        $_SESSION['last_name'] = $data['lastName'] ?? $data['last_name'] ?? $data['Mem_LastName'] ?? '';
        $_SESSION['phone'] = $data['phone'] ?? $data['phoneNumber'] ?? $data['phone_number'] ?? $data['Mem_PhoneNumber'] ?? '';
        $_SESSION['address'] = $data['address'] ?? $data['Mem_Address'] ?? '';
        
        $role = $data['role'] ?? 'Member';
        
        if ($role === 'Member') {
            $_SESSION['user_type'] = 'Member';
            $_SESSION['mem_type'] = $data['memType'] ?? $data['Mem_Type'] ?? 'Premium';
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            echo json_encode(['success' => true, 'redirect' => '/landers2/member/dashboard.php']);
        } else {
            // Employee roles (Head_Admin, Branch_Admin, Admin, Staff, Delivery)
            $_SESSION['user_type'] = 'Employee';
            $_SESSION['role'] = $role;
            
            $rawBranchId = $data['legacyBranchId'] ?? $data['branchId'] ?? 1;
            $branchId = 1; // Default
            
            if (is_numeric($rawBranchId)) {
                 $branchId = (int)$rawBranchId;
             } else {
                 // It's a Firebase key (e.g., -OtOc...), look up the legacy ID
                 $branch = $firebase->getValue('branches/' . $rawBranchId);
                 if (is_array($branch)) {
                     $branchId = (int)($branch['legacyBranchId'] ?? $branch['Branch_ID'] ?? 0);
                     
                     // AUTO-RESCUE: If legacy ID is missing, infer it from the branch name
                     if ($branchId === 0) {
                         $name = strtolower($branch['name'] ?? $branch['Branch_Name'] ?? '');
                         if (strpos($name, 'cebu') !== false) {
                             $branchId = 2;
                         } elseif (strpos($name, 'davao') !== false) {
                             $branchId = 3;
                         } elseif (strpos($name, 'alabang') !== false) {
                             $branchId = 1;
                         } else {
                             $branchId = 1; // Default to Alabang
                         }
                     }
                 }
             }
            
            $_SESSION['branch_id'] = $branchId;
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
