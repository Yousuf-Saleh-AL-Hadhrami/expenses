<?php 
  ob_start();

   session_start();

   if(isset($_SESSION['username']) && isset($_SESSION['expenses'])){

   include "includes/header.php";
   include "includes/navbar.php";
   include "includes/dbconnect.php";
   include "includes/functions.php";

   check_session_timeout("logout.php");

   error_reporting(0);

   $do = isset($_GET['do']) ? $_GET['do'] : 'Manage';


    /*  Start Staffs Manage Page  */

    if($do == 'Manage'){

      if (isset($_SESSION['username']) && $_SESSION['role'] != 1) {

        header('Location: logout.php');

        exit();
    }
         

    $sql =" SELECT * FROM staffs";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $count =$stmt->rowCount();

    // define how many results you want per page
    $results_per_page = 5;

    // get number of rows 
   $number_of_results = $count;

   // determine number of total pages available
   $number_of_pages = ceil($number_of_results/$results_per_page);

     // determine which page number visitor is currently on
     if (! isset($_GET['pid'])){
         $page = 1;
     }else {
     $page = $_GET['pid'] ;
    }

     // determine the sql LIMIT starting number for the results on the displaying page
     $this_page_first_result = ($page-1) * $results_per_page;

     $sql =" SELECT * FROM staffs LIMIT " . $this_page_first_result . ',' . $results_per_page ."  ";
     $stmt = $pdo->prepare($sql);
     $stmt->execute();
     $res = $stmt->fetchAll();
     $count = $stmt->rowCount();

    if($count > 0){ ?>

      <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-primary"><i class="fa-solid fa-users"></i> موظفين القسم</h3>
            <div>
                <i class="fa-solid fa-user text-secondary"></i>
                <span class="fw-bold"><?= $_SESSION['username']; ?></span>
            </div>
        </div>

        <?php 
        if(isset($_SESSION['success'])){
            echo $_SESSION['success'];
            unset($_SESSION['success']);
        }

        if(isset($_SESSION['warning'])){
            echo $_SESSION['warning'];
            unset($_SESSION['warning']);
        }
        ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white fw-bold">
                <i class="fa-solid fa-table me-2"></i>قائمة الموظفين
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-center align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>م</th>
                                <th>الرقم الوظيفي</th>
                                <th>الإسم</th>
                                <th>التحكم</th>
                            </tr>
                        </thead>
                        <tbody>
          <?php

$x = 1;
   
  foreach($res as $r){
    echo "<tr>";
    echo "<td>$x</td>";
    echo "<td>$r[staff_id]</td>";
    echo "<td>$r[fname] $r[sname] $r[lname] $r[tname]</td>";
    echo "<td>";
    echo "<a  class='btn btn-outline-primary btn-sm me-1'  href='users.php?do=EditUser&userid=".$r['staff_id']."'><i class='fa fa-edit ms-2'> &nbsp; </i></a>";
    if($_SESSION['role'] == 1){
    echo "<a class='btn btn-outline-danger btn-sm confirm' href='users.php?do=DeleteUser&userid=".$r['staff_id']."'><i class='fa fa-trash ms-2'>  &nbsp; </i></a>";
    }
    echo "</td>";
    echo"</tr>";

    $x++;
   
  } 

  ?>

                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <a href="users.php?do=AddUser" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-plus"></i> إضافة موظف
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php
} else {
    echo '<div class="container mt-4">';
    echo '<div class="card shadow-sm">';
    echo '<div class="card-body">';
    echo '<div class="alert alert-danger mb-3">لا يوجد مستخدمين</div>';
    echo '<a href="users.php?do=AddUser" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> إضافة موظف</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
}

// display the links to the pages
echo '<div class="container mt-3">';
echo "<ul class='pagination justify-content-center mb-0'>";
echo "<li class='page-item'><a href='users.php?do=Users' class='page-link'>السابق</a></li>"; 
 
 for ($i=1; $i<=$number_of_pages; $i++) { 
  if(isset($_GET['pid']) && $_GET['pid'] == $i){
    $c = 'active';
  }else{
    $c="";
  } 
   
  echo "<li class='page-item $c'><a  class='page-link' href='users.php?do=Manage&pid=".$i."'>".$i."</a></li>";

} 
echo "<li  class='page-item' ><a href='users.php?do=Manage&pid=".($i - 1) ."' class='page-link'>التالي</a></li>";


echo "</ul>";          
echo "</div>";


} elseif($do == 'AddUser'){

  if (isset($_SESSION['username']) && $_SESSION['role'] != 1) {

    header('Location: logout.php');

    exit();
}
  
    
  if($_SERVER['REQUEST_METHOD'] == "POST"){
        
    // check if its integer ang get inval

    $staff_id = clearInput($_POST['staffid']);
    $fname   = clearInput($_POST['fname']);
    $sname   = clearInput($_POST['sname']);
    $lname   = clearInput($_POST['lname']);
    $tname   = clearInput($_POST['tname']);
    $password = clearInput($_POST['password']);
    $role    = clearInput($_POST['role']);

    $hashed_pass = password_hash($password , PASSWORD_BCRYPT);


      // form Validation

      $formErrors = array();
      
      if(empty($staff_id)){

        $formErrors ['staffid']['error1'] ='يجب كتابة  رقم الملف الوظيفي';
      }

      if(! empty($staff_id)){

         $sql = " SELECT staff_id FROM staffs WHERE staff_id = :staffid";
         $stmt = $pdo->prepare($sql);
         $stmt->bindParam(":staffid", $staff_id);
         $stmt->execute();
         $count = $stmt->rowCount();

         if($count > 0){

           $formErrors ['staffid']['error2'] = 'رقم ملف الموظف مسجل مسبقا';
         }
      }

      if(empty($fname)){
        $formErrors ['fname']['error1'] ='يجب كتابة الإسم الأول';
      }

      if(empty($sname)){
        $formErrors ['sname']['error1'] ='يجب كتابة الإسم الثاني';
      }

              
      if(empty($lname)){
        $formErrors ['lname']['error1'] =' يجب كتابة الإسم الثالث ';
      }

      if(empty($tname)){
        $formErrors ['tname']['error1'] ='يجب كتابة القبيلة';
      }



      if($role == "no"){
        $formErrors['role']['error1'] = 'يجب إختيار صلاحية المستخدم';
      }

      if(empty($password)){

        $formErrors ['password']['error1'] ='يجب كتابة كلمة المرور';
      }


    if(empty($formErrors)){

    $lastlogin = "0000-00-00 00:00:00";
    $failedlogin = "0000-00-00 00:00:00";

    try {
      // Prepare the query.
      $query = ' INSERT INTO staffs (staff_id, fname, sname, lname, tname, pass, role_id, last_login, failed_login) VALUES (:staff_id, :fname, :sname, :lname, :tname, :hashed_pass, :role, :last_login, :failed_login)';
      $statement = $pdo->prepare($query);
    
      // Bind the parameters to the query.
      $statement->bindParam(':staff_id', $staff_id, PDO::PARAM_STR);
      $statement->bindParam(':fname', $fname, PDO::PARAM_STR);
      $statement->bindParam(':sname', $sname, PDO::PARAM_STR);
      $statement->bindParam(':lname', $lname, PDO::PARAM_STR);
      $statement->bindParam(':tname', $tname, PDO::PARAM_STR);
      $statement->bindParam(':hashed_pass', $hashed_pass, PDO::PARAM_STR);
      $statement->bindParam(':role', $role, PDO::PARAM_INT);
      $statement->bindParam(':last_login', $last_login, PDO::PARAM_STR);
      $statement->bindParam(':failed_login', $failed_login, PDO::PARAM_INT);
    
      // Execute the query.
      $statement->execute();
    
      // Check if the query was successful.
      if ($statement->rowCount() > 0) {
        // Set a success message in the session variable.
        $_SESSION['success'] = 'تم إضافة بيانات الموظف بنجاح';
    
        // Redirect to the users.php page.
        header('Location: users.php?do=Manage');
        exit();
      }
    } catch (PDOException $e) {
      // Display an error message.
      $_SESSION['warning'] = 'حدث خطأ أثناء إضافة بيانات الموظف';
      header('Location: users.php?do=Manage');
      exit();
    }
    
           
   echo "</div>";

  }
}
  
  ?>

  <div class="container mt-4">
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold">
            <i class="fa-solid fa-user-plus me-2"></i>إضافة بيانات موظف
        </div>
        <div class="card-body">
            <form action="<?php $_SERVER['PHP_SELF']; ?>" method="POST" class="add-users">
    
  <div class="row mb-3">
    <label for="staffid" class="col-sm-2 col-lg-2 col-form-label">الرقم الوظيفي</label>
    <div class="col-sm-10 col-lg-10">
      <input type="text" name="staffid" class="form-control" id="staffid" autocomplete="off" value="<?php old('staffid') ?>">
      <?php if (error('staffid')): ?>
        <div class="text-danger mt-1"><?= error('staffid') ?></div>
      <?php endif; ?>
</div>
</div>

<div class="row mb-3">
<label for="username" class="col-sm-2 col-lg-2 col-form-label">الإسم الأول</label>
<div class="col-sm-10 col-lg-4">
  <input type="text" name="fname" class="form-control"  autocomplete="off" value="<?php old('fname') ?>">
  <?= error('fname') ?>

</div>

<label for="username" class="col-sm-2 col-lg-2 col-form-label">الإسم الثاني</label>
<div class="col-sm-10 col-lg-4">
  <input type="text" name="sname" class="form-control"  autocomplete="off" value="<?php old('sname') ?>">
  <?= error('sname') ?>

</div>
</div>

<div class="row mb-3">

<label for="username" class="col-sm-2 col-lg-2 col-form-label">الإسم الثالث</label>
<div class="col-sm-10 col-lg-4">
  <input type="text" name="lname" class="form-control"  autocomplete="off" value="<?php old('lname') ?>">
  <?= error('lname') ?>
</div>


<label for="username" class="col-sm-2 col-lg-2 col-form-label">القبيلة</label>
<div class="col-sm-10 col-lg-4">
  <input type="text" name="tname" class="form-control"  autocomplete="off" value="<?php old('tname') ?>">
  <?= error('tname') ?>
</div>

</div>


<div class="row mb-3">
<label for="role" class="col-sm-2 col-lg-2 col-form-label">الصلاحية</label>
<div class="col-lg-10">
  <select name="role" class="form-select">
  <option value="no"><----------------------------------></option>
 <?php
$sql = " SELECT * FROM roles";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$res = $stmt->fetchAll();

foreach($res as $r){

  echo "<option value='$r[role_id]'> $r[role_name]</option>";

}

?>
  </select>
  <?= error('role') ?>

</div>
</div>

<div class="row mb-3">
<label for="password" class="col-sm-2 col-lg-2 col-form-label">كلمة المرور</label>
<div class="col-sm-10 col-lg-10">
  <input type="password" name="password" class="form-control" autocomplete="new-password" placeholder="يجب إنشاء كلمة مرور للموظف" />
  <?= error('password') ?>

</div>
</div>

<div class="row mb-1">
    <label for="" class="form-label col-lg-11"></label>
        <div class="col-lg-1" >
          <input type="submit" name="save" class="btn btn-primary" value="حفظ">
        </div>
    </div>

</form>
</div>
<?php

      
} elseif($do == 'EditUser'){

  if (! isset($_SESSION['username'])) {

    header('Location: logout.php');

    exit();
}

 
if($_SERVER['REQUEST_METHOD'] == 'POST') {

  $staff_id = clearInput($_POST['userid']);
  $fname   = clearInput($_POST['fname']);
  $sname   = clearInput($_POST['sname']);
  $lname   = clearInput($_POST['lname']);
  $tname   = clearInput($_POST['tname']);

  $password = clearInput($_POST['new-password']);
  $old_password = clearInput($_POST['old-password']);
  $role    = clearInput($_POST['role']);

  $hashed_pass = ! empty($password) ? password_hash($password , PASSWORD_BCRYPT) : $old_password;

        // form Validation

        $formErrors = array();
        
        if(empty($fname)){
          $formErrors ['fname']['error1'] ='يجب كتابة الإسم الأول';
        }

        if(empty($sname)){
          $formErrors ['sname']['error1'] ='يجب كتابة الإسم الثاني';
        }

                
        if(empty($lname)){
          $formErrors ['lname']['error1'] ='يجب كتابة الإسم الثالث ';
        }

        
        if(empty($tname)){
          $formErrors ['tname']['error1'] ='يجب كتابة القبيلة';
        }


        if($role == "no"){
          $formErrors['role']['error1'] = 'يجب إختيار صلاحية المستخدم';
        }


    if(empty($formErrors)){

      try {
        // Prepare the query.

      if($_SESSION['role'] == 1){

        $query = " UPDATE staffs SET fname = :fname,
                                     sname = :sname ,
                                     lname= :lname,
                                     tname = :tname,
                                     pass= :hashed_pass,
                                     role_id =:role_id
                                    WHERE staff_id = :staff_id ";

        $statement = $pdo->prepare($query);
      
        // Bind the parameters to the query.
        $statement->bindParam(':fname', $fname, PDO::PARAM_STR);
        $statement->bindParam(':sname', $sname, PDO::PARAM_STR);
        $statement->bindParam(':lname', $lname, PDO::PARAM_STR);
        $statement->bindParam(':tname', $tname, PDO::PARAM_STR);
        $statement->bindParam(':hashed_pass', $hashed_pass, PDO::PARAM_STR);
        $statement->bindParam(':role_id', $role, PDO::PARAM_INT);
        $statement->bindParam(':staff_id', $staff_id);
      
        // Execute the query.
        $statement->execute();
      
        // Check if the query was successful.
        if ($statement->rowCount() > 0) {
          // Set a success message in the session variable.
          $_SESSION['success'] = 'تم تعديل بيانات الموظف بنجاح';
      
          // Redirect to the users.php page.
          header('Location: users.php?do=Manage');
          exit();
        } else {
          // Set a warning message in the session variable.
          $_SESSION['warning'] = 'لم يتم تعديل بيانات الموظف';
      
          // Redirect to the users.php page.
          header('Location: users.php?do=Manage');
          exit();

      }
      } else {
  
          $query = " UPDATE staffs SET fname = :fname,
                                       sname = :sname ,
                                       lname= :lname,
                                       tname = :tname,
                                       pass= :hashed_pass
                                      WHERE staff_id = :staff_id ";
  
          $statement = $pdo->prepare($query);
        
          // Bind the parameters to the query.
          $statement->bindParam(':fname', $fname, PDO::PARAM_STR);
          $statement->bindParam(':sname', $sname, PDO::PARAM_STR);
          $statement->bindParam(':lname', $lname, PDO::PARAM_STR);
          $statement->bindParam(':tname', $tname, PDO::PARAM_STR);
          $statement->bindParam(':hashed_pass', $hashed_pass, PDO::PARAM_STR);
          $statement->bindParam(':staff_id', $staff_id);
        
          // Execute the query.
          $statement->execute();
        
          // Check if the query was successful.
          if ($statement->rowCount() > 0) {
            // Set a success message in the session variable.
            $_SESSION['success'] = '<p class="alert alert-success">تم تعديل بيانات الموظف</p>';
        
            // Redirect to the users.php page.
            header('Location: Dashboard.php');
            exit;
          } else {
  
              // Set a success message in the session variable.
              $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم تعديل بيانات الموظف</p>';
        
              // Redirect to the users.php page.
              header('Location: Dashboard.php');
              exit;
  
        }

      }
    
      
      } catch (PDOException $e) {
        // Display an error message.
        echo $e->getMessage();
      }
    }
  }

  $staff_id = isset($_GET['userid']) ? intval($_GET['userid']) : 0;

  if($staff_id <= 0){

     // Handle invalid or missing ID
     echo "<div class='container mt-3'>";
     echo "<div class='alert alert-danger'>رقم الموظف غير موجود</div>";
     echo "<div class='alert alert-info'>سيتم تحويلك لصفحة الموظفين</div>";
     echo "</div>";
 
     header("refresh:3; url=users.php?do=Manage");
     exit;

  }

  $stmt = $pdo->prepare(" SELECT * FROM staffs INNER JOIN roles ON roles.role_id = staffs.role_id WHERE staffs.staff_id = ?");
  $stmt->bindParam(1 , $staff_id);
  $stmt->execute();
  $count = $stmt->rowCount();

  if($count == 0){

    echo "<div class ='container mt-3'>";
    echo "<div class='alert alert-danger'>لا توجد بيانات موظف بهذا الرقم : " . $staff_id . "</div>";
    echo "<div class='alert alert-info'>سيتم تحويلك لصفحة الموظفين</div>";
    echo "</div>";

    header("refresh:3; url=users.php?do=Manage");
    exit;
  }    

  $result = $stmt->fetch();

?>
         
<div class="container mt-4">
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold">
            <i class="fa-solid fa-user-edit me-2"></i>تعديل بيانات موظف
        </div>
        <div class="card-body">
            <form action="<?php $_SERVER['PHP_SELF']; ?>" method="POST" class="edit-users">
            <div class="row mb-3">
                <label for="staffid" class="col-sm-2 col-lg-2 col-form-label">الرقم الوظيفي</label>
<div class="col-sm-10 col-lg-10">
  <input type="text" name="userid" class="form-control" value="<?php echo $result['staff_id'] ?>" readonly />
  <?php error('userid') ?>
</div>
</div>

<div class="row mb-3">
<label for="username" class="col-sm-2 col-lg-2 col-form-label">الإسم الأول</label>
<div class="col-sm-10 col-lg-4">
  <input type="text" name="fname" class="form-control"  value="<?php old('fname' ,  $result['fname'])?>" autocomplete="off">
  <?php error('fname') ?>

</div>

<label for="username" class="col-sm-2 col-lg-2 col-form-label">الإسم الثاني</label>
<div class="col-sm-10 col-lg-4">
  <input type="text" name="sname" class="form-control"  value="<?php old('sname' , $result['sname']) ?>" autocomplete="off">
  <?php error('sname') ?>
</div>
</div>

<div class="row mb-3">
<label for="username" class="col-sm-2 col-lg-2 col-form-label">الإسم الثالث</label>
<div class="col-sm-10 col-lg-4">
  <input type="text" name="lname" class="form-control"  value="<?php old('lname', $result['lname']) ?>" autocomplete="off">
  <?php error('lname') ?>
</div>

<label for="username" class="col-sm-2 col-lg-2 col-form-label">القبيلة</label>
<div class="col-sm-10 col-lg-4">
  <input type="text" name="tname" class="form-control" value="<?php old('tname', $result['tname'])?>"  autocomplete="off">
  <?php error('tname') ?>

</div>
</div>

<?php

if ($_SESSION['role'] == 1){ ?>
<div class="row mb-3">
<label for="role" class="col-sm-2 col-lg-2 col-form-label">الصلاحية</label>
<div class="col-lg-10">
  <select name="role" class="form-select">
 <?php
$sql = " SELECT * FROM roles";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll();

foreach($rows as $row){

  echo "<option value='$row[role_id]'";
  if($row['role_id'] == $result['role_id']){ echo "selected"; }
  echo "> $row[role_name]</option>";

}
?>
  </select>
  <?php error('role') ?>

</div>
</div>
<?php
}
?>

<div class="row mb-3">
<label for="password" class="col-sm-2 col-lg-2 col-form-label">كلمة المرور</label>
<div class="col-sm-10 col-lg-10">
  <input type="hidden"   name="old-password" class="form-control" value="<?php echo $result['pass']; ?>" autocomplete="off" placeholder="يترك فارغ في حال عدم الرغبة في تغيير كلمة المرور"   />
  <input type="password" name="new-password" class="form-control" autocomplete="off" placeholder="يترك فارغ في حال عدم الرغبة في تغيير كلمة المرور"   />
</div>
</div>

<div class="row mb-1">
    <div class="text-start mt-3">
        <button type="submit" name="save" class="btn btn-primary">
            <i class="fa-solid fa-save me-1"></i> حفظ
        </button>
    </div>
</form>
            </div>
        </div>
    </div>
</div> 
<?php

  }elseif($do == 'DeleteUser'){

    if (isset($_SESSION['username']) && $_SESSION['role'] != 1) {

      header('Location: logout.php');

      exit();
  }

    $staff_id = isset($_GET['userid']) ? intval($_GET['userid']) : 0;

    if($staff_id <= 0){

       // Handle invalid or missing ID
     echo "<div class='container mt-3'>";
     echo "<div class='alert alert-danger'>رقم الموظف غير موجود</div>";
     echo "<div class='alert alert-info'>سيتم تحويلك لصفحة الموظفين</div>";
     echo "</div>";
 
     header("refresh:3; url=users.php?do=Manage");
     exit;

    }
  
    $stmt = $pdo->prepare(" SELECT * FROM staffs WHERE staff_id = ?");
    $stmt->bindParam(1 , $staff_id);
    $stmt->execute();
    $count = $stmt->rowCount();
  
    if($count == 0){
  
      echo "<div class ='container mt-3'>";
      echo "<div class='alert alert-danger'>لا توجد بيانات موظف بهذا الرقم " . $staff_id . "</div>";
      echo "<div class='alert alert-info'>سيتم تحويلك لصفحة الموظفين</div>";
      echo "</div>";
  
      header("refresh:3; url=users.php?do=Manage");
      exit;
      
    } else {

      try{

      $sql = " DELETE FROM staffs WHERE staff_id = :staff_id";
      $stmt = $pdo->prepare($sql);
      $stmt->bindParam(":staff_id", $staff_id);
      $stmt->execute();
      $count = $stmt->rowCount();

    if($count > 0){

      $_SESSION['success'] = 'تم حذف بيانات الموظف بنجاح';
        
      header('Location: users.php?do=Manage');
      exit();
    } else {
      $_SESSION['warning'] = 'لم يتم حذف بيانات الموظف';
  
      header('Location: users.php?do=Manage');
      exit();

      }
    } catch(PDOException $e){

        echo $e->getMessage();
    }
  }
} 

include  "includes/footer.php";
} 

else{
  header("location: index.php");
}

ob_end_flush();

?>


