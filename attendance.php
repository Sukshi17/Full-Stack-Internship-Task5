<?php
header("Content-Type: application/json");
include "../db.php";

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  // Faculty can see attendance
  $result = $conn->query("SELECT s.username AS student, a.date, a.status 
                          FROM attendance a 
                          JOIN users s ON a.student_id = s.id");
  $data = [];
  while ($row = $result->fetch_assoc()) $data[] = $row;
  echo json_encode($data);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $input = json_decode(file_get_contents("php://input"), true);
  $student = $input['student_id'];
  $faculty = $input['faculty_id'];
  $status = $input['status'];
  $date = date('Y-m-d');
  $stmt = $conn->prepare("INSERT INTO attendance (student_id, faculty_id, date, status) VALUES (?,?,?,?)");
  $stmt->bind_param("iiss", $student, $faculty, $date, $status);
  $stmt->execute();
  echo json_encode(["status" => "added"]);
}
?>
