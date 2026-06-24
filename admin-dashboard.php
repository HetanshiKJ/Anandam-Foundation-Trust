<?php
    session_start([
        'cookie_lifetime' => 0,          
        'cookie_secure'   => true,       
        'cookie_httponly' => true,       
        'cookie_samesite' => 'Strict'    
    ]);

    $timeout = 60;
    $user = null;

    if(!isset($_SESSION['user_id'])){
        header('Location: admin-login.php');
        exit;
    }

    if(isset($_SESSION['last_activity'])){
        $elapsed_time = time() - $timeout;
        if($elapsed_time > $timeout){
            session_unset();
            session_destroy();
            header('Location: admin-login.php?timeout=1');
            exit;
        }

    }

    $mysqli = require __DIR__ . '/database.php';
    $sql = "SELECT * FROM admins WHERE id = ?";
    $stmt = $mysqli->prepare($sql);

    if($stmt){
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc(); 
    }

    $_SESSION['last_activity'] = time();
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