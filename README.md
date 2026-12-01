# Electro Store – Web-Based Application (HTML, CSS, JavaScript, PHP)

An online electronics store with 28 products in 7 categories, a saved cart and wishlist, checkout with cash / Visa / MasterCard (simulation), and an admin panel to manage the products.

The full project report is in `Electro_Store_Project_Report.docx`.

## How to run (XAMPP)
1. Install XAMPP and start **Apache**.
2. Copy the `electro-store` folder into `C:\xampp\htdocs\`.
3. Open: `http://localhost/electro-store/index.php`

(Internet is needed only for Bootstrap and the Font Awesome icons. All photos are inside the project.)

## Files
| File | What it does |
|---|---|
| `index.php` | Home page (deal-of-the-week ad bar, categories, banner, hot deals, all products), shop page (`?cat=` / `?q=` search), product specs, cart |
| `checkout.php` | Receives the cart (POST), recalculates prices + 10% discount on the server, delivery form, payment (cash / Visa / MasterCard), saves the order |
| `contact.php` | Contact information + message form (saved in `data/messages.txt`) |
| `admin.php` | Admin login and panel: add, edit and delete products, downloads, change password |
| `orders.php` | All saved orders and total sales (admin only) |
| `messages.php` | All Contact Us messages (admin only) |
| `logout.php` | Logs the admin out |
| `about.php` | About the store: who we are, why shop with us, discount |
| `includes/header.php`, `includes/footer.php` | Shared header / footer (`include`) |
| `includes/products.php` | Loads the products from `data/products.json`, 7 categories, helper functions |
| `data/products.json` | All products (managed from the admin panel) |
| `data/orders.txt`, `data/messages.txt` | Saved orders and messages |
| `data/admin.txt` | Admin password (encrypted) |
| `images/` | Logo, banner, promo photos; `images/products/` = one photo per product |
| `css/style.css` | External CSS |
| `js/store.js` | External JavaScript (cart, specs, DOM) |

## Search
- `matchesSearch()` in `includes/products.php` looks in the name, category, description, specification values and price.
- Not case-sensitive, any word order, every word must match the start of a word ("phones" does not find headphones), plural "s" is ignored.
- Category words ("mobile", "laptop", "earbuds"...) and Arabic words (ايفون، موبايل، لابتوب، سماعة، ساعة، خصم) also work; "sale" / "خصم" shows the products on sale.

## Customers and the admin
- Customers do not need an account: they add products to the cart and write their name, phone and address at checkout.
- Only the admin logs in, from the lock icon in the header (`admin.php`). `logout.php` logs the admin out.

## Admin panel (admin.php)
- Products are saved in `data/products.json` (read with `json_decode`, saved with `json_encode`).
- Log in from the footer link **Admin** (or `admin.php`). Username: `admin`, first password: `admin123`. Change it from the admin panel after installing; it is saved encrypted in `data/admin.txt`.
- Orders (`orders.php`) and Contact Us messages (`messages.php`) are separate admin-only pages, opened from the buttons in the admin panel.
- The admin can: add a new item (name, category, photo, description, price, discount %, stars), change the price and discount of any product, delete products, download the products as a sheet (CSV for Excel) or as JSON, see the orders and messages.
- Customers cannot open the admin panel, the orders page or the messages page. `data/.htaccess` stops the data files being opened from the browser on Apache (XAMPP).
- Sessions (`session_start`, `$_SESSION`), JSON and file upload (`$_FILES`) were added for the admin panel (not in Lectures 1–9).

## Saved cart and wishlist (cookies)
- JavaScript saves the cart (`cart=mbair:2|sony:1`) and the wishlist (`wish=xps13|flip6`) in cookies after every change.
- PHP reads them in `includes/header.php` (`$_COOKIE`, Lecture 7: "PHP can send and receive cookies") and gives them back to the page.
- The cart is emptied only after an order is placed or with **Clear cart**. Wrong values in a cookie are ignored.

## Card payment (Visa / MasterCard)
- The card form is a simulation for the project: no money is charged. A real store must send the card to a payment gateway over HTTPS.
- Checks: 16 digits, Visa starts with 4, MasterCard starts with 5, expiry not in the past, 3-digit CVV.
- Only the card type and the last 4 digits are saved (e.g. `Visa **** 1111`). The full number and the CVV are never saved.
- Test numbers: Visa `4111 1111 1111 1111`, MasterCard `5555 5555 5555 4444`, any future expiry, any 3-digit CVV.

## Topics used
- **HTML:** structure, headings, links, images, lists, tables, forms, semantic elements
- **CSS:** inline / internal / external, selectors, box model, text styling, `:hover`, Bootstrap
- **JavaScript:** variables, objects, functions, `if / else`, `for` and `for/in` loops, events
- **DOM:** `getElementById`, `getElementsByTagName`, `innerHTML`, `style`, `createElement`, `appendChild`, `removeChild`
- **PHP (Lectures 7–9):**
  - L7: PHP syntax, comments (`//`, `#`, `/* */`), variables, data types, `global` keyword (`orderTable()` in checkout.php), "PHP can encrypt data" (`password_hash`)
  - L8: `echo` / `print`, double vs. single quotes (variables inside "..."), escape characters (`\"`, `\n`), `strlen`, `str_word_count`, `strpos`, `strtolower`, `strtoupper`, `str_replace`, `explode`, string concatenation (`.`)
  - L9: constants with `define()` and `const` (STORE_NAME, DISCOUNT_LIMIT, CURRENCY...), magic constant `__DIR__` (path of the data folder), operators: arithmetic, assignment (`+=`, `.=`), comparison (`!==`, `===`), increment (`++`), logical, ternary `?:` and null coalescing `??`
  - Not in Lectures 7–9 yet: `include`, functions (next lecture), `if` / `foreach` / `for`, forms with `$_GET` / `$_POST`, `file_put_contents` / `file_get_contents`, `date`
