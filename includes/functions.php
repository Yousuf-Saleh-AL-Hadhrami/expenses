<?php

//include "./../includes/dbconnect.php";


function clearInput($inputName){

    return htmlspecialchars(trim($inputName));
}


function printGoodDate($datetime) {

    $res = explode(' ' , $datetime);

    $res2 = explode("-", $res[0]);

    return '<span class="text-primary">' . $res2[2]."/".$res2[1]."/".$res2[0] . '</span>';


}

function orderDate($date) {
    // Convert the date string to a DateTime object
    $dateObj = DateTime::createFromFormat('Y-m-d', $date);

    // Check if the date is valid
    if ($dateObj === false) {
        return 'Invalid date format';
    }

    // Return the date in day-month-year format
    return  '<span class="text-primary">' . $dateObj->format('d-m-Y') . '</span>';
}


function print_my_date($timestamp){

    // explode The datetime
    $exploded = explode(" ", $timestamp);

    // Date alone
    $date = $exploded[0];

    $exploded_date = explode("-" , $date);
    $goodGate = $exploded_date[2]."-".$exploded_date[1]."-".$exploded_date[0];

    // Time Alone
    $time = $exploded[1];


    // Return Arabic Day From The timestamp format

    $timeStampInSeconds = strtotime($timestamp);
    $dayOfWeekInEnglish = date("l", $timeStampInSeconds);

    switch($dayOfWeekInEnglish){

            case "Saturday" :return "<span class='text-primary'>". $date ."</span>";
            break;

            case "Sunday" : return "<span class='text-primary'>". $date ."</span>";
            break;
    
            case "Monday" : return "<span class='text-primary'>". $date ."</span>";
            break;
    
            case "Tuesday" : return "<span class='text-primary'>". $date ."</span>";
            break;
    
            case "Wednesday" : return "<span class='text-primary'>". $date ."</span>";
            break;
    
            case "Thursday" : return "<span class='text-primary'>". $date ."</span>";
            break;
  
            case "Friday" : return "<span class='text-primary'>". $date ."</span>";
            break;
    
    
            default: "غير موجود";
        }
}


function passMonthNumber($month){

    switch($month){

        case 1 :return "<span class='text-primary'> 1 - يناير </span>";
        break;

        case 2 :return "<span class='text-primary'> 2 - فبراير  </span>";
        break;

        case 3 :return "<span class='text-primary'> 3 - مارس  </span>";
        break;

        case 4 :return "<span class='text-primary'> 4 - إبريل  </span>";
        break;

        case 5 :return "<span class='text-primary'> 5 - مايو  </span>";
        break;

        case 6 :return "<span class='text-primary'> 6 - يونيو  </span>";
        break;

        case 7 :return "<span class='text-primary'> 7 - يوليو  </span>";
        break;

        case 8 :return "<span class='text-primary'> 8 - أغسطس  </span>";
        break;

        case 9 :return "<span class='text-primary'> 9 - سبتمبر  </span>";
        break;

        case 10 :return "<span class='text-primary'> 10 - أكتوبر </span>";
        break;

        case 11 :return "<span class='text-primary'> 11 - نوفمبر  </span>";
        break;

        case 12 :return "<span class='text-primary'> 12 - ديسمبر  </span>";
        break;

      

        default: "غير موجود";
    }
      
}





function ArabicWeekDays( string $date ){

    switch($date){

        case "Sunday" : return "الأحد";
        break;

        case "Monday" : return "الإثنين";
        break;

        case "Tuesday" : return "الثلاثاء";
        break;

        case "Wednesday" : return "الأربعاء";
        break;

        case "Thursday" : return "الخميس";
        break;

        default: "غير موجود";
    }
}


function staff_name($pdo , $id , $case = "created"){

    $sql =" SELECT CONCAT(fname , ' ', tname) AS fullName FROM staffs WHERE staff_id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":id" , $id);
    $stmt->execute();

    $row = $stmt->fetch();

    if (!$row) {
        // إذا ما لاقى الموظف
        return "<strong class='text-muted'>غير معروف</strong>";
    }

    if($case == "created"){
        return "<strong class='text-primary'>" . $row['fullName'] . "</strong>";
    } else {
        return "<strong class='text-danger'>" . $row['fullName'] . "</strong>";
    }
}



function getReason($pdo  , $itemid ,  $reason , $fday , $fmonth , $fyear , $eday , $emonth , $eyear){

    $result = 'مستحقات ';

    /**************************************************************** */
    // Get Item_name FROM items Table 

    $sql = " SELECT item_name FROM items WHERE id = :id ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":id" , $itemid);
    $stmt->execute();
    $rows = $stmt->fetch();
    $itemName = $rows['item_name'];

    
    if($reason == 1){

         $result .= " بند " . " " . $itemName . " للفترة من " . $fday . "-" . $fmonth . "-" . $fyear . " إلى  " . $eday . "-" . $emonth . "-" .$eyear ;

         return $result;
         
    } else {

        $result .= " بند " . " " . $itemName . " للفترة من شهر  " . $fmonth . "-" . $fyear . " إلى شهر  " . $emonth . "-" .$eyear ;

        return $result;

    }

}


