<?php
// Read the filters from the link (GET): ?cat=phones  or  ?q=iphone
// ?? null coalescing (Lecture 9): empty text when the link has no ?cat= or ?q=
$cat = $_GET["cat"] ?? "";
$q   = $_GET["q"] ?? "";
$show = $_GET["show"] ?? "";          // ?show=cart or ?show=wishlist opens that panel (links from other pages)
$onIndex = true;                      // tells the header that the cart and wishlist panels are on this page

$isShop = ($cat != "" || $q != "");     // show the shop page instead of the home page

if ($isShop) {
  $active = "shop";
} else {
  $active = "home";
}
$title = $isShop ? "Shop" : "Home";

include "includes/header.php";
?>

    <!-- Wishlist panel (filled by JavaScript). Hidden until the heart icon in the header is clicked -->
    <section id="wishlist" class="panel-box" style="display:<?php echo ($show == "wishlist") ? "block" : "none"; ?>;">
      <button class="panel-close" onclick="closePanel('wishlist')" title="Close">&times;</button>
      <h2 class="section-title"><b><i class="fa fa-heart wish-title"></i> Wishlist</b></h2>
      <table class="table table-bordered store-table">
        <thead>
          <tr><th>Photo</th><th>Product</th><th>Price</th><th></th></tr>
        </thead>
        <tbody id="wish-body">
          <tr id="wish-empty"><td colspan="4">Your wishlist is empty. Click the <i class="fa fa-heart-o"></i> on any product to save it here.</td></tr>
        </tbody>
      </table>
    </section>

    <!-- Cart panel: hidden until the bag icon in the header is clicked. Sent to checkout.php with the POST method -->
    <section id="cart" class="panel-box" style="display:<?php echo ($show == "cart") ? "block" : "none"; ?>;">
      <button class="panel-close" onclick="closePanel('cart')" title="Close">&times;</button>
      <h2 class="section-title"><b><i class="fa fa-shopping-bag"></i> Shopping Cart</b></h2>
      <table class="table table-bordered store-table">
        <thead>
          <tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr>
        </thead>
        <tbody id="cart-body">
          <tr><td colspan="5">Your cart is empty. Click <b>Add to cart</b> on any product.</td></tr>
        </tbody>
        <tfoot>
          <tr><th colspan="3">Total</th><th id="total">$0</th><th></th></tr>
        </tfoot>
      </table>
      <p id="discount"></p>

      <form action="checkout.php" method="post" onsubmit="return prepareCheckout()">
        <input type="hidden" name="items" id="cart-items">
        <button type="button" class="btn btn-default" onclick="clearCart()">Clear cart</button>
        <button type="submit" class="btn btn-yellow"><b>Checkout</b></button>
      </form>
    </section>

