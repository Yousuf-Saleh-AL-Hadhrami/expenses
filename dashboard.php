<?php

session_start();

date_default_timezone_set("Asia/Muscat");

if(isset($_SESSION['username']) && isset($_SESSION['expenses'])){

    include "includes/header.php";
    include "includes/navbar.php";
    include "includes/dbconnect.php";
    include "includes/functions.php";

    check_session_timeout("logout.php");

    ?>

  <div class="container">
      <h2>الصفحة الرئيسية</h2>

         <div class="table-responsive">

           <table class="table table-bordered text-center mt-3 dash-table">
             <tr>
               <th>إسم المستخدم</th>
               <th>آخر عملية تسجيل دخول فاشلة</th>
               <th>آخر عملية تسجيل دخول ناجحة</th>
             </tr>
             <tr>
               <td>
               <?php
                 $stmt = $pdo->prepare("SELECT fname , sname , lname , tname FROM staffs WHERE staff_id = :id");
                 $stmt->bindParam(":id", $_SESSION['username']);
                 $stmt->execute();
                 $res = $stmt->fetch();

                $fullname = $res['fname'] . ' ' . $res['sname'] . ' ' . $res['lname'] . ' ' . $res['tname'];
                 echo "<p> $fullname </p>";
               ?>
            </td>

            <td>
            <?php
                 
                  echo LastFailedLogin($_SESSION['failed_login']);
            ?>
            </td>

            <td>
            <?php
                 
                echo LastSuccessLogin($_SESSION['last_login']);

            ?>
            </td>

             </tr>
           </table>
         </div>
      

      <div class="row">
          <div class="col-lg-4">
              <div class="os" style="background-color: #6c5ce7;">
                <div>
                  <h6>موظفين القسم</h6> 
                  <p>
                    <?php
                   $sql =" SELECT COUNT(*) as c FROM staffs";
                   $stmt = $pdo->prepare($sql);
                   $stmt->execute();
                   $rows = $stmt->fetch();
                             
                   if($_SESSION['role'] == 1) {

                     echo "<a href='users.php?do=Manage'> $rows[c] </a>";

                   } else {

                        echo $rows['c'];
                   }
                     
                    ?>
                    
                  </p>
              </div>
              </div>
              </div>

              
        <div class="col-lg-4">
              <div class="os" style="background-color: #ff7675">
              <div>
              <h6>البنود</h6> 
              <p>
              <?php
                   $sql =" SELECT COUNT(*) as c FROM items";
                   $stmt = $pdo->prepare($sql);
                   $stmt->execute();
                   $rows = $stmt->fetch();            

                   echo "<a href='items.php?do=Items'> $rows[c] </a>";

                    ?>
              </p>
          </div>
          </div>
          </div>


        <div class="col-lg-4">
              <div class="os" style="background-color: #e84393">
              <div>
              <h6>المستفيدون</h6> 
              <p>
              <?php
                   $sql =" SELECT COUNT(*) as c FROM beneficiaries";
                   $stmt = $pdo->prepare($sql);
                   $stmt->execute();
                   $rows = $stmt->fetch();            

                     echo "<a href='beneficiaries.php?do=Beneficiaries'> $rows[c] </a>";

                    ?>
              </p>
          </div>
          </div>
          </div>

<!-- 
          <div class="col-lg-4">
              <div class="os" style="background-color: #6c5ce7">
              <div>
              <h6>إجمالي السندات</h6> 
              <p>
              <?php
                   $sql =" SELECT COUNT(*) as c FROM expenses WHERE fyear = year(CURDATE())";
                   $stmt = $pdo->prepare($sql);
                   $stmt->execute();
                   $rows = $stmt->fetch();
                            
                     echo "<a href='bonds.php?do=Bonds'> $rows[c] </a>";


                    ?>
              </p>
              </div>
            </div>
          </div>

          <div class="col-lg-4">
              <div class="os" style="background-color: #ff7675">
              <div>
              <h6> السندات المكتملة</h6> 
              <p>
              <?php
                   $sql =" SELECT COUNT(*) as c FROM expenses WHERE fyear = year(CURDATE()) AND is_completed = 1";
                   $stmt = $pdo->prepare($sql);
                   $stmt->execute();
                   $rows = $stmt->fetch();
                            
                  echo " $rows[c] ";

                    ?>
              </p>
              </div>
            </div>
          </div>


          <div class="col-lg-4">
              <div class="os" style="background-color: #e84393">
              <div>
              <h6> إجمالي المصروفات</h6> 
              <div class="last-class">
              <?php
                   $sql =" SELECT SUM(money_expensed) AS c FROM expenses WHERE fyear = year(CURDATE())";
                   $stmt = $pdo->prepare($sql);
                   $stmt->execute();
                   $rows = $stmt->fetch();

                   $count = $rows['c'] == 0 ? 0 : $rows['c'];
                            
                     echo  $count  ;


                    ?>
              </div>
              </div>
            </div>
          </div> -->

       </div>


       <div class="table-responsive mt-3">
        <table class="table table-bordered table-striped text-center rounded">
          <tr style='background-color: #f1cfcf;'>
            <th>السنة المالية</th>
            <th>مجموع السندات</th>
            <th>السندات المصروفة</th>
            <th>السندات الفارغة</th>
            <th>السندات المحجوزة</th>
            <!-- <th>السندات المكتملة</th> -->
            <!-- <th>السندات الغير مكتملة</th> -->
            <th>المبلغ المصروف </th>
          </tr>
          <tr style='font-weight:bold; color:blue; font-size:17px; font-family: tahoma;' class="bonds">
            <td>
              <?= date("Y") ?>
            </td>

            <td>
              <?php 
              $sql = " SELECT COUNT(*) AS total FROM expenses WHERE fyear = year(CURDATE()) ";
              $stmt = $pdo->prepare($sql);
              $stmt->execute();
              $rows = $stmt->fetch();

                echo $rows['total'];
              ?>
            </td>

            <td>
              <?php 
              $sql = " SELECT COUNT(*) AS totalx FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL ";
              $stmt = $pdo->prepare($sql);
              $stmt->execute();
              $rows = $stmt->fetch();
              $xxx = $rows['totalx'];

                echo "<a href='bonds.php?do=Bonds'>$xxx</a>";
              ?>
            </td>

            <td>
              <?php 
              $sql = " SELECT COUNT(*) AS total FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NULL  ";
              $stmt = $pdo->prepare($sql);
              $stmt->execute();
              $rows = $stmt->fetch();

              echo "<a href='bonds.php?do=EmptyBonds'> $rows[total] </a>";

              ?>
            </td>

            <td>
              <?php 
              $sql = " SELECT COUNT(*) AS total FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NULL AND is_booked = 1 ";
              $stmt = $pdo->prepare($sql);
              $stmt->execute();
              $rows = $stmt->fetch();

                echo $rows['total'];
              ?>
            </td>

            <td>
              <?php 
              $sql = " SELECT SUM(money_expensed) AS sum FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL";
              $stmt = $pdo->prepare($sql);
              $stmt->execute();
              $rows = $stmt->fetch();
              $xyz = $rows['sum'];

              echo "<a href='expenses.php?do=Expenses'>$xyz</a>";
              ?>
            </td>

            <!-- <td> -->
           
            <!-- </td> -->

            <!-- <td style='color:red;'> -->
              <?php
              //  $stmt = $pdo->prepare("SELECT SUM(money_expensed) AS total FROM expenses WHERE fyear = YEAR(CURDATE())");
              //  $stmt->execute();
              //  $res = $stmt->fetch();

              // echo "<a href='expenses.php?do=Expenses'> <span class='text-danger d-block py-1 '> $res[total] </span> </a>";

              ?>
            <!-- </td> -->

          </tr>
        </table>
       </div>




<div class="row mt-3">
<div class="col-lg-6">

<div class="table-responsive mt-3">
<table class='table table-bordered table-striped text-center' style='font-family: Arial; font-weight: bold; font-size: 17px;'>
  <tr>
  <th colspan='4' style='color: #5f69e1;'>آخر تسجيل دخول</th>
  </tr>
<?php

      $daysbefore = time() - 5 * 24 * 60 * 60;
      $daystimestamp = date('Y-m-d H:i:s' , $daysbefore);

      $yesterday = time() - 1 * 24 * 60 * 60;
      $yesterdayx = date('l' , $yesterday);

      $daybeforeyesterday = time() - 2 * 24 * 60 * 60;
      $daybeforeyesterdayx = date('l' , $daybeforeyesterday);

      $today = date('l');


  
      $sql = " SELECT CONCAT(staffs.fname, ' ', staffs.sname, '  ' ,staffs.lname , '  ' , staffs.tname) AS staff_name, staffs.last_login , dayname(staffs.last_login) AS dayofweek FROM staffs
               WHERE  staffs.last_login BETWEEN '$daystimestamp' AND CURRENT_TIMESTAMP() ORDER BY staffs.last_login DESC";
         $stmt = $pdo->prepare($sql);
         $stmt->execute();
         $results =  $stmt->fetchAll();
         $count = $stmt->rowCount();

if($count == 0){
 echo "<tr>";
 echo "<th class='alert alert-info'>لم يتم رصد أي تسجيل دخول للنظام خلال خمس أيام الماضية</th>";
 echo "</tr>";
} else{ ?>
    <tr style='background-color: #bee5bb;'>
      <th>إسم الموظف</th>
      <th>الأيام</th>
      <!-- <th>التاريخ</th> -->
      <th>الوقت</th>
    </tr>
    <?php

    foreach($results as $rows){
      echo "<tr>";
      echo "<td style='width:300px;'>$rows[staff_name]</td>";
      echo "<td>";
      
     if($rows['dayofweek'] == $today){

         echo '<span style="color: #64c164; font-weight: bold;"> اليوم</span>';

     } else if($rows['dayofweek'] == $yesterdayx){

      echo '<span style="color: red; font-weight: bold;"> أمس </span>';   

     } else if($rows['dayofweek'] == $daybeforeyesterdayx){

      echo '<span style="color: red; font-weight: bold;"> قبل أمس </span>';   

     } else {

      echo '<span style="font-weight: bold;">';

        echo ArabicWeekDays($rows['dayofweek']);
        
      echo '</span>';   

     }
      
      // echo "</td>";

      // echo "<td style='width:130px;'>";
      $date = explode(' ' , $rows['last_login']);
      // echo  $date[0];
      // echo "</td>";

      echo "<td>";
      echo $date[1];
      echo "</td>";

      echo "</tr>";
    }
  }
  ?>
  </table>
 </div>
</div>

        <div class="col-sm-6" >
          <?php 
 
          $sql = " SELECT * FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL ORDER BY created_at DESC LIMIT 10";
          $stmt = $pdo->prepare($sql);
          $stmt->execute();
          $count = $stmt->rowCount();
          $results = $stmt->fetchAll();
 
          ?>
        <div class="table-responsive mt-3">
        <table class='table table-bordered table-striped text-center' style='font-family: Arial; font-weight: bold; font-size: 17px;'>
      <tr>
      <th colspan='6' style='color: #5f69e1;'>آخر عشر مصروفات </th>
      </tr>
      <tr  style='background-color: #bee5bb;'>
        <th>رقم السند</th>
        <th>تاريخ الإعتماد</th>
        <th>المستفيد</th>
        <th>المبلغ</th>
        <th>الموظف المعتمد</th>
        <th>العملية</th>
      </tr>
         <?php 
           
          if($count === 0){

            echo "<td colspan='6' class='text-center text-danger'>لا توجد لديك مصروفات</td>";

         } else {

          foreach($results as $rows){

              echo "<tr style='vertical-align:middle;'>";
              
              echo "<td> $rows[id] </td>";
              echo "<td style='color:blue; width:120px;'>". printGoodDate($rows['created_at']) ."</td>";
              echo "<td>". getBenificiary($pdo , $rows['beneficiary_id']) . "</td>";
              echo "<td> $rows[money_expensed] </td>";
              echo "<td>". staff_name($pdo , $rows['created_by'] ,"create") ."</td>";
              echo "<td style='width: 100px;'>";
              
              echo "<a  class='btn btn-outline-info btn-sm mb-2' href='expenses.php?do=ViewExpense&id=".$rows['id']."&fyear=".$rows['fyear']."' title='عرض' style='width:49px;'><i class='fa fa-eye ms-2'> &nbsp;</i></a>";

              echo "<a class='btn btn-outline-success btn-sm' href='expenses.php?do=EditRealExpense&id=".$rows['id']."&fyear=".$rows['fyear']."' title='تعديل'><i class='fa fa-edit ms-2'>&nbsp;</i></a>";
               
              echo "</tr>";
          }

         }
         ?>
      </div>
  </div>


<?php

    include "includes/footer.php";

} else{

    header("location: index.php");
    exit();
}





?>
