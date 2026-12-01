<?php
$title = "Checkout";
include "includes/header.php";

// The cart comes as text from the hidden field, e.g. "mbair:2,sony:1"
$cartText = $_POST["items"] ?? "";

// Rebuild the cart on the server: the prices are taken from $products (not from the browser)
$lines = [];        // one entry per product: name, price, quantity, subtotal
$itemCount = 0;     // number of products in the cart
$subtotal = 0;
if ($cartText != "") {
  $parts = explode(",", $cartText);            // "mbair:2,sony:1"  ->  ["mbair:2", "sony:1"]
  foreach ($parts as $part) {
    $pair = explode(":", $part);               // "mbair:2"  ->  ["mbair", "2"]
    $id = $pair[0];
    $qty = $pair[1] ?? 0;
    $p = $products[$id] ?? null;
    if ($p !== null && onlyDigits($qty) && $qty > 0) {    // the quantity must be a number
      $lines[] = ["name" => $p["name"], "price" => $p["price"], "qty" => $qty, "sum" => $p["price"] * $qty];
      $subtotal += $p["price"] * $qty;         // += assignment operator (Lecture 9)
      $itemCount++;                            // ++ increment operator (Lecture 9)
    }
  }
}

// Discount when the subtotal reaches DISCOUNT_LIMIT (same rule as the cart)
$discount = ($subtotal >= DISCOUNT_LIMIT) ? $subtotal * DISCOUNT_RATE : 0;    // ternary ?: (Lecture 9)
$total = $subtotal - $discount;

// Short text of the items for the orders file, e.g. "MacBook Air M2 x2, Sony WH-1000XM4 x1"
$items = "";
foreach ($lines as $l) {
  if ($items != "") {
    $items .= ", ";                            // .= concatenation assignment (Lecture 9)
  }
  $items .= $l["name"] . " x" . $l["qty"];
}

// Print the items table with subtotal, discount and total
function orderTable() {
  global $lines, $subtotal, $discount, $total;   // global keyword (Lecture 7): use the variables from outside the function
  echo "<table class='table table-bordered store-table'>";
  echo "<tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr>";
  foreach ($lines as $l) {
    echo "<tr><td>" . $l["name"] . "</td><td>" . CURRENCY . $l["price"] . "</td><td>" . $l["qty"] . "</td><td>" . CURRENCY . $l["sum"] . "</td></tr>";
  }
  if ($discount > 0) {
    echo "<tr><td colspan='3'>Subtotal</td><td>" . CURRENCY . $subtotal . "</td></tr>";
    echo "<tr><td colspan='3' style='color:green;'>Discount (" . DISCOUNT_RATE * 100 . "%)</td><td style='color:green;'>&minus; " . CURRENCY . $discount . "</td></tr>";
  }
  echo "<tr><th colspan='3'>Total</th><th>" . CURRENCY . $total . "</th></tr>";
  echo "</table>";
}

$errors = "";          // error messages as <li> items (empty = no errors)
$orderSaved = false;

// Step 2: the delivery form was submitted
$name = $_POST["fullname"] ?? null;
if ($name !== null) {
  $name    = forFile($name);
  $phone   = forFile($_POST["phone"] ?? "");
  $city    = forFile($_POST["city"] ?? "");
  $address = forFile($_POST["address"] ?? "");
  $payment = forFile($_POST["payment"] ?? "");

  // Server-side validation (strlen: Lecture 8)
  if ($name == "") {
    $errors .= "<li>Please enter your full name.</li>";
  }
  if (strlen($phone) < 10) {
    $errors .= "<li>Please enter a valid phone number.</li>";
  }
  if ($address == "") {
    $errors .= "<li>Please enter your address.</li>";
  }

  // Visa / MasterCard: check the card details
  // The full card number and the CVV are NEVER saved: only the card type and the last 4 digits
  if ($payment == "Visa" || $payment == "MasterCard") {
    $holder = forFile($_POST["card_name"] ?? "");
    $number = str_replace(" ", "", $_POST["card_number"] ?? "");   // remove the spaces: "4111 1111 ..." -> "4111111..."
    $expiry = $_POST["card_expiry"] ?? "";                          // from <input type="month">: "2027-05"
    $cvv    = $_POST["card_cvv"] ?? "";

    if ($holder == "") {
      $errors .= "<li>Please enter the name on the card.</li>";
    }
    if (strlen($number) != 16 || !onlyDigits($number)) {
      $errors .= "<li>The card number must be 16 digits.</li>";
    } elseif ($payment == "Visa" && substr($number, 0, 1) != "4") {           // substr (Lecture 8): first digit
      $errors .= "<li>A Visa card number starts with 4.</li>";
    } elseif ($payment == "MasterCard" && substr($number, 0, 1) != "5") {
      $errors .= "<li>A MasterCard number starts with 5.</li>";
    }
    if ($expiry == "" || $expiry < date("Y-m")) {                    // "2025-01" < "2026-11": the card has expired
      $errors .= "<li>Please enter a valid expiry date (the card must not be expired).</li>";
    }
    if (strlen($cvv) != 3 || !onlyDigits($cvv)) {
      $errors .= "<li>The CVV must be 3 digits.</li>";
    }

    // What we save and show: e.g. "Visa **** 1111"
    $payment = $payment . " **** " . substr($number, -4);            // substr with -4 = the last 4 characters
  }

  // No errors: save the order as one line in data/orders.txt
  if ($errors == "") {
    $line = date("Y-m-d H:i") . "|$name|$phone|$city|$address|$payment|$items|$total\n";   // variables inside double quotes (Lecture 8)
    file_put_contents(ORDERS_FILE, $line, FILE_APPEND);
    $orderSaved = true;
  }
}
?>

