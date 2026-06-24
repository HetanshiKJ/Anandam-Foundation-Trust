<?php
    session_start();
    $user = null;
    if(isset($_SESSION['user_id'])){
        $mysqli = require __DIR__ . '/database.php';
        $sql = 'SELECT * FROM admins
                WHERE id = ?';

        $stmt = $mysqli->prepare($sql);

        if($stmt){
            $stmt->bind_param("s", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        }
    }
    else{
        header('Location: admin-login.php');
        exit;
    }
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
</head>
<body>
    <h1>Hello, <?= htmlspecialchars($user['name']) ?> </h1>
    <a href="logout.php">Logout</a>
</body>
</html>