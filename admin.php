<?php
/* ==========================================================
   Admin panel: only the admin can add, edit and delete products.
   The products are saved in data/products.json.
   ========================================================== */
session_start();
include_once "includes/products.php";

$loginError = "";

// ---------- Log out ----------
if (($_GET["logout"] ?? "") == "1") {
  $_SESSION = [];
  session_destroy();
  header("Location: index.php");
  exit;
}

// ---------- Log in ----------
// The password is saved encrypted (password_hash) in data/admin.txt and checked with password_verify
if (($_POST["action"] ?? "") == "login") {
  $user = $_POST["username"] ?? "";
  $pass = $_POST["password"] ?? "";
  $hash = file_get_contents(ADMIN_FILE);
  if ($user == ADMIN_USER && password_verify($pass, $hash)) {
    session_regenerate_id(true);                      // new session id after logging in (safer)
    $_SESSION["admin"] = true;
    $_SESSION["token"] = bin2hex(random_bytes(16));   // secret number sent with every admin form
    header("Location: admin.php");
    exit;
  }
  $loginError = "Wrong username or password.";
}

// ---------- Admin actions (add / edit / delete / password / download) ----------
$errors = "";                         // error messages as <li> items
$action = $_POST["action"] ?? "";

if (isAdmin()) {
  // Download the products as a sheet (CSV opens in Excel) or as the JSON file
  $download = $_GET["download"] ?? "";
  if ($download == "json") {
    header("Content-Type: application/json");
    header("Content-Disposition: attachment; filename=products.json");
    readfile(PRODUCTS_FILE);
    exit;
  }
  if ($download == "csv") {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=products.csv");
    $out = fopen("php://output", "w");
    fputcsv($out, ["id", "name", "category", "price", "old price", "discount %", "rating", "image", "description"]);
    foreach ($products as $id => $p) {
      $old = $p["old"] ?? 0;
      $percent = $old > 0 ? round(($old - $p["price"]) / $old * 100) : 0;
      fputcsv($out, [$id, html_entity_decode($p["name"], ENT_QUOTES), $p["cat"], $p["price"], $old, $percent, $p["rating"], $p["img"],
                     html_entity_decode($p["desc"] ?? "", ENT_QUOTES)]);
    }
    fclose($out);
    exit;
  }

  // Every admin form sends the secret token, so other websites cannot send forms in the admin's name
  if ($action != "" && ($_POST["token"] ?? "") !== $_SESSION["token"]) {
    $errors .= "<li>The form has expired, please try again.</li>";
    $action = "";
  }

  // ----- Add a new product -----
  if ($action == "add") {
    $name   = clean($_POST["name"] ?? "");
    $cat    = $_POST["cat"] ?? "";
    $price  = $_POST["price"] ?? "";
    $off    = $_POST["discount"] ?? "0";
    $rating = $_POST["rating"] ?? "5";
    $desc   = str_replace("\n", "<br>", str_replace("\r", "", clean($_POST["desc"] ?? "")));
    $photo  = $_FILES["photo"] ?? null;

    if ($name == "") {
      $errors .= "<li>Please enter the product name.</li>";
    }
    if (($categories[$cat] ?? null) === null) {
      $errors .= "<li>Please choose a category.</li>";
    }
    if (!onlyDigits($price) || $price < 1) {
      $errors .= "<li>The price must be a whole number (for example 250).</li>";
    }
    if ($off == "") {
      $off = "0";
    }
    if (!onlyDigits($off) || $off > 90) {
      $errors .= "<li>The discount must be a number from 0 to 90.</li>";
    }
    if (!onlyDigits($rating) || $rating < 1 || $rating > 5) {
      $rating = 5;
    }

    // The photo: must be a real image (jpg, png, webp or gif) and not bigger than 5 MB
    $ext = "";
    if ($photo === null || $photo["error"] != UPLOAD_ERR_OK) {
      $errors .= "<li>Please choose a photo for the product.</li>";
    } else {
      $ext = strtolower(pathinfo($photo["name"], PATHINFO_EXTENSION));
      if ($ext == "jpeg") {
        $ext = "jpg";
      }
      if (strpos(" jpg png webp gif ", " $ext ") === false || getimagesize($photo["tmp_name"]) === false) {
        $errors .= "<li>The photo must be a JPG, PNG, WEBP or GIF image.</li>";
      } elseif ($photo["size"] > 5 * 1024 * 1024) {
        $errors .= "<li>The photo is too big (5 MB maximum).</li>";
      }
    }

    if ($errors == "") {
      // Product id from the name: small letters and digits only, e.g. "Xiaomi Redmi 13" -> "xiaomiredmi13"
      $base = "";
      $lower = strtolower(html_entity_decode($name, ENT_QUOTES));
      for ($i = 0; $i < strlen($lower) && strlen($base) < 20; $i++) {
        $ch = substr($lower, $i, 1);
        if (strpos("abcdefghijklmnopqrstuvwxyz0123456789", $ch) !== false) {
          $base .= $ch;
        }
      }
      if ($base == "" || strpos("0123456789", substr($base, 0, 1)) !== false) {
        $base = "item" . $base;                         // the id must start with a letter
      }
      $id = $base;
      $n = 2;
      while (($products[$id] ?? null) !== null) {       // the id must be new
        $id = $base . $n;
        $n++;
      }

      $img = "images/products/" . $id . "." . $ext;
      if (move_uploaded_file($photo["tmp_name"], __DIR__ . "/" . $img)) {
        $product = ["name" => $name, "price" => (int) $price, "rating" => (int) $rating, "cat" => $cat, "img" => $img,
                    "desc" => $desc, "specs" => []];
        if ($off > 0) {
          $product["old"] = (int) $price;                                  // price before discount
          $product["price"] = (int) round($price * (100 - $off) / 100);    // price after discount
        }
        $products[$id] = $product;
        if (saveProducts($products)) {
          $_SESSION["msg"] = "\"$name\" was added to the store.";
          header("Location: admin.php");
          exit;
        }
        $errors .= "<li>Could not save data/products.json.</li>";
      } else {
        $errors .= "<li>Could not save the photo in images/products.</li>";
      }
    }
  }

  // ----- Edit the price and the discount of a product -----
  if ($action == "edit") {
    $id    = $_POST["id"] ?? "";
    $price = $_POST["price"] ?? "";
    $off   = $_POST["discount"] ?? "0";
    if ($off == "") {
      $off = "0";
    }
    if (($products[$id] ?? null) === null) {
      $errors .= "<li>This product does not exist.</li>";
    } elseif (!onlyDigits($price) || $price < 1) {
      $errors .= "<li>The price must be a whole number (for example 250).</li>";
    } elseif (!onlyDigits($off) || $off > 90) {
      $errors .= "<li>The discount must be a number from 0 to 90.</li>";
    } else {
      if ($off > 0) {
        $products[$id]["old"] = (int) $price;
        $products[$id]["price"] = (int) round($price * (100 - $off) / 100);
      } else {
        $products[$id]["price"] = (int) $price;
        unset($products[$id]["old"]);                 // no discount: remove the old price
      }
      saveProducts($products);
      $_SESSION["msg"] = "\"" . $products[$id]["name"] . "\" was updated.";
      header("Location: admin.php#row-" . $id);
      exit;
    }
  }

  // ----- Delete a product -----
  if ($action == "delete") {
    $id = $_POST["id"] ?? "";
    if (($products[$id] ?? null) !== null) {
      $name = $products[$id]["name"];
      unset($products[$id]);
      saveProducts($products);
      $_SESSION["msg"] = "\"$name\" was deleted.";
    }
    header("Location: admin.php");
    exit;
  }

  // ----- Change the admin password -----
  if ($action == "password") {
    $old = $_POST["old_password"] ?? "";
    $new = $_POST["new_password"] ?? "";
    if (!password_verify($old, file_get_contents(ADMIN_FILE))) {
      $errors .= "<li>The current password is wrong.</li>";
    } elseif (strlen($new) < 6) {
      $errors .= "<li>The new password must be at least 6 characters.</li>";
    } else {
      file_put_contents(ADMIN_FILE, password_hash($new, PASSWORD_DEFAULT));
      $_SESSION["msg"] = "The admin password was changed.";
      header("Location: admin.php");
      exit;
    }
  }
}

