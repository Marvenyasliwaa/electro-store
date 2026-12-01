<?php
$title = "Messages";
include "includes/header.php";

// Only the admin can read the messages sent from the Contact Us page
if (!isAdmin()) {
  echo "<div class='form-box'><h2>Admins only</h2><p>Please <a href='admin.php'>log in as the admin</a> to see the messages.</p></div>";
  include "includes/footer.php";
  exit;
}

// data/messages.txt: one message per line  date|name|email|message
$messages = explode("\n", file_get_contents(MESSAGES_FILE));

$messageCount = 0;
foreach ($messages as $m) {
  if ($m != "") {
    $messageCount++;
  }
}
?>

<div class="form-box">
  <h2><i class="fa fa-envelope-o"></i> Messages (<?php echo $messageCount; ?>)</h2>
  <?php if ($messageCount == 0) { ?>
    <p>No messages yet.</p>
  <?php } else { ?>
    <table class="table table-bordered store-table">
      <thead>
        <tr><th>Date</th><th>Name</th><th>Email</th><th>Message</th></tr>
      </thead>
      <tbody>
        <?php foreach ($messages as $m) {
                if ($m != "") {
                  $p = explode("|", $m); ?>
          <tr>
            <td><?php echo $p[0]; ?></td>
            <td><?php echo $p[1]; ?></td>
            <td><?php echo $p[2]; ?></td>
            <td><?php echo $p[3]; ?></td>
          </tr>
        <?php } } ?>
      </tbody>
    </table>
  <?php } ?>
</div>

<?php include "includes/footer.php"; ?>
