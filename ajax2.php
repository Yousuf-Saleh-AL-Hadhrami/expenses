<?php

require_once './includes/dbconnect.php';

// Check if the 'year' and 'action' parameters are set in the GET request
if (isset($_GET['year']) && $_GET['action'] == 'fetch_bonds') {

    $selectedYear = $_GET['year']; // Get the selected year from the request

    // Prepare the database query to fetch available bonds for the selected year
    $stmt = $pdo->prepare("SELECT * FROM expenses WHERE created_at IS NULL AND is_booked = 0 AND fyear = :fyear");
    $stmt->bindParam(":fyear", $selectedYear);
    $stmt->execute();

    // Fetch the results
    $rows = $stmt->fetchAll();
    $count = $stmt->rowCount();

    // Create the HTML for displaying the available bonds
    ?>
    <h5 class="text-center mb-4 text-dark" style="font-weight: bold;">حجز سندات للسنة المالية: <?= $selectedYear ?></h5>

    <table class="table table-bordered text-center table-striped table-hover">
      <thead class="bg-info text-white">
        <tr>
          <th>السنة المالية</th>
          <th><?= $selectedYear ?></th>
        </tr>
      </thead>
      <tbody>
        <tr style="vertical-align: middle;">
          <th class="bg-light">السندات المتوفرة للحجز</th>
          <td class="fw-bold"><?= $count ?></td>
        </tr>
        <tr>
          <th class="bg-light">رقم السندات</th>
          <td>
            <?php
            if ($count > 0) {
                // Loop through the available bonds and display their IDs
                foreach ($rows as $row) {
                    echo "<span class='badge bg-success mx-1'>" . $row['id'] . "</span>";
                }
            } else {
                echo "<span class='text-muted'>لا توجد سندات متاحة</span>";
            }
            ?>
          </td>
        </tr>
      </tbody>
    </table>
    <?php
    exit; // Stop the script after sending the response
}
?>
