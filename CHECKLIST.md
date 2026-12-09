# Sweet Cake checklist

## Broken / incomplete

- [x] (Done) `login.php` login — email uses `strtolower(trim())` before lookup
- [x] (Done) `orders.php` cancel — success only when a pending row changes; otherwise an error flash
- [x] (Done) `includes/cart.php:bakery_merge_guest_cart` — empty photo stored with `NULLIF` so the column stays NULL
- [x] (Done) `cart-add.php` insert — empty photo stored with `NULLIF` so the column stays NULL
- [x] (Done) `includes/footer.php` newsletter — form posts to `newsletter.php`; social links are real URLs
- [x] (Done) `admin/dashboard.php` — counts `users` and `contact_messages` with `admin_id`
- [x] (Done) `admin/manage-users.php` and `admin/view-messages.php` — same live tables, no legacy queries
- [x] (Done) `admin/messages.php` pagination — previous/next follow the filtered row count

## Existing

- [x] (Done) Register, sign in, logout
- [x] (Done) Forgot-password OTP with expiry
- [x] (Done) Profile edit and password change
- [x] (Done) Menu search, category, sort
- [x] (Done) Product page, quantity, custom-cake photo, stock limit
- [x] (Done) Guest cart, qty update, remove, merge on sign-in
- [x] (Done) Place delivery order with Cash on Delivery or Online/UPI
- [x] (Done) Customer order list and cancel pending (stock restored)
- [x] (Done) Review after completed order; admin publish/hide
- [x] (Done) Contact suggestion and signed-in replies
- [x] (Done) Newsletter subscribe
- [x] (Done) Admin products (including stock), users, orders, status save, CSV export

## Recommended missing

- [x] (Done) Payment — Cash on Delivery or simulated Online/UPI, saved on the order
- [x] (Done) Stock quantity — shown on menu and product, blocked in cart, reduced on order
- [x] (Done) Email fallback — failed `mail()` is written to `mail_log` and shown in the page notice
- [x] (Done) Old admin pages no longer query missing tables
