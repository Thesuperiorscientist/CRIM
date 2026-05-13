<?php
session_start();
include("connect.php");


if (!isset($_SESSION['user_id'])) {
    header("Location: signuplogin.php");
    exit();
}
 
$user_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $authors = $_POST['authors'];
    $publication_status = $_POST['publication_status'];
    $pub_type = $_POST['pub_type'];
    $ranking = $_POST['ranking'];
    $pub_year = $_POST['pub_year'];
    $pub_datetime = $_POST['pub_datetime'];
    $description = $_POST['description'];
    $pub_link = $_POST['pub_link'];
    $approval_status = 'pending';

    $stmt = $dbconnection->prepare("INSERT INTO application (user_id, title, authors, publication_status, pub_type, ranking, pub_year, pub_datetime, description, pub_link, approval_status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param("issssssssss", $user_id, $title, $authors, $publication_status, $pub_type, $ranking, $pub_year, $pub_datetime, $description, $pub_link, $approval_status);

    if ($stmt->execute()) {
        $message = "✅ Your application was submitted successfully. Please wait for CRIM Center approval.";
        header("Location: researchpage.php");
        exit();
    } else {
        $message = "❌ Error: " . $stmt->error;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>CRIM Application Form</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f9f9f9; padding: 40px; }
    .container { max-width: 800px; margin: auto; background: #fff; padding: 20px 30px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }
    h1 { text-align: center; color: #333; }
    label { font-weight: bold; display: block; margin-top: 15px; color: #444; }
    input[type="text"], input[type="number"], input[type="datetime-local"], textarea, select {
      width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box;
    }
    textarea { resize: vertical; min-height: 100px; }
    button { margin-top: 20px; padding: 12px 20px; background: #28a745; color: #fff; font-size: 16px; border: none; border-radius: 6px; cursor: pointer; }
    button:hover { background: #218838; }
    .message { margin-top: 15px; font-weight: bold; color: darkred; text-align: center; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Publication Details</h1>

    <?php if ($message): ?>
      <p class="message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST" action="">
      <label for="title">Publication Title</label>
      <input type="text" name="title" id="title" required>

      <label for="authors">Authors</label>
      <textarea name="authors" id="authors" required></textarea>

      <label for="publication_status">Publication Status</label>
      <select name="publication_status" id="publication_status" required>
        <option value="PUBLISHED">Published</option>
        <option value="IN PRESS">In Press</option>
        <option value="DRAFT">Draft</option>
      </select>

      <label for="pub_type">Publication Type</label>
      <select name="pub_type" id="pub_type" required>
        <option value="Journal Article">Journal Article</option>
        <option value="Conference Paper">Conference Paper</option>
        <option value="Book Chapter">Book Chapter</option>
        <option value="Report">Report</option>
      </select>

      <label for="ranking">Ranking</label>
      <select name="ranking" id="ranking" required>
        <option value="Q1">Q1</option>
        <option value="Q2">Q2</option>
        <option value="Q3">Q3</option>
        <option value="Q4">Q4</option>
      </select>

      <label for="pub_year">Publication Year</label>
      <input type="number" name="pub_year" id="pub_year" min="1900" max="2100" required>

      <label for="pub_datetime">Publication Date & Time</label>
      <input type="datetime-local" name="pub_datetime" id="pub_datetime" required>

      <label for="description">Description / Abstract</label>
      <textarea name="description" id="description" required></textarea>

      <label for="pub_link">Publication Link / DOI</label>
      <input type="text" name="pub_link" id="pub_link" placeholder="https://doi.org/... or website link" required>

      <button type="submit">Submit Application</button>
    </form>
  </div>
</body>
</html>
