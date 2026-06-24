<?php
    session_start([
                'cookie_lifetime' => 0,          
                'cookie_secure'   => true,       
                'cookie_httponly' => true,       
                'cookie_samesite' => 'Strict'    
            ]);

    $is_invalid = false;

    if($_SERVER['REQUEST_METHOD'] === "POST"){

        $mysqli = require __DIR__ . "/database.php";
        $sql = "SELECT * FROM admins WHERE email = ?";

        $stmt = $mysqli->prepare($sql);
        
        if($stmt){
            $stmt->bind_param("s", $_POST['email']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        }

        if($user && password_verify($_POST['password'], $user['password_hash'])){
            
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['admin_logged_in'] = true;

            header('Location: admin-dashboard.php');
            exit;
            
        }
        else{  
            $is_invalid = true;
        }

    }
    
?>






<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="./css/admin-login.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css" rel="stylesheet" />
</head>
<body>
    <main>
        
        <?php if(isset($_GET['timeout']) && $_GET['timeout'] == 1): ?>
            <div class="security-alert">     
                <p>
                    You've been logged out due to inactivity for security reasosns.
                </p>
        </div>
        <?php endif; ?>
    
        <div class="logo">
            <img src="./images/logo-transparent.png" alt="logo" srcset="">
            <p class="sub-heading">Anandam <br> Foundation <br>Trust</p>
        </div>
        
        <div class="form-container">
            <form  method="post" class="admin-login-form">
                <div class="heading-div">
                    <i class="ri-lock-line"></i>
                    <div class="heading-content">
                        <p class="heading">Administrator Login</p>
                        <p class="sub-heading">restricted access - staff only</p>
                    </div>
                    
                </div>
                
                <?php if($is_invalid): ?>
                    <div class="invalid">
                        <p class="message">Invalid Email or Password.</p>
                    </div>
                <?php endif; ?>

                <div class="email-div">
                    <label for="email">
                    Email
                    </label>
                    <input type="email" name="email" id="email">
                </div>
                <div class="password-div">
                    <label for="password">
                        Password
                    </label>
                    <div class="icon-div">
                        <input type="password" name="password" id="password"><i class="ri-eye-line visible" ></i>
                    </div>
                    
                </div>
                <input type="submit" value="Login" class="submit">
            </form>
        </div>
        <div class="back">
            <i class="ri-arrow-left-line"></i>
            <a href="index.php">Back to Homepage</a>
        </div>
        
    </main>
</body>
</html>