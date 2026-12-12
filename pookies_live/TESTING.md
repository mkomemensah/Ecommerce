# Testing guide

## Automated tests (PHPUnit 10.5 - 134 tests)
```
zsh tests/setup_test_db.sh                                   # once (or to reset): builds the separate pookies_test database
/Applications/XAMPP/xamppfiles/bin/php tools/phpunit.phar    # run all tests
/Applications/XAMPP/xamppfiles/bin/php tools/phpunit.phar --testsuite Unit          # only unit tests
/Applications/XAMPP/xamppfiles/bin/php tools/phpunit.phar --filter Coupon           # only tests matching "Coupon"
```
Reports are written to `tests/results.txt`, `tests/results.html` (open in a browser) and `tests/results.xml` (JUnit format).
Tests never touch the real database: they only run against `pookies_test`, stop immediately otherwise,
and every database test is rolled back when it finishes. `tests/unit/` = single rules (input, phones, passwords,
escaping, CSRF, review checks); `tests/integration/` = real processes (coupons, delivery 48-hour rule, cart,
Cookie Lab, full order -> payment -> stock -> receipt, order status, accounts, login lockout, reviews).

## Manual walkthrough

First: `?page=system_check` and `?page=self_test` must be green (self-test covers phone/password rules, the 48-hour
rule, coupons, Cookie Lab server validation, analytics queries, recommender, CSRF/escaping and PDF header).
Then work through these. "Expected" lines say what should happen.

**1. Registration** – `/register`. Try: weak password (no special char), password containing your email name, `abc@` email,
phone `12345`, existing email. *Expected:* inline errors client-side; if JS is disabled the server shows the same.
Register validly → you land on the login page (one door in). Log in → anything you added as a guest is still in the cart. Log out/in → details persist.

**2. Standard purchase** – add 2 cookies (cart badge animates), change quantity in cart, Checkout, fill steps, pick a date ≥ 48 h ahead,
apply `WELCOME10` (needs ≥ GHS 50), Place order → simulation page → *Simulate successful payment*.
*Expected:* order confirmation with animated tick, timeline, receipt; stock reduced once; cart emptied.

**3. Cookie Lab** – `/cookie_lab`: choose 9, drag 3 flavours in, swap two cookies, replace one, remove one, watch capacity/price change,
fill the box (box pulses), Add to cart. *Expected:* cart shows composition; checkout/order details/admin order/receipt show the same 9 positions.
Try tampering: in DevTools change a slot id to a hidden product, or send a wrong price – server rejects/ignores (price is always recalculated).
Admin → Cookie Lab insights shows selected vs purchased after a paid order.

**4. Flavour Finder** – answer the questionnaire (vegan → only vegan products), see reasons + % match, add to cart from results.
Log in → profile saved; log out/in → `/my_taste_profile` still there. As a guest: finish, then register → the profile attaches.

**5. Delivery scheduling** – try yesterday, tomorrow, and today+47 h. *Expected:* greyed/explained in the UI **and** rejected by the server
(force it by editing the date input in DevTools). The earliest-available button always works.

**6. Payment** – simulate success, failed, cancelled, pending. Only success creates a paid order. Press Back/refresh on success: no duplicate
receipt/stock change. (Real Paystack: pay with a test card; also POST a fake webhook with a bad signature → 401.)

**7. Receipt** – view, print (button), download PDF, "Email it to me". With SMTP off, the status is `not_configured` (Admin → Notifications) – not "sent".

**8. Order Journey Tracker** – Admin → Orders → open order → move to Baking, add a note, then the same status again (no duplicate email),
Ready, Out, Delivered. *Expected:* customer's tracker updates (auto-refresh ≤ 30 s), history shows each time + note, notifications logged once per stage.

**9. Admin CRUD** – create/edit/deactivate/delete a product (upload a JPG; try a renamed .php file → rejected), categories, brands, coupons,
zones/slots/closures, featured cookie (Cookie of the Week appears on the home page while active).

**10. Security** – as a customer open `/index.php?page=admin_dashboard` (→ redirected), POST an action without a CSRF token (→ rejected),
open another customer's `order_details&id=N` (→ 404), try `WELCOME10` twice, add more than the stock, tamper with `qty` and prices in the cart POST.

## Demo scenarios (Admin → Settings → Generate demo data first)
1. **Custom box** – build a 9-box as a customer, pay, then Admin → Cookie Lab insights (combinations, sizes, selected vs purchased).
2. **First-time customer** – new account → Flavour Finder → recommendations + saved Taste Profile.
3. **Returning customer** – log in as a demo customer? (demo accounts cannot log in – passwords are random). Instead: place 2 real orders, then see "Picked for you" on the home page and Taste Profile ("inferred").
4. **Sales analysis** – Admin → Sales analytics (use date filters; "Hide demo data" toggle).
5. **Business decision** – Admin → Overview brief + Business Insights (top earner, low-stock Lemon Blueberry, "consider reviewing production").
6. **Weekly report** – Admin → Weekly reports → Generate & send now (real send needs SMTP; otherwise shows `not_configured` honestly).
