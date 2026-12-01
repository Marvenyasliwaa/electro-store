/* Electro Store - External JavaScript */

var total = 0;                       // global variable
var cart = {};                       // the cart: product id => quantity   e.g. {mbair: 2, sony: 1}
var wish = {};                       // the wishlist: product id => true / false   e.g. {xps13: true}

// Add one piece of a product to the cart
function addToCart(id) {
  if (cart[id] == undefined || cart[id] == 0) {
    cart[id] = 1;                    // new product in the cart
  } else {
    cart[id]++;                      // already in the cart: quantity + 1
  }
  showCart();
  console.log(products[id].name + " added to cart");
}

// The - button: quantity - 1 (removes the product when it reaches 0)
function decreaseQty(id) {
  if (cart[id] > 0) {
    cart[id]--;                      // quantity 0 = not in the cart any more
  }
  showCart();
}

function removeFromCart(id) {
  cart[id] = 0;
  showCart();
}

function clearCart() {
  cart = {};
  showCart();
}

// Draw the cart table again (for/in loop over the cart object)
function showCart() {
  let rows = "";
  let count = 0;
  total = 0;

  for (let id in cart) {
    let qty = cart[id];

    if (qty > 0) {                   // quantity 0 = removed product, skip it
      let p = products[id];
      let lineTotal = p.price * qty;

      rows += "<tr>" +
        "<td>" + p.name + "</td>" +
        "<td>$" + p.price + "</td>" +
        "<td>" +
          "<button class='btn btn-default btn-xs' onclick=\"decreaseQty('" + id + "')\">&minus;</button> " +
          "<b>" + qty + "</b>" +
          " <button class='btn btn-default btn-xs' onclick=\"addToCart('" + id + "')\">+</button>" +
        "</td>" +
        "<td>$" + lineTotal + "</td>" +
        "<td><button class='btn btn-default btn-xs' onclick=\"removeFromCart('" + id + "')\">Remove</button></td>" +
        "</tr>";

      total += lineTotal;
      count += qty;
    }
  }

  // empty cart: show a message row
  if (count == 0) {
    rows = "<tr><td colspan='5'>Your cart is empty. Click <b>Add to cart</b> on any product.</td></tr>";
  }

  document.getElementById("cart-body").innerHTML = rows;
  document.getElementById("cart-count").innerHTML = count;   // number on the bag icon in the header
  saveCart();
  updateTotal();
}

// Show the total and the discount (if / else if / else)
function updateTotal() {
  let msg = document.getElementById("discount");

  // DISCOUNT_LIMIT and DISCOUNT_RATE come from the PHP constants (index.php)
  if (total >= DISCOUNT_LIMIT) {
    let discount = total * DISCOUNT_RATE;
    document.getElementById("total").innerHTML = "<del class='old-price'>$" + total + "</del> $" + (total - discount);
    msg.innerHTML = "You get " + (DISCOUNT_RATE * 100) + "% discount! You save $" + discount + ".";
    msg.style.color = "green";
  } else if (total > 0) {
    document.getElementById("total").innerHTML = "$" + total;
    msg.innerHTML = "Spend $" + (DISCOUNT_LIMIT - total) + " more to get " + (DISCOUNT_RATE * 100) + "% discount.";
    msg.style.color = "black";
  } else {
    document.getElementById("total").innerHTML = "$0";
    msg.innerHTML = "";
  }
}

// Save the cart in a cookie, e.g. "mbair:2|sony:1", so it stays after a refresh or on other pages.
// max-age = 30 days in seconds; path=/ = the cookie works on every page of the site
function saveCart() {
  let text = "";
  for (let id in cart) {
    if (cart[id] > 0) {
      if (text != "") {
        text += "|";
      }
      text += id + ":" + cart[id];
    }
  }
  document.cookie = "cart=" + text + "; max-age=2592000; path=/";
}

// Before going to checkout: put the cart in the hidden form field as text, e.g. "mbair:2,sony:1"
function prepareCheckout() {
  let text = "";
  for (let id in cart) {
    if (cart[id] > 0) {
      if (text != "") {
        text += ",";
      }
      text += id + ":" + cart[id];
    }
  }

  if (text == "") {
    window.alert("Your cart is empty.");
    return false;              // stop the form
  }

  document.getElementById("cart-items").value = text;
  return true;                 // send the form to checkout.php
}

/* ---------- Product details ---------- */
// The "products" object is created by PHP inside index.php (json_encode)

function showDetails(id) {
  let p = products[id];

  document.getElementById("d-name").innerHTML = p.name;
  // if / else: show the old price crossed out when the product has a discount
  if (p.old) {
    document.getElementById("d-price").innerHTML =
      "<del class='old-price'>$" + p.old + "</del> <span class='new-price'><b>$" + p.price + "</b></span>";
  } else {
    document.getElementById("d-price").innerHTML = "<span class='new-price'><b>$" + p.price + "</b></span>";
  }

  // for loop: yellow stars for the rating
  let stars = "";
  for (let i = 1; i <= 5; i++) {
    if (i <= p.rating) {
      stars += "<i class='fa fa-star'></i>";
    } else {
      stars += "<i class='fa fa-star-o'></i>";
    }
  }
  document.getElementById("d-stars").innerHTML = stars;
  document.getElementById("d-img").setAttribute("src", p.img);

  // for/in loop: build one table row for each specification
  let rows = "";
  for (let key in p.specs) {
    rows += "<tr><td>" + key + "</td><td>" + p.specs[key] + "</td></tr>";
  }
  document.getElementById("d-specs").innerHTML = rows;

  // description (products added from the admin page); the table is hidden when there are no specifications
  document.getElementById("d-desc").innerHTML = p.desc ?? "";
  if (rows == "") {
    document.getElementById("d-table").style.display = "none";
  } else {
    document.getElementById("d-table").style.display = "table";
  }

  document.getElementById("d-add").onclick = function () {
    addToCart(id);
  };

  // the Wishlist button in the details box uses the same heart class
  let wishBtn = document.getElementById("d-wish");
  wishBtn.setAttribute("class", "btn btn-default wish-" + id);
  wishBtn.onclick = function () {
    toggleWish(id);
  };
  setHearts(id, document.getElementById("wish-row-" + id) != null);

  document.getElementById("details").style.display = "block";
}

