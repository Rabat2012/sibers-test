<?php
session_start();
require_once 'db.php';

// Security check: Only logged-in users can see this page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Get action and user ID from the URL string
$action = $_GET['action'] ?? 'view';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';

// Role check: Only admin can create, edit, or delete data
if (($action === 'create' || $action === 'edit' || $action === 'delete') && $_SESSION['user_role'] !== 'admin') {
    die("Access Denied: Only administrators can perform this action.");
}

// Prepare empty structure for a user
$user_data = [
    'login' => '',
    'first_name' => '',
    'last_name' => '',
    'gender' => 'male',
    'birth_date' => ''
];


// DELETE USER
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        header('Location: index.php');
        exit;
    } catch (\PDOException $e) {
        die("Error deleting user: " . $e->getMessage());
    }
}

// FETCH DATA FOR VIEW OR EDIT
if (($action === 'view' || $action === 'edit') && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $fetched_user = $stmt->fetch();
    
    if (!$fetched_user) {
        die("User not found.");
    }
    $user_data = $fetched_user;
}

// HANDLE FORM SUBMISSION (CREATE / UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $gender = $_POST['gender'] ?? 'male';
    $birth_date = $_POST['birth_date'] ?? '';
    $password = $_POST['password'] ?? '';

    // Check if required fields are empty
    if (empty($login) || empty($first_name) || empty($last_name) || empty($birth_date)) {
        $error = 'All fields except password (for editing) are required.';
    } else {
        if ($action === 'create') {
            // Check password for a new user
            if (empty($password)) {
                $error = 'Password is required for new users.';
            } else {
                try {
                    // Check if username is already busy
                    $check = $pdo->prepare("SELECT id FROM users WHERE login = :login");
                    $check->execute(['login' => $login]);
                    if ($check->fetch()) {
                        $error = 'This login is already taken.';
                    } else {
                        // Insert new user with hashed password
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $sql = "INSERT INTO users (login, password, first_name, last_name, gender, birth_date) 
                                VALUES (:login, :password, :first_name, :last_name, :gender, :birth_date)";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            'login' => $login,
                            'password' => $hashed_password,
                            'first_name' => $first_name,
                            'last_name' => $last_name,
                            'gender' => $gender,
                            'birth_date' => $birth_date
                        ]);
                        header('Location: index.php');
                        exit;
                    }
                } catch (\PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'edit' && $id > 0) {
            try {
                // Check if username is busy by another person
                $check = $pdo->prepare("SELECT id FROM users WHERE login = :login AND id != :id");
                $check->execute(['login' => $login, 'id' => $id]);
                if ($check->fetch()) {
                    $error = 'This login is already taken by another user.';
                } else {
                    // Update user info (with or without changingpassword)
                    if (!empty($password)) {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $sql = "UPDATE users SET login = :login, password = :password, first_name = :first_name, 
                                last_name = :last_name, gender = :gender, birth_date = :birth_date WHERE id = :id";
                        $params = [
                            'login' => $login,
                            'password' => $hashed_password,
                            'first_name' => $first_name,
                            'last_name' => $last_name,
                            'gender' => $gender,
                            'birth_date' => $birth_date,
                            'id' => $id
                        ];
                    } else {
                        $sql = "UPDATE users SET login = :login, first_name = :first_name, 
                                last_name = :last_name, gender = :gender, birth_date = :birth_date WHERE id = :id";
                        $params = [
                            'login' => $login,
                            'first_name' => $first_name,
                            'last_name' => $last_name,
                            'gender' => $gender,
                            'birth_date' => $birth_date,
                            'id' => $id
                        ];
                    }
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    header('Location: index.php');
                    exit;
                }
            } catch (\PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
    
    // Keep user text inside fields if an error happens
    $user_data = [
        'login' => $login,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'gender' => $gender,
        'birth_date' => $birth_date
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= ucfirst($action) ?> User - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand h1" href="index.php">Sibers Admin Panel</a>
        <a href="index.php" class="btn btn-sm btn-outline-light">Back to List</a>
    </div>
</nav>

<div class="container" style="max-width: 600px;">
    <div class="card p-4 shadow-sm">
        <h2 class="mb-4 text-center"><?= ucfirst($action) ?> User</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($action === 'view'): ?>
            <table class="table table-bordered">
                <tr><th>Username / Login</th><td><?= htmlspecialchars($user_data['login']) ?></td></tr>
                <tr><th>First Name</th><td><?= htmlspecialchars($user_data['first_name']) ?></td></tr>
                <tr><th>Last Name</th><td><?= htmlspecialchars($user_data['last_name']) ?></td></tr>
                <tr><th>Gender</th><td><?= htmlspecialchars(ucfirst($user_data['gender'])) ?></td></tr>
                <tr><th>Birth Date</th><td><?= htmlspecialchars($user_data['birth_date']) ?></td></tr>
            </table>
            <div class="d-flex justify-content-between mt-3">
                <a href="index.php" class="btn btn-secondary">Back</a>
                <a href="user.php?action=edit&id=<?= $user_data['id'] ?>" class="btn btn-warning">Edit User</a>
            </div>

        <?php else: ?>
            <form action="user.php?action=<?= $action ?><?= $id > 0 ? '&id='.$id : '' ?>" method="POST">
                <div class="mb-3">
                    <label class="form-label">Username (Login)</label>
                    <input type="text" name="login" class="form-control" value="<?= htmlspecialchars($user_data['login']) ?>" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" <?= $action === 'create' ? 'required' : '' ?> placeholder="<?= $action === 'edit' ? 'Leave blank to keep current password' : '' ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">First Name</label>
                    <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($user_data['first_name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Last Name</label>
                    <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($user_data['last_name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-select">
                        <option value="male" <?= $user_data['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= $user_data['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Birth Date</label>
                    <input type="date" name="birth_date" class="form-control" value="<?= htmlspecialchars($user_data['birth_date']) ?>" required>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-success"><?= $action === 'create' ? 'Create User' : 'Save Changes' ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>