<div class="form-box">

<?php if ($orderSaved) { ?>
  <!-- Step 3: confirmation -->
  <h2 style="color:green;">Thank you, <?php echo $name; ?>!</h2>
  <p>Your order has been received and will be delivered to <b><?php echo $city; ?></b>.</p>
  <?php orderTable(); ?>
  <p><b>Payment:</b> <?php echo $payment; ?></p>
  <a href="index.php" class="btn btn-primary">Continue shopping</a>
  <!-- The order is placed: empty the saved cart (the cookie) and the number on the bag icon -->
  <script>
    document.cookie = "cart=; max-age=0; path=/";
    document.getElementById("cart-count").innerHTML = 0;
  </script>

<?php } elseif ($itemCount == 0) { ?>
  <!-- Opened without a cart -->
  <h2>Checkout</h2>
  <p>Your cart is empty.</p>
  <a href="index.php" class="btn btn-primary">Go shopping</a>

<?php } else { ?>
  <!-- Step 1: show the cart and the delivery form -->
  <h2>Checkout</h2>
  <?php orderTable(); ?>

  <?php
  // Show validation errors (if any)
  if ($errors != "") {
    print "<ul style='color:red;'>$errors</ul>";
  }
  ?>

  <form action="checkout.php" method="post">
    <!-- keep the cart while the user fills the form -->
    <input type="hidden" name="items" value="<?php echo clean($cartText); ?>">

    <fieldset>
      <legend>Delivery information</legend>

      <label for="fullname">Full name:</label>
      <input type="text" class="field" id="fullname" name="fullname" placeholder="Enter your name">

      <label for="phone">Phone:</label>
      <input type="tel" class="field" id="phone" name="phone" placeholder="0750 000 0000">

      <label for="city">City:</label>
      <select class="field" id="city" name="city">
        <option value="Erbil" selected>Erbil</option>
        <option value="Duhok">Duhok</option>
        <option value="Sulaymaniyah">Sulaymaniyah</option>
        <option value="Baghdad">Baghdad</option>
      </select>

      <label for="address">Address:</label>
      <textarea class="field" id="address" name="address" rows="3"></textarea>
    </fieldset>

    <fieldset>
      <legend>Payment</legend>
      <?php $chosen = $_POST["payment"] ?? "Cash on delivery"; ?>
      <input type="radio" id="cash" name="payment" value="Cash on delivery" <?php echo ($chosen == "Cash on delivery") ? "checked" : ""; ?> onchange="showCardForm()">
      <label for="cash" class="inline"><i class="fa fa-money fa-fw"></i> Cash on delivery</label><br>
      <input type="radio" id="visa" name="payment" value="Visa" <?php echo ($chosen == "Visa") ? "checked" : ""; ?> onchange="showCardForm()">
      <label for="visa" class="inline"><i class="fa fa-cc-visa fa-fw card-visa"></i> Visa</label><br>
      <input type="radio" id="mastercard" name="payment" value="MasterCard" <?php echo ($chosen == "MasterCard") ? "checked" : ""; ?> onchange="showCardForm()">
      <label for="mastercard" class="inline"><i class="fa fa-cc-mastercard fa-fw card-master"></i> MasterCard</label>

      <!-- Card details: shown only when Visa or MasterCard is chosen -->
      <div id="card-form" style="display:none;">
        <label for="card_name">Name on card:</label>
        <input type="text" class="field" id="card_name" name="card_name" placeholder="As written on the card">

        <label for="card_number">Card number:</label>
        <input type="text" class="field" id="card_number" name="card_number" maxlength="19" placeholder="1234 5678 9012 3456">

        <div class="row">
          <div class="col-xs-6">
            <label for="card_expiry">Expiry date:</label>
            <input type="month" class="field" id="card_expiry" name="card_expiry">
          </div>
          <div class="col-xs-6">
            <label for="card_cvv">CVV:</label>
            <input type="password" class="field" id="card_cvv" name="card_cvv" maxlength="3" placeholder="123">
          </div>
        </div>
        <p class="card-note"><i class="fa fa-lock"></i> Your card number and CVV are not saved.</p>
      </div>
    </fieldset>

    <br>
    <input type="submit" value="Place order" class="btn btn-primary">
  </form>
<?php } ?>

</div>

<!-- Show the card fields only for Visa / MasterCard (if / else + style.display) -->
<script>
  function showCardForm() {
    let visa = document.getElementById("visa");
    let master = document.getElementById("mastercard");
    if (visa == null) {
      return;                       // the form is not on the page (confirmation page)
    }
    if (visa.checked || master.checked) {
      document.getElementById("card-form").style.display = "block";
    } else {
      document.getElementById("card-form").style.display = "none";
    }
  }
  showCardForm();
</script>

<?php include "includes/footer.php"; ?>
