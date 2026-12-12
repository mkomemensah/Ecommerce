# Pookies

Pookies is an online cookie shop for a small bakery in Accra. Customers can browse and buy cookies, build their own box in the **Cookie Lab**, take a short quiz to find flavours they'll like, and track their order from the oven to their door. The owner gets an admin side to run the shop and see how it's doing.

It's written in plain PHP 8 with MySQL/MariaDB (PDO), using a class-based MVC structure. There's no framework.

---

## Getting it running (macOS + XAMPP)

1. Install XAMPP (PHP 8.0 or newer). Start **Apache** and **MySQL**.
2. Put this folder at `/Applications/XAMPP/xamppfiles/htdocs/pookies`.
3. In phpMyAdmin, **Import** `database/pookies.sql` and then `database/seed_data.sql`.
   This creates a new database called `pookies_ecommerce` with sample cookies, categories, delivery zones and coupons.
4. Open `.env` and check `DB_PORT` matches your MySQL port. To find the port, run `SHOW VARIABLES LIKE 'port';` in phpMyAdmin.
   If you get "Connection refused", also set `DB_SOCKET=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock`.
5. Create an admin account from Terminal:
   ```
   /Applications/XAMPP/xamppfiles/bin/php database/create_admin.php you@example.com "YourStrongPass#1" First Last
   ```

   Or you can directly use the admin account I created to log in (Check my report for all those details)

   
7. Open `http://localhost/pookies/index.php?page=system_check`. Everything should be green.
   Then open `?page=self_test`, which runs the main business rules on your machine.
8. Log in at `http://localhost/pookies/index.php?page=login`. If you want the charts to have something to show, go to
   **Admin → Settings → Generate demo data**. Demo rows are labelled and can be removed again.

Composer is optional. `composer install` adds Dompdf and PHPMailer, but the app has its own PDF writer and SMTP
client, so it works without them.

### Already have the database from before?
Safe delete added a `deleted_at` column to four tables. On an older copy of the database, run:
```sql
ALTER TABLE coupons    ADD COLUMN deleted_at DATETIME NULL AFTER is_active;
ALTER TABLE categories ADD COLUMN deleted_at DATETIME NULL;
ALTER TABLE brands     ADD COLUMN deleted_at DATETIME NULL;
ALTER TABLE products   ADD COLUMN deleted_at DATETIME NULL;
```

### Payments, email 
| Feature | Out of the box | To make it real |
|---|---|---|
| Payments | A clearly labelled **payment simulation**. You choose success, failed, cancelled or pending | In `.env`: `PAYMENT_SIMULATION=false`, `PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY`. Webhook URL: `…/actions/paystack_webhook.php` |
| Email | Not set up. Receipts and notifications are logged as `not_configured` and never pretend to be sent | `MAIL_HOST`, `MAIL_PORT` (587 or 465), `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` |
| AI insights | Off. The insights are rule-based | `AI_INSIGHTS_ENABLED=true`, `AI_API_KEY`, `AI_MODEL` |

Photos are in `images/` and the hero video is in `videos/`. If an image is missing, the page shows a branded placeholder instead of breaking. `images/README.md` lists what each file is for.

---

## Tests

The suite contains 134 automated PHPUnit test methods, covering unit rules and integration journeys.

```
zsh tests/setup_test_db.sh                                  # once: builds a separate pookies_test database
/Applications/XAMPP/xamppfiles/bin/php tools/phpunit.phar   # run everything
/Applications/XAMPP/xamppfiles/bin/php tools/phpunit.phar --filter Coupon
```

The tests only ever touch `pookies_test`, and each database test is rolled back when it finishes. Results are
saved to `tests/results.txt`, `.html` and `.xml`. `TESTING.md` also has a manual walkthrough, and `SECURITY.md`
explains each security measure.

---

## How the code is organised

| Folder | What it does | Examples |
|---|---|---|
| `core/` | Database connection, `.env`, sessions, CSRF, login helpers and the input rules | `db_class.php`, `core.php`, `input_rules.php` |
| `classes/` | All the SQL and business rules. Each class extends `db_class` | `OrderClass`, `PaymentClass`, `CouponClass`, `CookieLabClass` |
| `controllers/` | Connect actions to classes. There's no SQL in here | `OrderController`, `CookieLabController` |
| `actions/` | Handle every form and AJAX post: check CSRF and role, validate, call the controller, then redirect or return JSON | `register_action.php`, `place_order_action.php` |
| `views/` | Display only. All output is escaped and there's no SQL | `home.php`, `checkout.php`, `admin/coupons.php` |
| `index.php` | The single entry point. A whitelist router (`?page=…`) that sorts pages into public, guest, logged-in and admin | |

Also included: `cron/weekly_report.php` (the weekly email report), `database/` (schema, seed data, admin script), `css/`, `js/` and `tests/`.

