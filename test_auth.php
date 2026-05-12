<?php
// Simple Integration Test for Unified Login
require_once 'conn.php';

function testLogin($username, $password, $expectedRole, $expectedLocation, $expectedSource = 'users') {
    global $conn;
    echo "Testing login for $username (Expected Source: $expectedSource)... ";

    $login_success = false;
    $user_data = null;
    $login_source = '';

    // 1. Check users table
    $sql = "SELECT id, name, username, email, password, role FROM users WHERE username = ? OR email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $username, $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($user && password_verify($password, $user['password'])) {
        $login_success = true;
        $user_data = $user;
        $login_source = 'users';
    }

    // 2. Check company_admins table
    if (!$login_success) {
        $sql = "SELECT id, name, email, password, company_id FROM company_admins WHERE email = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $company_admin = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($company_admin && password_verify($password, $company_admin['password'])) {
            $login_success = true;
            $user_data = $company_admin;
            $user_data['role'] = 'company';
            $login_source = 'company_admins';
        }
    }

    if (!$login_success) {
        echo "FAILED: Login failed (User not found or wrong password).\n";
        return;
    }

    if ($user_data['role'] === $expectedRole && $login_source === $expectedSource) {
        $location = '';
        switch ($user_data['role']) {
            case 'admin': $location = 'admin/dashboard.php'; break;
            case 'company': $location = 'company/dashboard.php'; break;
            case 'driver': $location = 'driver.php'; break;
            default: $location = 'index.php';
        }

        if ($location === $expectedLocation) {
            echo "PASSED\n";
        } else {
            echo "FAILED (Expected Redirect: $expectedLocation, Got: $location)\n";
        }
    } else {
        echo "FAILED (Expected Role: $expectedRole, Got: {$user_data['role']} | Expected Source: $expectedSource, Got: $login_source)\n";
    }
}

echo "--- Unified Login Integration Tests (Dual Table) ---\n";

// Test Admin Login (from users)
testLogin('admin', 'admin123', 'admin', 'admin/dashboard.php', 'users');

// Test Company Login (from company_admins)
testLogin('shoman@gmail.com', '10101010', 'company', 'company/dashboard.php', 'company_admins');
testLogin('aldomiaty@gmail.com', '10101010', 'company', 'company/dashboard.php', 'company_admins');

// Test Driver Login (from users)
testLogin('yasser11', '12345678', 'driver', 'driver.php', 'users');

// Test Invalid User
echo "Testing invalid user... ";
$res = $conn->query("SELECT * FROM users WHERE username = 'nonexistent'");
if ($res->num_rows == 0) {
    echo "PASSED (User not found as expected)\n";
} else {
    echo "FAILED (User found but shouldn't be)\n";
}

// Test Wrong Password
echo "Testing wrong password for admin... ";
$res = $conn->query("SELECT password FROM users WHERE username = 'admin'");
$user = $res->fetch_assoc();
if (!password_verify('wrongpass', $user['password'])) {
    echo "PASSED (Password verification failed as expected)\n";
} else {
    echo "FAILED (Password verification succeeded but shouldn't be)\n";
}

$conn->close();
?>
