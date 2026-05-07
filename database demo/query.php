<?php
$conn = new mysqli("localhost", "root", "", "my_database");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$name = $_POST['name'];
$email = $_POST['email'];
$mobile = $_POST['mobile'];
$gender = $_POST['gender'];

$sql = "INSERT INTO users (name, email, mobile, gender) 
        VALUES ('$name', '$email', '$mobile', '$gender')";

if ($conn->query($sql) === TRUE) {
    echo "Data Inserted Successfully";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>