function old($fieldName , $defaultValue = '') {

    if (isset($_POST[$fieldName]) && ! empty($fieldName)) {

        echo htmlspecialchars($_POST[$fieldName]);

    } else {

        echo htmlspecialchars($defaultValue);
    }
}



function DisplayErrors(){

    global $formErrors; 

    echo "<div class= 'container mt-3'>";
 
    if(count($formErrors) == 1){

        echo "<div class = 'alert alert-warning'> حدث الخطأ التالي : </div>";

    } elseif(count($formErrors) > 1) {

        echo "<div class = 'alert alert-warning'> حدثت الأخطاء التالية : </div>";

    } else {

        
    }

    
    echo "<ul>";

    foreach($formErrors as $error){

        echo "<li class='alert alert-danger'> $error </li>";

    }

    echo "</ul>";


    echo "</div>";


}


 function LastFailedLogin($dateTime){

    if($dateTime === NULL){
        
         return "<p class='text-danger fs-6 fw-bolder'> لا توجد </p>";

    } else {

        $exploded = explode(" ", $dateTime);

        $dateToSeconds = strtotime($exploded[0]);

        return "<p class='text-danger fs-6 fw-bolder'>". ArabicWeekDays(date('l', $dateToSeconds)) . " <span class='text-primary'> / </span>   $exploded[0]   <span class='text-primary'> / </span>  $exploded[1] ";
    }
 }


 function LastSuccessLogin($dateTime){

    if($dateTime === '0000-00-00 00:00:00' || $dateTime === NULL){
        
        return "<p class='text-info fs-6 fw-bolder'> لا توجد </p>";

   } else {

       $exploded = explode(" ", $dateTime);

       $dateToSeconds = strtotime($exploded[0]);

       return "<p class='text-success fs-6 fw-bolder'>". ArabicWeekDays(date('l', $dateToSeconds)) . " <span class='text-primary'> / </span>   $exploded[0]   <span class='text-primary'> / </span>  $exploded[1] ";
   }
}


