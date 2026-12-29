<?php
session_start();
require "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$id = (int)($_GET["id"] ?? 0);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $content = trim($_POST["content"] ?? "");

    if ($title !== "" && $content !== "") {
        $stmt = $conn->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ?");
        $stmt->bind_param("ssi", $title, $content, $id);
        $stmt->execute();
        $stmt->close();
        header("Location: index.php");
        exit;
    }
}

$stmt = $conn->prepare("SELECT title, content FROM posts WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$post) {
    die("Post not found. <a href='index.php'>Back</a>");
}
?>
<!DOCTYPE html>
<html>
<head><title>Edit Post</title></head>
<body>
  <h2>Edit Post</h2>
  <form method="post">
    <label>Title:<br><input type="text" name="title" value="<?= htmlspecialchars($post["title"]) ?>" required style="width:300px;"></label><br><br>
    <label>Content:<br><textarea name="content" rows="4" required style="width:300px;"><?= htmlspecialchars($post["content"]) ?></textarea></label><br><br>
    <button type="submit">Update Post</button>
    <a href="index.php">Cancel</a>
  </form>
</body>
</html>