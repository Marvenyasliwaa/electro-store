<?php
// Shared page header. Each page sets $title (and $active for the menu) before including this file.
date_default_timezone_set("Asia/Baghdad");

// Session: remembers that the admin is logged in, while moving between pages
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
include_once "includes/products.php";      // include_once: admin.php may have included it already

// ?? null coalescing (Lecture 9): use the value if it exists, otherwise the default
$title  = $title ?? STORE_NAME;
$active = $active ?? "";

// The search text (kept in the search box after searching)
$searchText = clean($_GET["q"] ?? "");

// The cart and wishlist panels are on index.php only.
// On index.php the icons just open the panel; on the other pages they go to index.php and open it there.
$onIndex = $onIndex ?? false;
$cartLink = $onIndex ? "#cart" : "index.php?show=cart#cart";
$wishLink = $onIndex ? "#wishlist" : "index.php?show=wishlist#wishlist";

// ---------- Saved cart and wishlist (cookies) ----------
// Lecture 7: "PHP can send and receive cookies". JavaScript saves them (js/store.js), PHP reads them here.
// cart cookie: "mbair:2|sony:1"      wish cookie: "xps13|flip6"
$savedCart = [];          // product id => quantity
$cartCount = 0;
$cartCookie = $_COOKIE["cart"] ?? "";
if ($cartCookie != "") {
  foreach (explode("|", $cartCookie) as $part) {
    $pair = explode(":", $part);
    $id = $pair[0];
    $qty = $pair[1] ?? 0;
    if (($products[$id] ?? null) !== null && onlyDigits($qty) && $qty > 0) {     // only real products and real numbers
      $savedCart[$id] = $qty;
      $cartCount += $qty;
    }
  }
}

$savedWish = [];          // list of product ids
$wishCount = 0;
$wishCookie = $_COOKIE["wish"] ?? "";
if ($wishCookie != "") {
  foreach (explode("|", $wishCookie) as $id) {
    if (($products[$id] ?? null) !== null) {
      $savedWish[] = $id;
      $wishCount++;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo "$title | " . STORE_NAME; ?></title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
  <!-- Font Awesome icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="css/style.css?v=18">
  <!-- the logo as the icon of the browser tab -->
  <link rel="icon" href="images/logo.png?v=2">
</head>
<body>

  <!-- Top bar -->
  <div class="top-bar">
    <div class="container clearfix">
      <span><?php print "Welcome to " . STORE_NAME . "!"; ?></span>
      <span class="top-social">
        <a href="https://www.facebook.com/" target="_blank" title="Facebook"><i class="fa fa-facebook"></i></a>
        <a href="https://www.instagram.com/" target="_blank" title="Instagram"><i class="fa fa-instagram"></i></a>
      </span>
    </div>
  </div>

  <!-- Header: logo, search, icons (the admin does not need the cart and wishlist icons: they are hidden, not removed, because JavaScript updates their numbers) -->
  <header id="site-header">
    <div class="container">
      <div class="row">
        <div class="col-sm-3">
          <a href="index.php" class="logo">
            <img src="images/logo.png?v=2" alt="Electro Store logo" width="64" height="64">
            <?php echo strtoupper(STORE_NAME); ?>
          </a>
        </div>

        <div class="col-sm-5">
          <!-- Bootstrap input group: text box + button -->
          <form action="index.php" method="get" class="search-box">
            <div class="input-group input-group-lg">
              <input type="text" name="q" class="form-control" placeholder="Search..." value="<?php echo $searchText; ?>">
              <span class="input-group-btn">
                <button type="submit" class="btn btn-search" title="Search"><i class="fa fa-search"></i></button>
              </span>
            </div>
          </form>
        </div>

        <div class="col-sm-4">
          <div class="header-icons clearfix">
            <a href="<?php echo $cartLink; ?>" onclick="return openPanel('cart')" title="Cart" <?php echo isAdmin() ? "style='display:none;'" : ""; ?>><i class="fa fa-shopping-bag"></i> <span class="badge" id="cart-count"><?php echo $cartCount; ?></span></a>
            <a href="<?php echo $wishLink; ?>" onclick="return openPanel('wishlist')" title="Wishlist" <?php echo isAdmin() ? "style='display:none;'" : ""; ?>><i class="fa fa-heart-o"></i> <span class="badge" id="wish-count"><?php echo $wishCount; ?></span></a>
<?php if (isAdmin()) { ?>
            <a href="admin.php" title="Admin panel"><i class="fa fa-cog"></i></a>
            <a href="logout.php" title="Log out"><i class="fa fa-sign-out"></i></a>
<?php } else { ?>
            <a href="admin.php" title="Admin"><i class="fa fa-lock"></i></a>
<?php } ?>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Navigation (horizontal list) -->
  <nav>
    <div class="container clearfix">
      <ul class="main-menu">
        <li><a href="index.php?cat=all" class="category"><b><i class="fa fa-bars"></i> Category</b></a></li>
      </ul>
      <!-- right menu: floated right, its items keep their order (also on phones) -->
      <ul class="main-menu right-menu">
        <li><a href="index.php" class="<?php echo ($active == "home") ? "active" : ""; ?>">Home</a></li>
        <li><a href="index.php?cat=all" class="<?php echo ($active == "shop") ? "active" : ""; ?>">Shop</a></li>
        <li><a href="about.php" class="<?php echo ($active == "about") ? "active" : ""; ?>">About</a></li>
        <li><a href="contact.php" class="<?php echo ($active == "contact") ? "active" : ""; ?>">Contact Us</a></li>
      </ul>
    </div>
  </nav>

  <div class="container page">
