<?php
if(isset($_SESSION['username'])){ ?>

<!-- A grey horizontal navbar that becomes vertical on small screens -->
<nav class="navbar navbar-expand-sm">

  <div class="container">
    <!-- Links -->
    <ul class="navbar-nav">

    <li class="nav-item">
        <a class="nav-link btn btn-info" href="dashboard.php">الرئيسية</a>
    </li>

      <?php
      if($_SESSION['role'] == 1){?>

            <li class="nav-item">
        <a class="nav-link btn btn-info" href="users.php?do=Manage">الموظفين</a>
      </li>

      <?php

      }?>

      <li class="nav-item">
        <a class="nav-link btn btn-info" href="items.php?do=Items">البنود</a>
      </li>

      <li class="nav-item">
        <a class="nav-link btn btn-info" href="beneficiaries.php?do=Beneficiaries">المستفيدون</a>
      </li>

      <li class="nav-item">
        <a class="nav-link btn btn-info" href="bonds.php?do=EmptyBonds">السندات</a>
      </li>

      <li class="nav-item">
        <a class="nav-link btn btn-info" href="expenses.php?do=Expenses">المصروفات</a>
      </li>

      <li class="nav-item">
        <a class="nav-link btn btn-info" href="loans.php">السلف</a>
      </li>

      <!-- <li class="nav-item">
        <a class="nav-link btn btn-info" href="reports.php?do=Search">التقارير</a>
      </li> -->
     
     </ul>
     
  <div class="dropdown"  style="margin-right: 20px;">
  <button class="btn btn-danger dropdown-toggle" type="button" id="dropdownMenuButton1" data-bs-toggle="dropdown" aria-expanded="false">
  <?php echo $_SESSION['fname'] . " " . $_SESSION['tname'] ?>
  </button>
  <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton1">

    <li><a class="dropdown-item" href="users.php?do=EditUser&userid=<?php  echo $_SESSION['username'] ?> ">تعديل البيانات </a></li>
    <li><a class="dropdown-item" href="logout.php">تسجيل الخروج</a></li>
  </ul>
</div>
</div>


</nav>
<?php

 } else {

   header("location : index.php");
   exit();
}

?>