
<?php

error_reporting(0);

// $hostname='localhost';
// $username='root';
// $password='';
// $database='expenses';

// $connection=mysqli_connect($hostname,$username,$password);

// mysqli_query($connection,"SET CHARACTER SET 'utf8'");
// mysqli_query($connection,"SET SESSION collation_connection ='utf8_general_ci'");

// $database=mysqli_select_db($connection,$database);


$dsn = "mysql:hostname=localhost;port=3325;dbname=expenses";
$username = "root";
$password = "atsprimar@44";



try{

$pdo = new PDO($dsn , $username , $password , [
   PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
   PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
   PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8',

]);


} catch(PDOException $e){

  echo "Failed to Connect to Database " . $e->getMessage();

}

?>
