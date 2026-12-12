# POOKIES – Security measures

A summary of how the application defends against common web attacks (OWASP Top 10).
Every item below was tested against the running site.

| Threat | Protection | Where |
|---|---|---|
| **SQL injection** | Every query uses PDO prepared statements with bound parameters; real (non-emulated) prepares; sort options come from a whitelist, never from user input. | `core/db_class.php`, `classes/*` |
| **Cross-site scripting (XSS)** | All output passes through `e()` (`htmlspecialchars`, UTF-8). A strict Content-Security-Policy: scripts only run from this site, the chart CDN and Paystack, and each inline `<script>` must carry a random **nonce** that changes on every page load (no `'unsafe-inline'` scripts, inline `onclick=`-style handlers blocked with `script-src-attr 'none'`). So even a script that slipped past escaping would be refused by the browser. Also `object-src 'none'`, `base-uri 'self'`. | `core/core.php` |
| **Cross-site request forgery (CSRF)** | Every state-changing action is POST-only and requires a per-session random token checked with `hash_equals`. Session cookie is `SameSite=Lax`. | `action_begin()` in `core/core.php` |
| **Broken access control / IDOR** | Admin routes and actions require the admin role. Orders, receipts, payments, addresses and cart items are always looked up together with the signed-in user's ID, so changing an ID in the URL returns "not found". | `index.php`, `OrderClass`, `ReceiptClass`, `CartClass` |
| **Privilege changes mid-session** | The account's role and status are re-read on every request: a suspended or deleted user is signed out immediately; removed admin rights apply at once. | `refresh_session_user()` |
| **Brute force & credential stuffing** | Login locks after 5 failures per email / 20 per IP in 15 minutes. Per-IP rate limits on sign-up, password reset, coupons, reviews, newsletter, checkout and cart. | `CustomerClass::authenticate`, `rate_limit()` |
| **Account enumeration** | Login and password-reset give the same message whether or not the email exists; login always runs `password_verify` so timing doesn't reveal valid emails. | `CustomerClass`, `forgot_password_action.php` |
| **Password storage** | `password_hash()` (bcrypt, automatically rehashed when PHP's default improves); strength rules; reset tokens stored only as SHA-256 hashes, single-use, 1-hour expiry. | `CustomerClass`, `password_problems()` |
| **Session hijacking & fixation** | HttpOnly cookie (Secure on HTTPS), strict mode, ID regenerated at login/logout and every 15 minutes, idle timeout, private pages sent with `Cache-Control: no-store`. | `core/core.php` |
| **Price / quantity tampering** | Prices, discounts, delivery fees and totals are always recalculated on the server; quantities clamped to 1–99 and to available stock; Paystack payments verified server-side and by webhook signature. | `CartClass`, `OrderClass`, `PaymentClass` |
| **Malicious file uploads** | Real MIME check (`finfo`) + `getimagesize`, JPG/PNG/WebP only, 4 MB limit, "image bomb" check (max 40 megapixels), random file names; every image is **re-saved** through GD, which strips hidden metadata (e.g. a phone photo's GPS location) and anything smuggled inside the file, and shrinks it to at most 2000px; script execution disabled in `uploads/`, `images/`, `videos/`. | `upload_image()`, `.htaccess` files |
| **Information leakage** | Debug mode off; uncaught errors show a generic page and are logged privately to `error/error.log`; developer pages return 404; `.env`, SQL, logs, backups, docs and all code folders return 403. | `set_exception_handler`, `.htaccess` |
| **Open redirects** | "Return to" and post-login redirects only accept URLs inside this site. | `safe_return()`, `complete_login()` |
| **Clickjacking & MIME sniffing** | `X-Frame-Options: SAMEORIGIN`, CSP `frame-ancestors 'self'`, `X-Content-Type-Options: nosniff` (also on static files). | `core/core.php`, `.htaccess` |

## Recommended server settings (outside the project, in XAMPP's `httpd.conf`)
```
ServerTokens Prod
TraceEnable Off
```
Restart Apache after changing them. On a live server, also enable HTTPS (HSTS is sent automatically when HTTPS is on).
Admin → Settings → System status shows red rows for anything still unsafe (debug mode on, no HTTPS, `.htaccess` ignored).
