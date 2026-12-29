<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

// Fetch latest role directly from DB so changes apply immediately
$user_role = 'editor';
$role_stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$role_stmt->bind_param("i", $_SESSION['user_id']);
$role_stmt->execute();
$role_res = $role_stmt->get_result();
if ($role_row = $role_res->fetch_assoc()) {
    $user_role = $role_row['role'];
    $_SESSION['role'] = $user_role;
}
$role_stmt->close();

$error = '';

// Handle Add New Post with Prepared Statement & Server-Side Validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'], $_POST['content'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    if (strlen($title) < 3) {
        $error = "Title must be at least 3 characters long.";
    } elseif (strlen($content) < 5) {
        $error = "Content must be at least 5 characters long.";
    } else {
        $stmt = $conn->prepare("INSERT INTO posts (title, content) VALUES (?, ?)");
        $stmt->bind_param("ss", $title, $content);
        $stmt->execute();
        $stmt->close();
        header("Location: index.php");
        exit();
    }
}

// Search setup with Prepared Statement
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$like = "%$search%";

// Pagination setup (5 posts per page)
$limit = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

if ($search !== '') {
    $count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM posts WHERE title LIKE ? OR content LIKE ?");
    $count_stmt->bind_param("ss", $like, $like);
    $count_stmt->execute();
    $total_posts = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();

    $stmt = $conn->prepare("SELECT * FROM posts WHERE title LIKE ? OR content LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("ssii", $like, $like, $limit, $offset);
} else {
    $total_posts = $conn->query("SELECT COUNT(*) AS total FROM posts")->fetch_assoc()['total'];
    $stmt = $conn->prepare("SELECT * FROM posts ORDER BY id DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("ii", $limit, $offset);
}

$total_pages = ceil($total_posts / $limit);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ApexPlanet PHP Blog - Task 4 (Secure)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <span class="navbar-brand mb-0 h1">ApexPlanet Blog</span>
        <div class="d-flex align-items-center text-white">
            <span class="me-3">
                Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                <span class="badge bg-info text-dark ms-1"><?php echo htmlspecialchars(strtoupper($user_role)); ?></span>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container" style="max-width: 850px;">

    <!-- Add New Post Card -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">Add New Post</div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" action="index.php">
                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" class="form-control" minlength="3" maxlength="200" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Content</label>
                    <textarea name="content" class="form-control" rows="3" minlength="5" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Publish Post</button>
            </form>
        </div>
    </div>

    <!-- Search Bar -->
    <form method="GET" action="index.php" class="d-flex mb-4">
        <input type="text" name="search" class="form-control me-2" placeholder="Search posts by title or content..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-success">Search</button>
        <?php if ($search !== ''): ?>
            <a href="index.php" class="btn btn-secondary ms-2">Clear</a>
        <?php endif; ?>
    </form>

    <!-- Posts List -->
    <h4 class="mb-3">All Blog Posts</h4>
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($row['title']); ?></h5>
                    <p class="card-text"><?php echo nl2br(htmlspecialchars($row['content'])); ?></p>
                    <a href="edit.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                    <?php if ($user_role === 'admin'): ?>
                        <a href="delete.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this post?');">Delete</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="alert alert-info">No posts found.</div>
    <?php endif; ?>

    <!-- Pagination Links -->
    <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

</div>
</body>
</html>