<?php if (!$isShop) {
  // The advertised product: taken from the $products array, so its name, photo and prices are always correct
  // If the admin deleted it or removed its discount, the first product on sale is used instead.
  $adId = "watch9";
  if (($products[$adId]["old"] ?? 0) == 0) {
    $adId = "";
    foreach ($products as $id => $p) {
      if ($adId == "" && ($p["old"] ?? 0) > 0) {
        $adId = $id;
      }
    }
  }
  if ($adId != "") {
    $ad = $products[$adId];
?>
    <!-- Advertisement bar (home page only). The X button hides it with JavaScript (style.display) -->
    <section id="ad-bar" class="ad-bar">
      <button class="ad-close" onclick="document.getElementById('ad-bar').style.display = 'none';" title="Close">&times;</button>

      <!-- marquee (Lecture 3): moves from right to left; stops while the mouse is over it -->
      <marquee behavior="scroll" direction="left" scrollamount="6" onmouseover="this.stop()" onmouseout="this.start()">
        <table class="ad-table">
          <tr>
            <td><img src="<?php echo $ad["img"]; ?>" alt="<?php echo $ad["name"]; ?>" class="ad-img" width="120" height="90"></td>
            <td>
              <p class="ad-tag"><b><i class="fa fa-bolt"></i> Deal of the week</b></p>
              <h3 class="ad-title"><b><?php echo $ad["name"]; ?></b></h3>
            </td>
            <td class="ad-price">
              <del><?php echo CURRENCY . $ad["old"]; ?></del>
              <b><?php echo CURRENCY . $ad["price"]; ?></b><br>
              you save <?php echo CURRENCY . ($ad["old"] - $ad["price"]); ?>
            </td>
            <td>
              <a href="#details" onclick="showDetails('<?php echo $adId; ?>')" class="btn btn-yellow"><b>See the offer <i class="fa fa-angle-right"></i></b></a>
            </td>
          </tr>
        </table>
      </marquee>
    </section>
<?php } } ?>

    <!-- Product details (filled by JavaScript when a product is clicked) -->
    <section id="details" style="display:none;">
      <div class="row">
        <div class="col-sm-5">
          <img id="d-img" src="" alt="Product photo" style="width:100%;">
        </div>
        <div class="col-sm-7">
          <h2 id="d-name"></h2>
          <div class="stars" id="d-stars"></div>
          <p class="price" id="d-price"></p>
          <p id="d-desc"></p>
          <table class="table table-bordered store-table" id="d-table">
            <thead><tr><th>Specification</th><th>Value</th></tr></thead>
            <tbody id="d-specs"></tbody>
          </table>
          <button class="btn btn-cart" id="d-add"><i class="fa fa-shopping-cart"></i> Add to cart</button>
          <button class="btn btn-default" id="d-wish"><i class="fa fa-heart-o"></i> Wishlist</button>
          <button class="btn btn-default" onclick="closeDetails()">Close</button>
        </div>
      </div>
    </section>

