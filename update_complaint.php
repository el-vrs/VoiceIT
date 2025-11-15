<?php
$servername = "localhost";
$username = "u967494580_Voiceit";
$password = "8d#Sfk@Ib";
$dbname = "u967494580_Voiceit";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$complaint_id = $_POST['complaint_id'];
$status = $_POST['status'];
$solution = $_POST['solution']; // match the form field name

$sql = "UPDATE complaints SET status = ?, solution = ? WHERE complaint_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssi", $status, $solution, $complaint_id);

if ($stmt->execute()) {
  header("Location: managecomplaints.php?success=1");
  exit;
} else {
  echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>