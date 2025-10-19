<?php
include "../db.php";
header("Content-Type: application/json");

try {
    // Ensure database connection
    if (!$conn) {
        throw new Exception("Database connection failed.");
    }

    // Query attendance data safely
    $sql = "SELECT a.id, a.date, a.status, 
                   u.name AS student, 
                   f.name AS faculty
            FROM attendance a
            JOIN users u ON a.student_id = u.id
            JOIN users f ON a.faculty_id = f.id
            ORDER BY a.date DESC
            LIMIT 10";
    
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("Query error: " . $conn->error);
    }

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = [
            "id" => $row["id"],
            "date" => $row["date"],
            "student" => $row["student"],
            "faculty" => $row["faculty"],
            "status" => $row["status"]
        ];
    }

    echo json_encode($data);

} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