The database has 50 tables, plus the `pookies_v_sales_lines` sales view in `database/pookies.sql`. The application also defines the same sales-line logic as a sub-query in `core/core.php` (`SALES_LINES`) for environments that cannot create views. Every table name starts with `pookies_` so the app can share a database with other work. Times use Africa/Accra (GMT, with no daylight saving).

---

## What's in it

**Shop.** Home page, a catalogue with search, filters (category, flavour, price, diet), sorting and pages, and product pages with photos, ingredients, allergens, stock, reviews and related cookies. There's also Cookie of the Week, limited editions that sell out on their own, a newsletter and gifting.

**Cookie Lab.** You build a box by dragging cookies in, or by tapping on a phone. You can swap, replace, remove and change the box size, and the price and space left update as you go. The server checks everything again (size, space, stock and price), so a box can't be faked from the browser.

**Checkout.** Three steps: *Delivery details → Date & time → Review & pay*. All totals are worked out on the server. Delivery follows zones, time slots, closed days and a **48-hour notice rule**, which is checked again when the order is placed and when a payment is retried. A **Keep shopping** link takes you back to the shop, and the coupon you typed is still there when you return.

**Coupons.** Percentage or fixed amount, with an optional minimum spend, a cap on the discount, an end date and usage limits. If the cart is below the minimum, the checkout says exactly how much more is needed and links back to the shop. Codes ignore spaces and case. Zero, negative and silly values are refused.

**Payments and receipts.** An order only counts as paid through `PaymentClass::confirmPayment()`, which locks the rows, checks the amount and currency, and can't double-count. Stock is taken off once. Each receipt gets a unique number and can be viewed, printed, downloaded as a PDF and emailed.

**Order tracker.** Six stages plus cancelled and failed. The admin moves an order forward by hand, and each change is saved with a time and an optional note. The customer's page refreshes every 30 seconds and they get an email for each stage, never the same one twice.

**Accounts.** Register, log in, log out, reset a password (single-use links that expire), profile, addresses, order history, receipts, reviews, and deleting your account (your details are wiped but the order history is kept).
- **One door in.** After registering you go to the login page, not straight into the account.
- **Your cart comes with you.** Anything added as a guest is still in the cart after you register and log in.
- **Strict sign-up checks.** Names must be real names, not spaces, numbers or symbols. Emails must look real: no typo'd domains like `gmial.com`, no throwaway or made-up domains, and the domain is checked to make sure it exists. The passwords must match. Phone numbers are checked and tidied to Ghana format.

**Safe delete.** Nothing important is removed for good by accident. Deleted coupons, categories, brands and products move to a **Recently deleted** list and can be restored.
- If a category has cookies that aren't in any other category, the admin is asked where to move them first, so no cookie is left without a category.
- A deleted product is taken out of people's carts and comes back hidden when restored, so the admin can check it before it goes live again.
- Old orders keep their details whatever is deleted.

**Admin (20 pages).** Products, categories, brands, coupons, delivery, Cookie Lab sizes and rules, Cookie of the Week, reviews (with replies), customers, inventory, orders, notifications and settings, plus the business insight pages below.

---

## Validation 

Every check happens on the **server**. The JavaScript checks are only there to give quicker feedback. If JavaScript is turned off, or someone posts straight to an action with curl, the same rules still apply and the form comes back with the errors and the user's input kept.

- **One rule list.** `core/input_rules.php` sets the type, length and limits for every input. The PHP enforces it, and `main.js` reads the same list, so the browser and server can't disagree.
- **Whitespace.** Spaces at the start and end are trimmed. Runs of spaces inside text are squashed to one, and invisible characters (zero-width spaces, non-breaking spaces and so on) are removed. Fields that are just spaces count as empty. Line breaks are only allowed in long text such as review bodies, descriptions and gift messages.
- **Junk text.** Reviews, replies, gift messages and descriptions must be made of actual words. Just numbers, keyboard mashing (`asdfgh`), one character repeated or symbol spam are all refused.
- **Numbers.** Prices, quantities, discounts and dates have real limits, so 0, negative or absurd values are refused.
- **Everything else.** CSRF tokens on every post, prepared statements for every query, and `e()` on everything that's displayed. `SECURITY.md` has the full list.

---

## Business insights

* **Sale** means a paid order that wasn't cancelled. `SALES_LINES` in `core/core.php` is the app's single definition, while `pookies_v_sales_lines` is also available in the main SQL schema. Failed and unpaid orders never count.
* **Revenue** is the total of those orders. **Average order value** is revenue ÷ the number of orders.
* **Flavour sales** include cookies sold on their own and cookies inside Cookie Lab boxes. Each slot counts as one unit with an equal share of the box price.
* A product in two categories counts towards both, so category totals can overlap.
* A **returning customer** has two or more paid orders. A **new customer** placed their first paid order in the period.
* **Comparisons** use the same stretch of the previous period (for example, the first 10 days of this month against the first 10 days of last month).
* **Demand estimates** compare a 7-day average with the 28 days before it. They're labelled as estimates, not forecasts.
* **Recommendation results** come only from recorded events: shown → clicked → added → bought within 14 days.