<?php if (!$isShop) { ?>

    <!-- ================= HOME PAGE ================= -->
    <section class="hero">
      <div class="row">

        <!-- Market: category list (hidden on phones: Bootstrap class hidden-xs) -->
        <div class="col-md-3 hidden-xs hidden-sm">
          <div class="market">
            <h3><b><i class="fa fa-circle-o"></i> Market</b></h3>
            <ul>
              <?php foreach ($categories as $catId => $c) { ?>
                <li>
                  <a href="index.php?cat=<?php echo $catId; ?>">
                    <span class="cat-icon img-circle" style="background-color:<?php echo $c[2]; ?>;"><i class="fa fa-fw <?php echo $c[1]; ?>"></i></span>
                    <?php echo $c[0]; ?>
                  </a>
                </li>
              <?php } ?>
            </ul>
          </div>
        </div>

        <!-- Big banner: full background photo with the text on a dark see-through panel -->
        <div class="col-md-6">
          <div class="banner" style="background-image:url('images/banner.jpg');">
            <div class="banner-text">
              <p class="banner-tag"><b>Winter Sale 2026</b></p>
              <h2><b>Top Tech Deals</b></h2>
              <p>Up to 30% off on phones, headphones, cameras and more.</p>
              <a href="index.php?cat=all" class="btn btn-yellow"><b>Shop Now <i class="fa fa-angle-right"></i></b></a>
            </div>
          </div>
        </div>

        <!-- Three promo boxes: background photo + text panel -->
        <div class="col-md-3">
          <a href="index.php?cat=cameras" class="promo clearfix" style="background-image:url('images/promo-cameras.jpg');">
            <span class="promo-text"><b>Cameras</b><br><span class="buy-now"><b>Buy Now</b></span></span>
          </a>
          <a href="index.php?cat=headphones" class="promo clearfix" style="background-image:url('images/promo-earbuds.jpg');">
            <span class="promo-text"><b>Earbuds</b><br><span class="buy-now"><b>Buy Now</b></span></span>
          </a>
          <a href="index.php?cat=accessories" class="promo clearfix" style="background-image:url('images/promo-gaming.jpg');">
            <span class="promo-text"><b>Gaming</b><br><span class="buy-now"><b>Buy Now</b></span></span>
          </a>
        </div>

      </div>
    </section>

    <!-- Products on sale -->
    <section class="block">
      <h2 class="section-title"><b>Hot Deals</b></h2>
      <div class="row">
        <?php
        $shown = 0;
        foreach ($products as $id => $p) {
          if (($p["old"] ?? 0) > 0 && $shown < 8) {     // show the first 8 products on sale
            productCard($id, $p);
            $shown++;
            rowBreak($shown, 4, 3, 2);                // 4 cards per row on big screens, 3 on tablets, 2 on phones
          }
        }
        ?>
      </div>
    </section>

    <!-- Every category with its products -->
    <?php foreach ($categories as $catId => $c) { ?>
      <section class="block" id="<?php echo $catId; ?>">
        <h2 class="section-title">
          <b><?php echo $c[0]; ?></b>
          <a href="index.php?cat=<?php echo $catId; ?>" class="see-all">See all <i class="fa fa-angle-right"></i></a>
        </h2>
        <div class="row">
          <?php
          $inCategory = 0;
          foreach ($products as $id => $p) {
            if ($p["cat"] == $catId) {
              productCard($id, $p);
              $inCategory++;
              rowBreak($inCategory, 4, 3, 2);
            }
          }
          ?>
        </div>
      </section>
    <?php } ?>

<?php } else { ?>

    <!-- ================= SHOP PAGE (category / search) ================= -->
    <div class="row block">
      <div class="col-md-3">
        <div class="market">
          <h3><b>Product categories</b></h3>
          <ul class="plain">
            <li><a href="index.php?cat=all" class="<?php echo ($cat == "all") ? "current" : ""; ?>"><?php echo ($cat == "all") ? "<b>All products</b>" : "All products"; ?></a></li>
            <?php foreach ($categories as $catId => $c) { ?>
              <li><a href="index.php?cat=<?php echo $catId; ?>" class="<?php echo ($cat == $catId) ? "current" : ""; ?>"><?php echo ($cat == $catId) ? "<b>" . $c[0] . "</b>" : $c[0]; ?></a></li>
            <?php } ?>
          </ul>
        </div>
      </div>

      <div class="col-md-9">
        <?php
        if ($q != "") {
          $heading = "Search results for: \"" . clean($q) . "\"";       // \" = escape character (Lecture 8)
        } elseif (($categories[$cat] ?? "") != "") {
          $heading = $categories[$cat][0];
        } else {
          $heading = "All products";
        }
        ?>
        <h2 class="section-title"><b><?php echo $heading; ?></b></h2>

        <div class="row">
          <?php
          $found = 0;
          foreach ($products as $id => $p) {
            if ($q != "") {
              // matchesSearch (includes/products.php): looks in the name, category, description and specifications
              $show = matchesSearch($q, $p);
            } elseif ($cat == "all") {
              $show = true;
            } else {
              $show = ($p["cat"] == $cat);
            }

            if ($show) {
              productCard($id, $p, "col-xs-6 col-sm-6 col-md-4");
              $found++;
              rowBreak($found, 3, 2, 2);              // shop page: 3 per row on big screens, 2 on tablets and phones
            }
          }
          ?>
        </div>

        <?php if ($found == 0) { ?>
          <p>No products found. <a href="index.php?cat=all">See all products</a></p>
        <?php } ?>
      </div>
    </div>

<?php } ?>


  <!-- PHP sends the products array to JavaScript as a JSON object -->
  <script>
    // PHP sends the products to JavaScript with json_encode (the same data as data/products.json)
    const products = <?php echo json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const DISCOUNT_LIMIT = <?php echo DISCOUNT_LIMIT; ?>;     // PHP constants sent to JavaScript
    const DISCOUNT_RATE = <?php echo DISCOUNT_RATE; ?>;

    // The cart and wishlist saved in the cookies (read by PHP in header.php)
    const savedCart = {<?php foreach ($savedCart as $id => $qty) { echo "$id: $qty, "; } ?>};
    const savedWish = [<?php foreach ($savedWish as $id) { echo "\"$id\", "; } ?>];

    // When the page has loaded: put the saved products back in the cart and the wishlist
    window.onload = function () {
      for (let id in savedCart) {
        cart[id] = savedCart[id];
      }
      showCart();
      for (let id of savedWish) {
        addToWish(id);
      }
    };
  </script>

<?php include "includes/footer.php"; ?>
