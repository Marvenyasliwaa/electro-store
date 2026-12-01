<?php
/* ==========================================================
   Store settings and products (included by header.php)
   ========================================================== */

// ---------- Constants (Lecture 9: define() and const) ----------
define("STORE_NAME", "Electro Store");
define("DISCOUNT_LIMIT", 1000);          // 10% discount when the total is $1000 or more
define("DISCOUNT_RATE", 0.1);
const CURRENCY = "$";

// Magic constant __DIR__ = the folder of this file (includes), so the data folder is one level up
define("DATA_DIR", __DIR__ . "/../data/");
define("ORDERS_FILE", DATA_DIR . "orders.txt");
define("MESSAGES_FILE", DATA_DIR . "messages.txt");
define("PRODUCTS_FILE", DATA_DIR . "products.json");
define("ADMIN_FILE", DATA_DIR . "admin.txt");      // the admin password (encrypted with password_hash)
define("ADMIN_USER", "admin");                     // the admin username

// Make text from a form safe to print on the page (Lecture 8: str_replace)
// & < > and " are replaced by HTML entities, so nobody can add HTML or JavaScript to our pages
function clean($text) {
  $text = str_replace("&", "&amp;", $text);
  $text = str_replace("<", "&lt;", $text);
  $text = str_replace(">", "&gt;", $text);
  $text = str_replace("\"", "&quot;", $text);     // \" = escape character for a double quote
  $text = str_replace("'", "&#39;", $text);        // single quote
  return $text;
}

// Make text from a form safe for our data files: | separates the columns and a new line ends the record
function forFile($text) {
  $text = str_replace("|", "/", $text);
  $text = str_replace("\n", " ", $text);       // \n = new line (escape character, Lecture 8)
  $text = str_replace("\r", "", $text);
  return clean($text);
}

// Is the text made of digits only? (Lecture 8: strlen, substr, strpos)
function onlyDigits($text) {
  if ($text == "") {
    return false;                    // empty text is not a number
  }
  for ($i = 0; $i < strlen($text); $i++) {
    if (strpos("0123456789", substr($text, $i, 1)) === false) {
      return false;
    }
  }
  return true;
}

// A simple email check (Lecture 8: strpos): there must be an @ and a dot after it
function validEmail($email) {
  $at = strpos($email, "@");
  if ($at === false || $at == 0) {
    return false;
  }
  return strpos($email, ".", $at) !== false;
}

// ---------- Products (saved in data/products.json) ----------
// The products are kept in a JSON file, so the admin page (admin.php) can add, edit and delete them.
// json_decode(..., true) turns the JSON text into a PHP array: product id => [name, price, old, rating, cat, img, desc, specs]
// "old" = price before discount (only for products on sale), "rating" = stars out of 5, "img" = photo in images/products
$products = json_decode(file_get_contents(PRODUCTS_FILE), true) ?? [];