function checkPrimaryKey($pdo, $fieldName, $table, $value) {
    $stmt = $pdo->prepare("SELECT $fieldName FROM $table WHERE $fieldName = :xvalue");
    $stmt->bindParam(":xvalue", $value, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->rowCount();

    return $count;
}

function check_session_timeout($redirect_url){

    if(isset($_SESSION["session_life_time"])){

        if( (time() - $_SESSION['session_life_time'] > 36000) ){

            header("location: $redirect_url ");
            exit();
        }

    }

    $_SESSION['session_life_time'] = time();
}



function checkId($id, $tableName, $realId, $connection , $back = null) {

    // Ensure that $id is a positive integer
    $id = filter_var($id, FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {

        echo "<div class='container mt-5'>";

        echo "<p class='alert alert-danger'>بيانات الرقم غير صحيحية </p>";

        echo "</div>";

        header("location:". $back);
        exit;

    }

    // function checkName($pdo, $item_name, $table) {
    //     $stmt = $pdo->prepare("SELECT $item_name FROM $table WHERE $item_name = :xname");
    //     $stmt->bindParam(":xname", $item_name, PDO::PARAM_STR); // Assuming $item_name is a string
    //     $stmt->execute();
    //     $count = $stmt->rowCount(); // Corrected method name
    
    //     return $count;
    // }
    
    

    // Use prepared statements to avoid SQL injection
    $sql = " SELECT COUNT(*) AS count FROM $tableName WHERE $realId = ?";
    $stmt = mysqli_prepare($connection, $sql);

    if (! $stmt) {
        // Handle database error
        echo "Database error.";
        exit;
    }

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $count);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if ($count === 0) {
        
        echo "<div class='container mt-5'>";

        echo "<p class='alert alert-danger'>الرقم غير موجود في قاعدة البيانات </p>";

        echo "</div>";

        header("location:". $back);
        exit;

    }


    return $id;

}


function error($inputName){

    global $formErrors;

     if(isset($formErrors[$inputName]) && ! empty($formErrors[$inputName])){

         foreach($formErrors[$inputName] as $value){

             echo "<p class='text-danger text-center mt-1'> $value </p>";
         }
     }

 }


 function isFieldRegistered($pdo, $field , $value) {
     try {
         $stmt = $pdo->prepare(" SELECT COUNT(*) as count FROM beneficiaries WHERE $field = :myvalue");
         $stmt->bindParam(':myvalue', $value);
         $stmt->execute();
         $result = $stmt->fetch();

         if ($result['count'] > 0) {

             return true; 

         } else {

             return false; 
         }
     } catch (PDOException $e) {
         die("Error: " . $e->getMessage());
     }
 }



function isFieldRegisteredForUpdate($pdo, $field, $value , $Id) {
    try {

        $stmt = $pdo->prepare(" SELECT COUNT(*) as count FROM beneficiaries WHERE $field = :myvalue AND id != :id");
        $stmt->bindParam(':myvalue', $value);
        $stmt->bindParam(':id', $Id);
        
        $stmt->execute();
        
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            return true; 
        } else {
            return false;
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}

 
 function checkBenificiary($select , $From , $Where , $pdo){

     $query = " SELECT $select FROM $From WHERE $select = :wherex ";
     $stmt = $pdo->prepare($query);
     $stmt->bindParam(":wherex", $Where);
     $stmt->execute();
     $stmt->fetch();
     $count = $stmt->rowCount();

     return $count;
 }


 function isSerialIdExists($pdo, $tableName, $fieldName, $newValue, $oldValue) {
    // Query to check if the serial_id exists but is not equal to the current value
    $sql = " SELECT COUNT(*) AS count FROM $tableName WHERE $fieldName = :newValue AND $fieldName != :oldValue";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":newValue", $newValue, PDO::PARAM_INT); // Assuming serial_id is an integer
    $stmt->bindParam(":oldValue", $oldValue, PDO::PARAM_INT); // Assuming serial_id is an integer
    $stmt->execute();

    $row = $stmt->fetch();
    $count = $row['count'];

    // If count is greater than zero, the serial_id exists but is not equal to the current value
    return $count ;
}


function getBenificiary($pdo , $beneficiaryId){

        $stmt = $pdo->prepare(" SELECT full_name FROM beneficiaries WHERE id = :id");
        $stmt->bindParam(":id", $beneficiaryId);
        $stmt->execute();
        $row = $stmt->fetch();

        return $row['full_name'];

}


function getItem($pdo , $itemid){

    $stmt = $pdo->prepare(" SELECT item_name FROM items WHERE id = :id");
    $stmt->bindParam(":id", $itemid);
    $stmt->execute();
    $row = $stmt->fetch();

    return $row['item_name'];

}

function getExpenseType($pdo , $beneficiaryId){

    $stmt = $pdo->prepare(" SELECT expense_type FROM expenses_types WHERE id = :id");
    $stmt->bindParam(":id", $beneficiaryId);
    $stmt->execute();
    $row = $stmt->fetch();

    return $row['expense_type'];


}



function search_expenses($pdo , $table ,  $year , $month = '' , $expenses_type = 'no' , $bdetails = '' , $bond = '', $computer = '', $reason = ''){

    $sql  = " SELECT * FROM $table WHERE fyear = :fyear";

    if (!empty($month)) {

        $sql .= " AND fmonth = :fmonth";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":fyear", $year);

    if (! empty($month)) {

        $stmt->bindParam(":fmonth", $month);
    }
    $stmt = $pdo->prepare($sql);
    
    $stmt->execute();
    $count = $stmt->rowCount();

    return $count;
}


function getCountSent($pdo , $id){

    $stmt = $pdo->prepare(" SELECT COUNT(*) AS count FROM requests WHERE expenses_id = :id");
    $stmt->bindParam(":id", $id);
    $stmt->execute();
    $rows = $stmt->fetch();

    return $rows['count'];

}

function getDatesSent($pdo , $id){

    $result = '';

    $stmt = $pdo->prepare(" SELECT date_sent FROM requests WHERE expenses_id = :id");
    $stmt->bindParam(":id", $id);
    $stmt->execute();

    while($rows = $stmt->fetch()){

        $result .= "<span class='text-primary' style=' background-color: #ccc; padding: 2px 10px; display: inline-block; min-width: 120px; margin-bottom:3px;'>" .  printGoodDate($rows['date_sent'])  . "</span> <br>";

    }

    return $result;

}


function getBondSender($pdo , $id , $case = 'sended'){

    $result = '';

    $sql =" SELECT CONCAT(fname , ' ', tname) AS fullName FROM staffs INNER JOIN requests ON requests.sender_id = staffs.staff_id
            WHERE requests.expenses_id = :expid";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":expid" , $id);


    $stmt->execute();

    while($rows = $stmt->fetch()){

    if($case == "sended"){

     $result .= "<span class='text-primary' style=' background-color: #ccc; padding: 2px 10px; display: inline-block; min-width: 120px; margin-bottom:3px;'>" . $rows['fullName'] . "</span> <br>";

    } else {

     $result .= "<span class='text-danger' style = ' background-color: #ccc; padding: 2px 10px; display: inline-block; min-width: 120px;  margin-bottom:3px;'>" . $rows['fullName'] . "</span><br>";

    }
}

    return $result;

}


function normalizeDigits($str) {
    $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
    $english = ['0','1','2','3','4','5','6','7','8','9'];
    return str_replace($arabic, $english, $str);
}


function updateLoanStatus(PDO $pdo, int $loan_id, int $fyear) {
    $stmt = $pdo->prepare("
        UPDATE loans
        SET loan_status = CASE
            WHEN (
                SELECT COALESCE(SUM(replacement_amount),0)
                FROM replacements
                WHERE loan_id = :loan_id AND fyear = :fyear
            ) >= money_lent
            THEN 'مكتمل'
            ELSE 'غير مكتمل'
        END
        WHERE id = :loan_id AND fyear = :fyear
    ");
    $stmt->execute([
        ':loan_id' => $loan_id,
        ':fyear' => $fyear
    ]);
}


