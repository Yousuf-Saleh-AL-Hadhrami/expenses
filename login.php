<?php

include "includes/header.php";
include "includes/dbconnect.php";
include "includes/functions.php";

session_start();

$title = 'تسجيل الدخول';

?>

<?php 

if(isset($_SESSION['expenses'])){

    header("location: dashboard.php");
}

?>

<header class="index-header">
    <div class="container">
     <img src="images/oman2040.jpg" />
    <h2>المديرية العامة للتربية والتعليم بمحافظة الداخلية </h2>
    <img src="images/oman2040.jpg" />
    </div>
</header>

<?php

$formErrors = [];
$lastSuccessfulLogin = null;

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    // Get the username and password from the login form.
    $username = clearInput(filter_var($_POST['username'], FILTER_SANITIZE_NUMBER_INT));
    $password = clearInput($_POST['password']);

    if (empty($username)) {
        $formErrors['username']['error1'] = 'يجب إدخال إسم المستخدم';
    }

    if (empty($password)) {
        $formErrors['password']['error1'] = 'يجب إدخال كلمة المرور';
    }

    if (empty($formErrors)) {
        // Check if the user exists.
        $sql = 'SELECT * FROM staffs WHERE staff_id = :username';
        $statement = $pdo->prepare($sql);
        $statement->bindParam(':username', $username, PDO::PARAM_STR);
        $statement->execute();

        $user = $statement->fetch();

        $timestamp = date("Y-m-d H:i:s");

        // Fetch the last successful login timestamp
        $lastSuccessfulLogin = $user['last_login'];

        if (!$user || !password_verify($password, $user['pass'])) {

            $formErrors['both']['both'] = 'إسم المستخدم أو كلمة المرور غير صحيحة';

            // Update the last failed_login
            $stmt = $pdo->prepare("UPDATE staffs SET failed_login = :failed WHERE staff_id = :username");
            $stmt->bindParam(":failed", $timestamp);
            $stmt->bindParam(":username", $username);
            if ($stmt->execute()) {
                // Failed login timestamp updated successfully
            } else {
                // Handle the error if the update fails
            }
        } else {
            // The user is logged in and update last login.
            $lastLoginTimestamp = $user['last_login'];

            $stmt = $pdo->prepare(" UPDATE staffs SET last_login = :lastlogin WHERE staff_id = :username");
            $stmt->bindParam(":lastlogin", $timestamp);
            $stmt->bindParam(":username", $username);

            if ($stmt->execute()) {
                // Last login timestamp updated successfully

                $_SESSION['expenses'] = "Expenses";
                $_SESSION['username'] = $user['staff_id'];
                $_SESSION['fname'] = $user['fname'];
                $_SESSION['sname'] = $user['sname'];
                $_SESSION['lname'] = $user['lname'];
                $_SESSION['tname'] = $user['tname'];
                $_SESSION['role'] = $user['role_id'];
                $_SESSION['last_login'] = $lastLoginTimestamp; // Store the last login time in the session
                $_SESSION['failed_login'] = $user['failed_login'];
                $_SESSION['session_life_time'] = time();
                $_SESSION['is_logged'] = true;


                // Redirect the user to the home page.
                header('Location: dashboard.php');
            } else {
                // Handle the error if the update fails
            }
        }
    }
}
?>

<div class="container-fluid">
   
   <div class="p-4 mt-5 mx-auto shadow rounded" style="width: 100%; max-width: 340px; ">
   <h3 class="text-center" style="background-color: #5080c5; color: white; padding: 10px; ">نظام المصروفات</h3>
   <img src="./images/avatar.png" alt="Log" class="rounded-circle border border-primary d-block mx-auto" style="width: 80px;">
   <h4 class="text-center">تسجيل الدخول</h4>
   <form action="" method="post">
   <p><?= error('both') ?></p>
    <input class="form-control" type="text" name="username" placeholder="إسم المستخدم"  value="<?php if(isset($_POST['username'])){ echo $_POST['username']; }  ?>">
    <p><?= error('username') ?></p>
    <input class="form-control" type="password" name="password"  placeholder="كلمة المرور" >
    <p><?= error('password') ?></p>

    <!-- 

    username : admin
    password:  admin 
     -->

    <button type="submit" class="btn btn-primary d-block mx-auto w-100">تسجيل الدخول</button>
   </form>
    </div>
</div>
<?php
    include "includes/footer.php";

    ?>
    