// Save the products array back to the JSON file (used by admin.php)
// JSON_PRETTY_PRINT = one value per line, easy to read and edit like a sheet
function saveProducts($products) {
  $json = json_encode($products, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  return file_put_contents(PRODUCTS_FILE, $json, LOCK_EX) !== false;
}

// Is the visitor logged in as the admin? ($_SESSION is set in admin.php after a correct login)
function isAdmin() {
  return ($_SESSION["admin"] ?? false) === true;
}

// Categories: id => [name, Font Awesome icon, circle color]
$categories = [
  "phones"      => ["Smartphones",       "fa-mobile",     "#cde4ff"],
  "laptops"     => ["Computer & Laptop", "fa-laptop",     "#c7d7f5"],
  "headphones"  => ["Headphones",        "fa-headphones", "#ffd3d3"],
  "watches"     => ["Smart Watches",     "fa-clock-o",    "#c9f5d2"],
  "cameras"     => ["Cameras",           "fa-camera",     "#bfe9ff"],
  "speakers"    => ["Speakers",          "fa-volume-up",  "#ffd9b3"],
  "accessories" => ["Accessories",       "fa-gamepad",    "#fff1a8"],
];


// ---------- Search ----------
// Extra words for each category, so "mobile", "laptop", "earbuds" or Arabic words also find the products
$searchWords = [
  "phones"      => "phone phones mobile smartphone cell موبايل تلفون هاتف جوال",
  "laptops"     => "laptop laptops computer notebook pc لابتوب حاسبة كمبيوتر",
  "headphones"  => "headphone headphones earphone earbuds headset audio سماعة سماعات",
  "watches"     => "watch watches smartwatch smart band ساعة ساعات",
  "cameras"     => "camera cameras photo video كاميرا كامرة",
  "speakers"    => "speaker speakers sound audio bluetooth سبيكر مكبر صوت",
  "accessories" => "accessory accessories gaming charger اكسسوارات ملحقات",
];
// Brand names in Arabic
$brandWords = ["ايفون" => "iphone", "آيفون" => "iphone", "ابل" => "apple", "سامسونج" => "samsung", "سامسونك" => "samsung",
               "شاومي" => "xiaomi", "سوني" => "sony", "ديل" => "dell", "لينوفو" => "lenovo", "ماك" => "mac",
               "كانون" => "canon", "جوجل" => "google", "كوكل" => "google"];

// All the text of a product that the search looks in: name, category, description, specifications, sale words
function searchTextOf($p) {
  global $categories, $searchWords;
  // the name is added twice: once as it is and once without "-", so "wifi" finds "Wi-Fi"
  $text = $p["name"] . " " . str_replace("-", "", $p["name"]) . " " . $p["cat"] . " " . ($categories[$p["cat"]][0] ?? "") . " " . ($searchWords[$p["cat"]] ?? "")
        . " " . ($p["desc"] ?? "") . " " . $p["price"];
  foreach ($p["specs"] ?? [] as $value) {
    $text .= " $value";                    // the values only (e.g. "16 GB"), not the names like "Camera"
  }
  if (($p["old"] ?? 0) > 0) {
    $text .= " sale discount offer deal خصم عرض تخفيض";
  }
  // the same signs as the search are turned into spaces; a space at the start so every word starts with " "
  $text = str_replace([",", ".", "-", "/", "\"", "'", "+", "&", "(", ")", "<br>"], " ", html_entity_decode($text, ENT_QUOTES));
  return " " . strtolower($text);
}

// Does the product match the search? Every word must be found (in any order), not case-sensitive.
// "samsung phone", "PHONES", "iphone 13", "laptop 16 gb", "ايفون" all work.
function matchesSearch($q, $p) {
  global $brandWords;
  $text = searchTextOf($p);
  $q = strtolower(str_replace([",", ".", "-", "/", "\"", "'", "+", "&"], " ", $q));
  foreach (explode(" ", $q) as $word) {
    $word = $brandWords[$word] ?? $word;                       // Arabic brand -> English
    // " " + word: the word must be the START of a word, so "phones" does not find "headphones"
    if ($word != "" && strpos($text, " " . $word) === false) {
      // "phones" -> "phone", "laptops" -> "laptop" (try without the last s)
      $short = (strlen($word) > 3 && substr($word, -1) == "s") ? substr($word, 0, -1) : "";
      if ($short == "" || strpos($text, " " . $short) === false) {
        return false;
      }
    }
  }
  return true;
}

// Helper: print the price (old price crossed out when the product is on sale)
function priceHtml($p) {
  $old = $p["old"] ?? 0;                   // ?? null coalescing (Lecture 9): 0 when there is no old price
  if ($old > 0) {
    return "<del class='old-price'>" . CURRENCY . $old . "</del> <span class='new-price'><b>" . CURRENCY . $p["price"] . "</b></span>";
  }
  return "<span class='new-price'><b>" . CURRENCY . $p["price"] . "</b></span>";
}

// Helper: print the star rating (yellow stars out of 5)
function starsHtml($rating) {
  $html = "";
  for ($i = 1; $i <= 5; $i++) {
    if ($i <= $rating) {
      $html .= "<i class='fa fa-star'></i>";
    } else {
      $html .= "<i class='fa fa-star-o'></i>";
    }
  }
  return $html;
}

// Helper: after every full row of cards, start a new row (Bootstrap "clearfix").
// Without it, a card that becomes a little taller (photo zoom) can push the next row to the side.
// $n = number of cards printed so far, $md / $sm / $xs = cards per row on big / medium / small screens
// % = modulus operator (Lecture 9): $n % 4 == 0 when $n is 4, 8, 12...
function rowBreak($n, $md, $sm, $xs) {
  if ($n % $md == 0) {
    echo "<div class='clearfix visible-md-block visible-lg-block'></div>";
  }
  if ($n % $sm == 0) {
    echo "<div class='clearfix visible-sm-block'></div>";
  }
  if ($n % $xs == 0) {
    echo "<div class='clearfix visible-xs-block'></div>";
  }
}

// Helper: print one product card ($cols = Bootstrap column classes)
function productCard($id, $p, $cols = "col-xs-6 col-sm-4 col-md-3") {
  $sale = ($p["old"] ?? 0) > 0 ? "<span class='label label-sale'>Sale!</span>" : "<span class='label'>&nbsp;</span>";   // ternary ?: (Lecture 9)
  echo "
    <div class='" . $cols . "'>
      <article class='product'>
        <p class='text-right'>" . $sale . "</p>
        <a href='#details' onclick=\"showDetails('" . $id . "')\" title='Show specifications'>
          <img src='" . $p["img"] . "' alt='" . $p["name"] . "' onmouseover='mOver(this)' onmouseout='mOut(this)'>
        </a>
        <div class='stars'>
          " . starsHtml($p["rating"]) . "
          <button class='btn-wish wish-" . $id . "' onclick=\"toggleWish('" . $id . "')\" title='Add to wishlist'><i class='fa fa-heart-o'></i></button>
        </div>
        <h4 class='product-title'>
          <a href='#details' onclick=\"showDetails('" . $id . "')\">" . $p["name"] . "</a>
        </h4>
        <p class='price'>" . priceHtml($p) . "</p>
        <button class='btn btn-cart' onclick=\"addToCart('" . $id . "')\">
          <i class='fa fa-shopping-cart'></i> Add to cart
        </button>
      </article>
    </div>";
}
