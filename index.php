<?php
session_start();
require_once 'db.php';

// Protection: If the admin is not logged in, redirect to the login page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Pagination Configuration
$limit = 5; // Number of users per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Sorting Configuration
$allowed_sort_fields = ['login', 'first_name', 'last_name', 'birth_date'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $allowed_sort_fields) ? $_GET['sort'] : 'login';

$allowed_order = ['ASC', 'DESC'];
$order = isset($_GET['order']) && in_array(strtoupper($_GET['order']), $allowed_order) ? strtoupper($_GET['order']) : 'ASC';

// Change sorting direction for the next click (toggle between ASC and DESC)
$next_order = ($order === 'ASC') ? 'DESC' : 'ASC';

// Get Total Number of Users (Required for pagination calculation)
$total_stmt = $pdo->query("SELECT COUNT(*) FROM users");
$total_users = $total_stmt->fetchColumn();
$total_pages = ceil($total_users / $limit);

// Fetch users from database using sorting and pagination
$sql = "SELECT id, login, first_name, last_name, gender, birth_date 
        FROM users 
        ORDER BY $sort $order 
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - User Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <span class="navbar-brand mb-0 h1">Sibers Admin Panel</span>
        <span class="navbar-text">
            Logged in as: <strong><?= htmlspecialchars($_SESSION['admin_user']) ?></strong> | 
            <a href="logout.php" class="btn btn-sm btn-danger ms-2">Logout</a>
        </span>
    </div>
</nav>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Registered Users</h2>
          <?php if ($_SESSION['user_role'] === 'admin'): ?>
              <a href="user.php?action=create" class="btn btn-success">Add New User</a>
          <?php endif; ?>
    </div>

    <div class="card shadow-sm mb-4">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-dark">
                <tr>
                    <th><a href="?sort=login&order=<?= $next_order ?>&page=<?= $page ?>" class="text-white text-decoration-none">Login ↑↓</a></th>
                    <th><a href="?sort=first_name&order=<?= $next_order ?>&page=<?= $page ?>" class="text-white text-decoration-none">First Name ↑↓</a></th>
                    <th><a href="?sort=last_name&order=<?= $next_order ?>&page=<?= $page ?>" class="text-white text-decoration-none">Last Name ↑↓</a></th>
                    <th>Gender</th>
                    <th><a href="?sort=birth_date&order=<?= $next_order ?>&page=<?= $page ?>" class="text-white text-decoration-none">Birth Date ↑↓</a></th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-3">No users found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['login']) ?></td>
                            <td><?= htmlspecialchars($user['first_name']) ?></td>
                            <td><?= htmlspecialchars($user['last_name']) ?></td>
                            <td><?= htmlspecialchars(ucfirst($user['gender'])) ?></td>
                            <td><?= htmlspecialchars($user['birth_date']) ?></td>
                            <td class="text-end">
                                <a href="user.php?action=view&id=<?= $user['id'] ?>" class="btn btn-sm btn-info text-white">View</a>

                                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                                  <a href="user.php?action=edit&id=<?= $user['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                  <a href="user.php?action=delete&id=<?= $user['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
        <nav>
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item"><a class="page-item page-link" href="?sort=<?= $sort ?>&order=<?= $order ?>&page=<?= $page - 1 ?>">Previous</a></li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?sort=<?= $sort ?>&order=<?= $order ?>&page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <li class="page-item"><a class="page-link" href="?sort=<?= $sort ?>&order=<?= $order ?>&page=<?= $page + 1 ?>">Next</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

</body>
</html>