<?php

    $host = "localhost";
    $username = "root";
    $password = "";
    $dbname = "aft_db";

    $mysqli = new mysqli(
        hostname : $host,
        username : $username,
        database : $dbname,
        password : $password  
    );

    if ($mysqli->connect_errno){
        die("Database connection failed." . $mysqli->connect_error);
    }

    return $mysqli;

?>