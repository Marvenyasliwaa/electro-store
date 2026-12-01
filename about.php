<?php
$title = "About";
$active = "about";
include "includes/header.php";

// Count the products and categories (++ increment operator, Lecture 9)
$productCount = 0;
foreach ($products as $p) {
  $productCount++;
}
$categoryCount = 0;
foreach ($categories as $c) {
  $categoryCount++;
}
?>

<!-- Who we are -->
<section class="form-box">
  <div class="row">
    <div class="col-md-7">
      <h2><b>About <?php echo STORE_NAME; ?></b></h2>
      <p class="about-lead">Your online store for original electronics in Iraq.</p>
      <p><?php echo STORE_NAME; ?> is an <b>e-commerce web-based application</b>: customers come to <i>do a task</i>,
        not only to read information. They can browse products, compare specifications, save favourites in a wishlist,
        fill a shopping cart and place an order from any phone, tablet or computer.</p>
      <p>We sell <b><?php echo $productCount; ?> products</b> in <b><?php echo $categoryCount; ?> categories</b>:
        smartphones, laptops, headphones, smart watches, cameras, speakers and accessories.</p>
      <a href="index.php?cat=all" class="btn btn-yellow"><b>Shop now <i class="fa fa-angle-right"></i></b></a>
      <a href="contact.php" class="btn btn-default">Contact us</a>
    </div>
    <div class="col-md-5">
      <img src="images/banner.jpg" alt="Electronics sold at <?php echo STORE_NAME; ?>" class="about-img">
    </div>
  </div>
</section>

<!-- Why shop with us -->
<section class="block">
  <h2 class="section-title"><b>Why shop with us?</b></h2>
  <div class="row">
    <div class="col-sm-6 col-md-3">
      <div class="feature">
        <i class="fa fa-check-circle"></i>
        <h4><b>Original products</b></h4>
        <p>Every device is original and comes in its sealed box.</p>
      </div>
    </div>
    <div class="col-sm-6 col-md-3">
      <div class="feature">
        <i class="fa fa-shield"></i>
        <h4><b>Warranty</b></h4>
        <p>All products come with the official warranty.</p>
      </div>
    </div>
    <div class="col-sm-6 col-md-3">
      <div class="feature">
        <i class="fa fa-truck"></i>
        <h4><b>Fast delivery</b></h4>
        <p>Delivery to Erbil, Duhok, Sulaymaniyah and Baghdad.</p>
      </div>
    </div>
    <div class="col-sm-6 col-md-3">
      <div class="feature">
        <i class="fa fa-credit-card"></i>
        <h4><b>Easy payment</b></h4>
        <p>Cash on delivery, Visa or MasterCard.</p>
      </div>
    </div>
  </div>
</section>

<!-- Discount -->
<section class="form-box">
  <h3><b><i class="fa fa-tag about-tag"></i> Save more</b></h3>
  <p>Spend <b><?php echo CURRENCY . DISCOUNT_LIMIT; ?></b> or more and get <b><?php echo DISCOUNT_RATE * 100; ?>% off</b> your whole order.
    Look for the <span class="label label-sale">Sale!</span> label for products with special prices.</p>
</section>

<?php include "includes/footer.php"; ?>
