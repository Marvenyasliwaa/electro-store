  </div>

  <footer>
    <div class="container">
      <div class="row">

        <div class="col-sm-4">
          <h4><b><?php echo strtoupper(STORE_NAME); ?></b></h4>
          <p>Original phones, laptops, headphones, cameras and more, with fast delivery across Iraq.</p>
          <a href="https://www.facebook.com/" target="_blank" title="Facebook"><i class="fa fa-facebook-square fa-2x"></i></a>
          &nbsp;
          <a href="https://www.instagram.com/" target="_blank" title="Instagram"><i class="fa fa-instagram fa-2x"></i></a>
        </div>

        <div class="col-sm-4">
          <h4><b>Categories</b></h4>
          <ul class="footer-links">
            <?php foreach ($categories as $catId => $c) { ?>
              <li><a href="index.php?cat=<?php echo $catId; ?>"><?php echo $c[0]; ?></a></li>
            <?php } ?>
          </ul>
        </div>

        <div class="col-sm-4">
          <h4><b>Customer</b></h4>
          <ul class="footer-links">
            <li><a href="<?php echo $cartLink; ?>" onclick="return openPanel('cart')">Shopping Cart</a></li>
            <li><a href="<?php echo $wishLink; ?>" onclick="return openPanel('wishlist')">Wishlist</a></li>
            <li><a href="contact.php">Contact Us</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="admin.php">Admin</a></li>
          </ul>
          <address>
            Erbil, Iraq<br>
            <a href="mailto:info@electrostore.example">info@electrostore.example</a>
          </address>
        </div>

      </div>
      <p class="copyright">&copy; <?php echo date("Y") . " " . STORE_NAME; ?>. All rights reserved.</p>
    </div>
  </footer>

  <!-- Cart count in the header (works on every page) -->
  <script src="js/store.js?v=10"></script>
</body>
</html>
