<?php
$title = "Orders";
include "includes/header.php";

// Only the admin can see the orders and the customers' phone numbers
if (!isAdmin()) {
  echo "<div class='form-box'><h2>Admins only</h2><p>Please <a href='admin.php'>log in as the admin</a> to see the orders.</p></div>";
  include "includes/footer.php";
  exit;
}

// Read a data file and split it into lines (explode: Lecture 8). The last line is empty, so it is skipped later.
$orders   = explode("\n", file_get_contents(ORDERS_FILE));

// Count the orders and add up the sales
$orderCount = 0;
$sales = 0;
foreach ($orders as $o) {
  if ($o != "") {
    $parts = explode("|", $o);          // one order: date|name|phone|city|address|payment|items|total
    $sales += $parts[7];                // PHP turns the text "1843.2" into a number by itself (Lecture 7)
    $orderCount++;
  }
}

?>

<div class="form-box">
  <h2>Store Orders</h2>
  <p>Orders: <b><?php echo $orderCount; ?></b> &ndash;
     Total sales: <b><?php echo CURRENCY . $sales; ?></b></p>

  <?php if ($orderCount == 0) { ?>
    <p>No orders yet.</p>
  <?php } else { ?>
    <table class="table table-bordered store-table">
      <thead>
        <tr><th>Date</th><th>Customer</th><th>Phone</th><th>City</th><th>Items</th><th>Total</th><th>Payment</th></tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o) {
                if ($o != "") {
                  $p = explode("|", $o); ?>
          <tr>
            <td><?php echo $p[0]; ?></td>
            <td><?php echo $p[1]; ?></td>
            <td><?php echo $p[2]; ?></td>
            <td><?php echo $p[3]; ?></td>
            <td><?php echo $p[6]; ?></td>
            <td><?php echo CURRENCY . $p[7]; ?></td>
            <td><?php echo $p[5]; ?></td>
          </tr>
        <?php } } ?>
      </tbody>
    </table>
  <?php } ?>
</div>

<?php include "includes/footer.php"; ?>
