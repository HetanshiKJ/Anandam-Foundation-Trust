<?php
    $mysqli = require __DIR__ ."/database.php";
    $username = "aft-admin";
    $email = "admin@email.com";
    $password = "secret123";
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO admins (name, email, password_hash, created_at)
            VALUES ('$username', '$email', '$password_hash', now())";
    
    $stmt = $mysqli->stmt_init();
    if(!$stmt->prepare($sql)){
        die("SQL Error: " . $mysqli->error);
    }

    try{
        $stmt->execute();
        print("admin inserted succesfully.");
    }
    catch(mysqli_sql_exception $e){
        if($e->getCode() === 1062){
            die("Email already taken.");
        }
    }
?>