function closeDetails() {
  document.getElementById("details").style.display = "none";
}

/* ---------- Wishlist ---------- */

// Add the product to the wishlist, or remove it if it is already there
function toggleWish(id) {
  if (document.getElementById("wish-row-" + id) == null) {
    addToWish(id);
  } else {
    removeFromWish(id);
  }
}

function addToWish(id) {
  let p = products[id];

  // remove the "empty" message row
  let empty = document.getElementById("wish-empty");
  if (empty != null) {
    document.getElementById("wish-body").removeChild(empty);
  }

  // new table row (DOM: createElement + appendChild)
  let row = document.createElement("tr");
  row.setAttribute("id", "wish-row-" + id);

  let photoCell = document.createElement("td");
  photoCell.innerHTML = "<img src='" + p.img + "' alt='" + p.name + "' width='80' height='60'>";

  let nameCell = document.createElement("td");
  nameCell.innerHTML = p.name;

  let priceCell = document.createElement("td");
  priceCell.innerHTML = "$" + p.price;

  let btnCell = document.createElement("td");

  let cartBtn = document.createElement("button");
  cartBtn.innerHTML = "<i class='fa fa-shopping-cart'></i> Move to cart";
  cartBtn.setAttribute("class", "btn btn-cart btn-sm");
  cartBtn.onclick = function () {
    addToCart(id);
    removeFromWish(id);
  };

  let removeBtn = document.createElement("button");
  removeBtn.innerHTML = "Remove";
  removeBtn.setAttribute("class", "btn btn-default btn-sm");
  removeBtn.onclick = function () {
    removeFromWish(id);
  };

  btnCell.appendChild(cartBtn);
  btnCell.appendChild(removeBtn);

  row.appendChild(photoCell);
  row.appendChild(nameCell);
  row.appendChild(priceCell);
  row.appendChild(btnCell);
  document.getElementById("wish-body").appendChild(row);

  wish[id] = true;
  setHearts(id, true);
  updateWishCount();
  saveWish();
}

function removeFromWish(id) {
  let row = document.getElementById("wish-row-" + id);
  document.getElementById("wish-body").removeChild(row);

  // show the "empty" message again when nothing is left
  if (document.getElementById("wish-body").getElementsByTagName("tr").length == 0) {
    let empty = document.createElement("tr");
    empty.setAttribute("id", "wish-empty");
    empty.innerHTML = "<td colspan='4'>Your wishlist is empty. Click the <i class='fa fa-heart-o'></i> on any product to save it here.</td>";
    document.getElementById("wish-body").appendChild(empty);
  }

  wish[id] = false;
  setHearts(id, false);
  updateWishCount();
  saveWish();
}

// Save the wishlist in a cookie, e.g. "xps13|flip6"  (for/in over the wish object)
function saveWish() {
  let text = "";
  for (let id in wish) {
    if (wish[id] == true) {
      if (text != "") {
        text += "|";
      }
      text += id;
    }
  }
  document.cookie = "wish=" + text + "; max-age=2592000; path=/";
}

// Fill (or empty) every heart of this product on the page
function setHearts(id, full) {
  let hearts = document.getElementsByClassName("wish-" + id);
  for (let i = 0; i < hearts.length; i++) {
    if (full) {
      hearts[i].innerHTML = "<i class='fa fa-heart'></i>";
    } else {
      hearts[i].innerHTML = "<i class='fa fa-heart-o'></i>";
    }
    if (hearts[i].getAttribute("id") == "d-wish") {
      hearts[i].innerHTML += " Wishlist";      // the button in the details box keeps its text
    }
  }
}

// Number of products in the wishlist, shown on the heart icon in the header
function updateWishCount() {
  let count = 0;
  let rows = document.getElementById("wish-body").getElementsByTagName("tr");
  for (let i = 0; i < rows.length; i++) {
    if (rows[i].getAttribute("id") != "wish-empty") {
      count++;
    }
  }
  document.getElementById("wish-count").innerHTML = count;
}

/* ---------- Cart and wishlist panels ---------- */

// Open one panel (cart or wishlist) and close the other one.
// return true = the browser then follows the link (#cart) and scrolls to the panel.
function openPanel(name) {
  let panel = document.getElementById(name);
  if (panel == null) {
    return true;                     // not on index.php: the link opens index.php?show=...
  }
  if (name == "cart") {
    document.getElementById("wishlist").style.display = "none";
  } else {
    document.getElementById("cart").style.display = "none";
  }
  panel.style.display = "block";
  return true;
}

function closePanel(name) {
  document.getElementById(name).style.display = "none";
}

// Mouse events
// The photo grows a little (106% wide). The negative margins make it grow the same amount on every side,
// so the card keeps its size and nothing around it moves.
function mOver(img) {
  img.style.border = "2px solid #ffd200";
  img.style.width = "106%";
  img.style.margin = "-2.25% -3%";        // top/bottom  left/right
}

function mOut(img) {
  img.style.border = "2px solid transparent";
  img.style.width = "100%";
  img.style.margin = "0";
}