**The Business Insights page** doesn't repeat the sales numbers (the dashboard has those). It answers four questions:
- **What should I do next?** A short to-do list, explained below.
- **What should I bake this week?** For each cookie: a normal week's sales (last week, or the average week of the 4 before), plus its low-stock level as a buffer, minus what's in stock. Stock already has paid orders taken off, so this is for new orders.
- **What's coming up?** Paid orders still to be delivered over the next 7 days, day by day, with the cookies in each.
- **What's working?** Which discount codes brought in orders and what they cost, how much of the money comes from Cookie Lab boxes, and regulars (2+ orders) who've gone quiet for more than twice their usual gap.

**How the "Do this next" suggestions are picked.** Every time the Business Insights page opens, it looks at the shop as it is right now and runs a set of checks:

| Check | Suggests | Ranked by |
|---|---|---|
| Paid orders past their delivery date, or due today/tomorrow | Get them out and update the status | Customers waiting (always first) |
| Cookies that are sold out or will run out within 5 days at the current pace | Bake more of that cookie | The sales per week you'd lose |
| 1–2 star reviews with no reply | Reply to them | How many there are |
| Discount codes ending in 3 days that people use, or codes that are used up | Extend them, or raise the limit | Fixed |
| Sales down 20% or more | Restock, or run a promotion (it names the cookie that dropped most) | Money lost |
| A cookie selling noticeably less | Give it a push | Money lost |
| The best seller isn't Cookie of the Week or already planned (and has stock) | Make it Cookie of the Week | Its sales |
| Few returning customers | A "come back" code (it checks whether you have any active codes) | Fixed |
| Cookies often paired in Cookie Lab boxes, half-built boxes, cookies not sold in 30 days | Ready-made box, check the Lab, feature or bake less | Stock value / how often |

The page also keeps itself up to date while it's open. Every 30 seconds it asks the server whether anything has changed (a payment, an order moving, stock, a review reply, a code or Cookie of the Week), and it reloads only if something has, keeping your place on the page. Because the checks run on every visit, a suggestion disappears as soon as the problem is fixed: restock the cookie, update the order, or schedule the Cookie of the Week. Suggestions the system can't check by itself (like making a ready-made box) have a **Done** button that hides them for 7 days, after which they come back if they're still true. The dashboard also shows a short daily summary made from the same numbers. With fewer than 10 paid orders, the page is labelled as early signals. If AI is switched on, only totals (no personal data) are sent, and the reply is thrown away unless every number in it matches.

**Weekly report.** It covers Monday to Sunday and is emailed once per week. For a demo, use Admin → Weekly reports → *Generate & send now*. To run it on a schedule:
```
0 7 * * 1 /usr/bin/php /path/to/pookies/cron/weekly_report.php
```
On a Mac you can just run `/Applications/XAMPP/xamppfiles/bin/php cron/weekly_report.php`.

---

## Recommendations (rule-based, not machine learning)

Every cookie gets points for how well it matches the customer. Each match comes with a plain-English reason, for example *"You prefer moderately sweet cookies, a chewy texture and milk chocolate…"*.

| What's compared | Max points |
|---|---|
| Sweetness | 20 |
| How much they like chocolate, and which kind | 25 |
| Flavour family (chocolate, fruity, nutty, classic) | 25 |
| Texture | 15 |
| Richness | 15 |
| Popularity (real sales, used as a tie-breaker) | 10 |
| *Returning customers:* cookies they keep re-ordering | 30 |
| *Returning customers:* similar to what they buy | 20 |
| *Returning customers:* flavours they put in Cookie Lab boxes | 10 |

Dietary needs are a hard filter: a cookie that doesn't fit is never suggested. New customers are matched on their quiz answers. Returning customers are matched on their answers plus what they've actually bought. Page views never count.

---

## Before going live

- Set `APP_DEBUG=false`. This also hides `self_test` and `system_check`.
- Use HTTPS and change the database password.
- Add real Paystack and SMTP details.
- Email verification is built in but **switched off** for the demo, so everyone who signs up counts as verified. Set `REQUIRE_EMAIL_VERIFICATION=true` to turn it on.

## Known limits

- Charts load Chart.js from a CDN, so they need internet. The tables underneath show the same numbers offline.
- Order status doesn't move on its own. The admin updates it, the same way a real bakery would.
- Unpaid orders aren't cancelled automatically, but their delivery slot is only held for 30 minutes.
