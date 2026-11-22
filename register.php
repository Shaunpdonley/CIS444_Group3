<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $firstName = $_POST['firstName'] ?? '';
    $lastName  = $_POST['lastName'] ?? '';
    $email     = $_POST['email'] ?? '';
    $username  = $_POST['newUsername'] ?? '';
    $password  = $_POST['newPassword'] ?? '';
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
} else {
    exit("Error: php method mismatch");
}

$dbname = "Group3";
$dbpass = "vmoy1dm3";
$host = "localhost";
$dbuser = "Group3";
$conn = mysqli_connect($host, $dbuser, $dbpass, $dbname);

if (!$conn) {
    exit("Connection failed: ");
}

mysqli_set_charset($conn, "utf8mb4");

$stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, username, password) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $firstName, $lastName, $email, $username, $hashedPassword);
$stmt->execute();
echo "<p> Account Creation Successful.</p>";
echo "<a href='login.html'> Go to login page</a>";

