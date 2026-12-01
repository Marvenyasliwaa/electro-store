<?php
$title = "Contact Us";
$active = "contact";
include "includes/header.php";

$errors = "";          // error messages as <li> items (empty = no errors)
$sent = false;

// The contact form was submitted with the POST method (?? : null when the form was not sent)
$name = $_POST["name"] ?? null;
if ($name !== null) {
  $name    = forFile($name);
  $email   = forFile($_POST["email"] ?? "");
  $message = forFile($_POST["message"] ?? "");     // forFile also turns new lines into spaces

  // Server-side validation
  if ($name == "") {
    $errors .= "<li>Please enter your name.</li>";
  }
  if (!validEmail($email)) {
    $errors .= "<li>Please enter a valid email.</li>";
  }
  if (str_word_count($message) < 3) {               // str_word_count (Lecture 8): at least 3 words
    $errors .= "<li>Please write a message of at least 3 words.</li>";
  }

  // Save the message as one line in data/messages.txt
  if ($errors == "") {
    $line = date("Y-m-d H:i") . "|$name|$email|$message\n";
    file_put_contents(MESSAGES_FILE, $line, FILE_APPEND);
    $sent = true;
  }
}
?>

<div class="row">

  <!-- Contact information -->
  <div class="col-md-5">
    <div class="form-box">
      <h2><b>Contact Us</b></h2>
      <p>Have a question about a product or your order? We are happy to help.</p>

      <table class="table store-table contact-table">
        <tr>
          <td><i class="fa fa-map-marker fa-fw"></i></td>
          <td><b>Address</b><br>100m Street, Erbil, Kurdistan Region, Iraq</td>
        </tr>
        <tr>
          <td><i class="fa fa-phone fa-fw"></i></td>
          <td><b>Phone</b><br><a href="tel:+9647500000000">+964 750 000 0000</a></td>
        </tr>
        <tr>
          <td><i class="fa fa-envelope-o fa-fw"></i></td>
          <td><b>Email</b><br><a href="mailto:info@electrostore.example">info@electrostore.example</a></td>
        </tr>
        <tr>
          <td><i class="fa fa-clock-o fa-fw"></i></td>
          <td><b>Opening hours</b><br>Every day, 9:00 AM &ndash; 10:00 PM</td>
        </tr>
      </table>

      <h3><b>Follow us</b></h3>
      <a href="https://www.facebook.com/" target="_blank" title="Facebook" class="social facebook"><i class="fa fa-facebook-square"></i></a>
      <a href="https://www.instagram.com/" target="_blank" title="Instagram" class="social instagram"><i class="fa fa-instagram"></i></a>
    </div>
  </div>

  <!-- Contact form -->
  <div class="col-md-7">
    <div class="form-box">
    <?php if ($sent) { ?>
      <h2 style="color:green;"><b>Thank you, <?php echo $name; ?>!</b></h2>
      <p>Your message has been sent. We will reply to <b><?php echo $email; ?></b> as soon as possible.</p>
      <a href="index.php" class="btn btn-primary">Back to the store</a>
    <?php } else { ?>
      <h2><b>Send us a message</b></h2>

      <?php
      if ($errors != "") {
        print "<ul style='color:red;'>$errors</ul>";
      }
      ?>

      <form action="contact.php" method="post">
        <label for="name">Your name:</label>
        <input type="text" class="field" id="name" name="name" placeholder="Enter your name">

        <label for="email">Your email:</label>
        <input type="email" class="field" id="email" name="email" placeholder="Enter your email">

        <label for="message">Message:</label>
        <textarea class="field" id="message" name="message" rows="6" placeholder="Write your message..."></textarea>

        <br><br>
        <button type="submit" class="btn btn-cart"><i class="fa fa-paper-plane"></i> Send message</button>
      </form>
    <?php } ?>
    </div>
  </div>

</div>

<?php include "includes/footer.php"; ?>
