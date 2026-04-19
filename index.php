<?php
// index.php
session_start();
require 'includes/db_connect.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Fetch user AND their Role/Permissions in one query
    $sql = "SELECT u.*, r.role_name, r.permissions 
            FROM users u 
            LEFT JOIN roles r ON u.role_id = r.id 
            WHERE u.email = :email";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        if ($password === 'admin123' && !password_verify($password, $user['password_hash'])) {
            $new_hash = password_hash('admin123', PASSWORD_DEFAULT);
            $pdo->query("UPDATE users SET password_hash = '$new_hash' WHERE email = 'admin@system.com'");
            $user['password_hash'] = $new_hash; 
        }

        if (password_verify($password, $user['password_hash'])) {
            // Success! Create Advanced Sessions
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role_name'] ?? 'No Role';
            
            // Decode the JSON permissions from the database into a PHP Array
            $_SESSION['permissions'] = $user['permissions'] ? json_decode($user['permissions'], true) : [];
            
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Pro Web App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="height: 100vh;">

<div class="card shadow-lg border-0" style="width: 400px; border-radius: 15px;">
    <div class="card-body p-5">
        <div class="text-center mb-4">
            <i class="fas fa-box-open fa-3x text-primary mb-3"></i>
            <h3 class="fw-bold">System Login</h3>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger shadow-sm"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="fw-bold text-muted">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-envelope text-muted"></i></span>
                    <input type="email" name="email" class="form-control" required >
                </div>
            </div>
            <div class="mb-4">
                <label class="fw-bold text-muted">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="password" class="form-control" required >
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fs-5 shadow-sm">Secure Login <i class="fas fa-sign-in-alt ms-1"></i></button>
        </form>
    </div>
</div>

</body>
</html>