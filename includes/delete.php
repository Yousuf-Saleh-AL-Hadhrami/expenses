


<?php 
 include 'includes/dbconnect.php';


 date_default_timezone_set('Asia/Muscat');

 // This query will delete any hall booked before time now
 $sql=" DELETE FROM booking WHERE book_date_end < NOW() " ;
 $r =mysqli_query($connection,$sql);
?>