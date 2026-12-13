# Regency Luxury Motors

Website for a private car gallery in Downtown Beirut.
HTML5, CSS3, vanilla JavaScript and PHP 8. No framework, no library, no database.

## Run it

**On Windows:** double-click `Start Website.bat`. It finds PHP (XAMPP), starts the site and opens the browser.
Keep its window open; closing it stops the site. `index.html` goes to the home page when the site is running, and waits for it when it is not.

The whole site is open to everyone. Only the admin panel and a customer's own account need a sign-in.

**With PHP only**, from the project folder:

```
php -S localhost:8000 router.php
```

Then open <http://localhost:8000>.

`php -S localhost:8000` without `router.php` also works, but PHP's built-in server ignores
`.htaccess`, so `/data` would be readable in the browser. Keep `router.php` in the command.

**With XAMPP**, copy the project into `C:\xampp\htdocs\regency`, start Apache and open
<http://localhost/regency/>. Any folder name works. `.htaccess` protects `/data` and `/includes`.

PHP must be able to write to `/data` and `/assets/cars`.

## Admin

- Address: `/admin/`, or the Admin link at the foot of every page
- Password: the one you chose. Only its hash is stored, in `includes/config.php`.

To change it, run the line below, then paste the result into
`ADMIN_PASSWORD_HASH` in `includes/config.php`:

```
php -r "echo password_hash('your-new-password', PASSWORD_DEFAULT);"
```

| Tab | What you can do |
| --- | --- |
| Dashboard | Figures at a glance, orders in progress, next appointments, new inquiries |
| Orders | Open an order, choose its stage, write where the car is, the expected date and the money received |
| Inquiries | Read messages, mark them as handled, delete them |
| Bookings | Confirm or cancel. Cancelling frees the hour again |
| Cars | Add, edit, mark as sold or available, choose the cars shown on Home |
| Customers | See accounts and orders, make a new password for a customer who forgot it |

Photographs: JPG, PNG or WebP, up to 5 MB each, ideally 1600 × 1000. With PHP's `gd` extension
enabled, a small version for the cards is written automatically; without it the full image is used.

## Folders

```
index.php  collection.php  car.php  compare.php  favorites.php
services.php  about.php  contact.php  studio.php  404.php
purchase.php          Order a car
account.php           Customer sign-in, orders and details
order.php             One order: stage, place, updates, payments
index.html            For opening the folder by double click
Start Website.bat     Starts the site on Windows
router.php            Only for "php -S": does the job of .htaccess

admin/                login, dashboard, order, car form, logout
api/                  JSON endpoints: book, enquire, newsletter, cars
assets/               logo files, favicon
  cars/<slug>/        N.jpg (1600 px) and N-800.jpg (800 px)
  cars/CREDITS.md     source, author and licence of every photograph
  site/               hero, house and showroom images
css/style.css         One stylesheet, with an index at the top
data/                 cars, orders, customers, inquiries, bookings, newsletter (JSON)
includes/             config, language, functions, components, customers, orders, header, footer, modals, admin
  lang/ar.php         every Arabic text
js/theme.js           Light and dark mode
js/main.js            Every page
js/collection.js      Filters
js/car.js             Gallery, share, brochure, payment estimator
js/compare.js         Compare page
js/purchase.js        Address fields and sums on the purchase page
js/admin.js           Delete confirmation
js/studio/            3D Studio, loaded on studio.php only
  geometry.js         shapes and matrices
  car.js              the G 63, part by part
  renderer.js         light, materials, shadows, reflections (WebGL 2)
  page.js             turning, doors, colours, details
```

## Change the basics

Address, phone, WhatsApp, email, hours, social links, booking hours and the finance rate are
constants at the top of `includes/config.php`.

## Buying a car and following it

1. The customer presses **Buy this Car**, chooses delivery and payment and places the order. The first order
   also creates the account. The car becomes Reserved at once, so nobody else can buy it.
2. You call the customer and send the bank details or a payment link. **The site never asks for a card number.**
   Charging cards on the site itself needs a contract with a payment company.
3. In the admin panel, open the order and save each step. The customer sees it on the order page at once:
   the place you wrote, a map of it, the stages, the expected date and the payments. The place is what you write;
   there is no GPS.
4. Delivered marks the car as sold. Cancelled puts it back on sale.

The deposit, the number of open orders per customer, the payment and delivery choices and the stages are in
`includes/config.php`, under Orders. Their Arabic is in `includes/lang/ar.php`.
A customer can cancel alone until a payment or a new stage is recorded.

## English and Arabic

The button in the header switches the language; the choice is kept in a cookie for a year.
`?lang=ar` or `?lang=en` in an address opens a page in that language.

- Site texts: `includes/lang/ar.php`, one line each, with the English text as the key. Whoever changes an
  English text changes its key there too; otherwise the page shows the English.
- Car texts: the Arabic section of the car form in the admin panel. Empty fields show the English.
- The admin panel itself is in English.

## 3D Studio

`studio.php` shows a G 63 built entirely in code: no model file and no library. It is an illustration
made for this site, not data from the manufacturer. The badges and the plate carry the house's own name.

- Paints, wheels and leathers: the lists at the top of `js/studio/page.js`, with their names and
  sample colours in `studio.php`.
- Detail points and their texts: the list at the top of `studio.php`.
- Browsers without WebGL 2 see a short message and a link to the photographs.

## Before going online

- Replace the placeholders in `includes/config.php`: phone, WhatsApp number, email and the
  Instagram and LinkedIn addresses.
- The team, the testimonials, the history, the figures, the prices and the cars' mileage and
  stories are sample content.
- The delivery promises (free in Lebanon, cost first for shipping abroad) and the 10% deposit are examples. Set your own,
  and have a lawyer add your sale and refund terms.
- `data/customers.json` and `data/orders.json` hold personal data. Back them up and keep the folder private.
- Forms are saved in `/data` and read in the admin panel. No email is sent.
- Have the Arabic texts read once by a native speaker who knows the house.
- Use HTTPS, so the admin password travels encrypted.

## Photographs

All photographs come from Wikimedia Commons and were cropped and adjusted for this site.
Most licences require credit and some require sharing under the same licence, so read
`assets/cars/CREDITS.md` before publishing. Photographs marked "another example of this model"
show a different car of the same model. Replace them with your own as soon as you have them.