$message = $_SESSION["msg"] ?? "";        // message from the last action (shown once)
unset($_SESSION["msg"]);

$title = "Admin";
include "includes/header.php";
?>

<?php if (!isAdmin()) { ?>

  <!-- ================= LOGIN ================= -->
  <div class="form-box admin-login">
    <h2><i class="fa fa-lock"></i> Admin Login</h2>
    <p>Only the store admin can add, edit and delete products.</p>
    <?php if ($loginError != "") { ?>
      <ul style="color:red;"><li><?php echo $loginError; ?></li></ul>
    <?php } ?>
    <form action="admin.php" method="post">
      <input type="hidden" name="action" value="login">
      <label for="username">Username:</label>
      <input type="text" class="field" id="username" name="username" required>
      <label for="password">Password:</label>
      <input type="password" class="field" id="password" name="password" required>
      <br>
      <input type="submit" class="btn btn-primary" value="Log in">
    </form>
  </div>

<?php } else { ?>

  <!-- ================= ADMIN PANEL ================= -->
  <div class="form-box">
    <h2 class="clearfix">
      <i class="fa fa-cog"></i> Admin Panel
      <a href="logout.php" class="btn btn-default pull-right"><i class="fa fa-sign-out"></i> Log out</a>
    </h2>

    <?php if ($message != "") { ?>
      <p class="alert alert-success"><?php echo $message; ?></p>
    <?php } ?>
    <?php if ($errors != "") { ?>
      <ul class="alert alert-danger" style="padding-left:30px;"><?php echo $errors; ?></ul>
    <?php } ?>

    <p>
      <a href="#new-item" class="btn btn-primary"><i class="fa fa-plus"></i> New item</a>
      <a href="orders.php" class="btn btn-default"><i class="fa fa-list-alt"></i> Orders</a>
      <a href="messages.php" class="btn btn-default"><i class="fa fa-envelope-o"></i> Messages</a>
      <a href="admin.php?download=csv" class="btn btn-default"><i class="fa fa-file-excel-o"></i> Download sheet (Excel)</a>
      <a href="admin.php?download=json" class="btn btn-default"><i class="fa fa-download"></i> Download products.json</a>
    </p>

    <!-- ----- All products: edit the price / discount or delete ----- -->
    <h3>Products (<?php echo count($products); ?>)</h3>
    <p class="text-muted">Price = the normal price. Discount % = 0 for no discount; the new price is worked out by itself.</p>
    <div class="table-responsive">
      <table class="table table-bordered store-table admin-table">
        <thead>
          <tr><th>Photo</th><th>Product</th><th>Category</th><th>Now</th><th>Price / Discount</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($products as $id => $p) {
          $old = $p["old"] ?? 0;
          $normal = $old > 0 ? $old : $p["price"];                          // price before discount
          $percent = $old > 0 ? round(($old - $p["price"]) / $old * 100) : 0;
        ?>
          <tr id="row-<?php echo $id; ?>">
            <td><img src="<?php echo $p["img"]; ?>" alt="" width="60"></td>
            <td><?php echo $p["name"]; ?></td>
            <td><?php echo $categories[$p["cat"]][0] ?? $p["cat"]; ?></td>
            <td><?php echo priceHtml($p); ?></td>
            <td>
              <form action="admin.php" method="post" class="admin-inline">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?php echo $id; ?>">
                <input type="hidden" name="token" value="<?php echo $_SESSION["token"]; ?>">
                $<input type="number" name="price" value="<?php echo $normal; ?>" min="1" required class="small-field" title="Price">
                <input type="number" name="discount" value="<?php echo $percent; ?>" min="0" max="90" class="small-field" title="Discount %">%
                <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-save"></i> Save</button>
              </form>
            </td>
            <td>
              <form action="admin.php" method="post" onsubmit="return confirm('Delete <?php echo str_replace("&#39;", "", $p["name"]); ?>?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?php echo $id; ?>">
                <input type="hidden" name="token" value="<?php echo $_SESSION["token"]; ?>">
                <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Delete</button>
              </form>
            </td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ----- New item ----- -->
  <div class="form-box" id="new-item">
    <h3><i class="fa fa-plus-circle"></i> New item</h3>
    <!-- enctype="multipart/form-data" is needed to send a photo with the form -->
    <form action="admin.php#new-item" method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="token" value="<?php echo $_SESSION["token"]; ?>">

      <label for="name">Product name:</label>
      <input type="text" class="field" id="name" name="name" required value="<?php echo clean($_POST["name"] ?? ""); ?>">

      <label for="cat">Category:</label>
      <select class="field" id="cat" name="cat" required>
        <option value="">-- choose --</option>
        <?php foreach ($categories as $catId => $c) { ?>
          <option value="<?php echo $catId; ?>" <?php echo (($_POST["cat"] ?? "") == $catId) ? "selected" : ""; ?>><?php echo $c[0]; ?></option>
        <?php } ?>
      </select>

      <label for="photo">Photo:</label>
      <input type="file" class="field" id="photo" name="photo" accept="image/*" required>

      <label for="desc">Description:</label>
      <textarea class="field" id="desc" name="desc" rows="4"><?php echo clean($_POST["desc"] ?? ""); ?></textarea>

      <div class="row">
        <div class="col-sm-4">
          <label for="price">Price ($):</label>
          <input type="number" class="field" id="price" name="price" min="1" required value="<?php echo clean($_POST["price"] ?? ""); ?>">
        </div>
        <div class="col-sm-4">
          <label for="discount">Discount % (0 = none):</label>
          <input type="number" class="field" id="discount" name="discount" min="0" max="90" value="<?php echo clean($_POST["discount"] ?? "0"); ?>">
        </div>
        <div class="col-sm-4">
          <label for="rating">Stars:</label>
          <select class="field" id="rating" name="rating">
            <option>5</option><option>4</option><option>3</option><option>2</option><option>1</option>
          </select>
        </div>
      </div>
      <br>
      <input type="submit" class="btn btn-cart" value="Add to store">
    </form>
  </div>

  <!-- ----- Change the admin password ----- -->
  <div class="form-box">
    <h3><i class="fa fa-key"></i> Change admin password</h3>
    <form action="admin.php" method="post">
      <input type="hidden" name="action" value="password">
      <input type="hidden" name="token" value="<?php echo $_SESSION["token"]; ?>">
      <div class="row">
        <div class="col-sm-5">
          <label for="old_password">Current password:</label>
          <input type="password" class="field" id="old_password" name="old_password" required>
        </div>
        <div class="col-sm-5">
          <label for="new_password">New password:</label>
          <input type="password" class="field" id="new_password" name="new_password" required>
        </div>
        <div class="col-sm-2">
          <label>&nbsp;</label>
          <input type="submit" class="btn btn-primary" value="Change">
        </div>
      </div>
    </form>
  </div>

<?php } ?>

<?php include "includes/footer.php"; ?>
