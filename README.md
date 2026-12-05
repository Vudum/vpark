# Sri Venkata Chaitanya Parking

Simple parking tracker. PHP + MySQL, runs on cPanel hosting.

## Test on your Mac

1. Install PHP: `brew install php`
2. In the vpark folder: `cp config.sample.php config.php`
3. In `config.php`, set `'db_driver' => 'sqlite'` and `'base_url' => 'http://localhost:8000'`
4. Start: `php -S localhost:8000`
5. Open `http://localhost:8000/setup.php`, make a hash, paste it into `config.php` as `owner_pass_hash`
6. Open `http://localhost:8000` and log in as `owner`

Test data is saved in `data/vpark-test.db`. Delete that file to start fresh.

## Set up on Aquahost (cPanel)

0. **PHP version:** cPanel > MultiPHP Manager. The domain should use PHP 8.1 or newer.
1. **Database:** cPanel > Database Wizard (older cPanel: MySQL Databases). Create a database and a user, then give the user ALL PRIVILEGES on the database.
2. **Table:** cPanel > phpMyAdmin. Select the database, choose Import, and upload `schema.sql` (or paste its contents into the SQL tab).
3. **Upload:** cPanel > Git Version Control > Create. Clone URL `https://github.com/Vudum/vpark.git`, Repository Path `public_html/vpark`.
4. **Fix file permissions** (cPanel > Terminal). The Git clone makes files private, and the site shows 404 for every page until you run:
   ```
   cd ~/public_html/vpark && find . -path ./.git -prune -o -type d -exec chmod 755 {} \; -o -type f -exec chmod 644 {} \;
   ```
5. **Config:** copy `config.sample.php` to `config.php` and fill in the database name, user and password. If the password contains `'`, write it as `\'`.
6. **Password:** open `https://lvudum.com/vpark/setup.php`, make a hash, paste it into `config.php` as `owner_pass_hash`.
7. **Delete `setup.php`** from the server.
8. **Log in** at `https://lvudum.com/vpark/` (username `owner` unless you changed it).

## Update an existing server for Daily / Monthly plans

1. **Back up:** phpMyAdmin > select the database > Export > Go.
2. **Database:** phpMyAdmin > Import > choose `migrations/001-monthly.sql`. It only adds empty columns; existing vehicles stay as they are.
3. **Code:** see "Update the live site" below.
4. **Check:** open the dashboard. Old vehicles are under **Not set**; pick Daily or Monthly for each.

If you deploy the code before step 2, the dashboard shows a message asking you to import that file.

## Update the live site after a change

1. On your Mac: commit and push to GitHub.
2. cPanel > Terminal:
   ```
   cd ~/public_html/vpark && git pull && find . -path ./.git -prune -o -type d -exec chmod 755 {} \; -o -type f -exec chmod 644 {} \; && php -l app.php && php -l dashboard.php && php -l index.php
   ```
   This gets the new code, fixes permissions again (or pages show 404), and should print "No syntax errors detected" twice.
3. If the change came with a file in `migrations/`, import it once in phpMyAdmin.

The server's `config.php` is not in Git, so `git pull` never touches it.

## How it works

- **Check in:** enter name, mobile (choose +91 India or +1 USA/Canada), vehicle number and type. The app saves the time and makes a random ticket code.
- **Send:** press "Send on WhatsApp". It opens WhatsApp with the ticket link ready to send. This is free.
- **Customer:** opens the link and sees the live timer, park time and QR code.
- **Plan:** choose Daily, Monthly, or leave it for later. Each vehicle shows on the Daily, Monthly or Not set tab, and you can change the plan anytime from the vehicle's row.
- **Monthly payments:** each monthly vehicle has a due date and a status: Upcoming → Due notice sent → Reminder sent → Paid. "Mark paid" moves the due date one month forward. After each step a WhatsApp message is ready to send, or you can skip it.
- **Delete:** checked-out and ended vehicles have a Delete button. It takes the vehicle off every list (and its ticket link stops working); the record is kept (marked `pay_status = 'deleted'`) until the 60-day clean-up, for future reports.
- **Clean-up:** every vehicle is removed for good 60 days after it checked out or ended, deleted or not. Parked vehicles and active monthly plans are never removed. Change the number in `KEEP_ENDED_DAYS` in `app.php`.
- **Check out:** scan the QR with your phone camera while logged in, or search the vehicle number, then press End.

## Files

| File | What it does |
|---|---|
| `index.php` | Public home page |
| `dashboard.php` | Owner dashboard: check in, list, search, end |
| `t.php` | Ticket page for the customer (owner also sees End) |
| `login.php`, `logout.php` | Owner login |
| `app.php` | Database, helpers, WhatsApp message |
| `assets/` | Styles and timer script (`home.css` is the home page) |
| `assets/img/` | Home page photos. Replace these files to change the pictures |

The home page phone number is on line 7 of `index.php` (a demo number for now).
| `schema.sql` | Database table (new installs) |
| `migrations/001-monthly.sql` | One-time update: monthly plans |

## Later

- **Paid SMS:** India needs DLT registration and a provider (MSG91, Fast2SMS, Twilio). Add the API call in `send_sms()` in `app.php`.
- Never upload `config.php` to GitHub (it is in `.gitignore`).
- **Upgrading from the +91-only version:** run this once in phpMyAdmin > SQL:
  `ALTER TABLE parkings MODIFY phone VARCHAR(15) NOT NULL; UPDATE parkings SET phone = CONCAT('91', phone) WHERE CHAR_LENGTH(phone) = 10;`
