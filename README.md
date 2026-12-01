# VPark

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

1. **Database:** cPanel > MySQL Databases. Create a database and a user, then add the user to the database with all privileges.
2. **Table:** cPanel > phpMyAdmin. Select the database, choose Import, and upload `schema.sql`.
3. **Upload:** put this folder in `public_html/vpark`.
4. **Config:** copy `config.sample.php` to `config.php` and fill in the database name, user and password.
5. **Password:** open `https://lvudum.com/vpark/setup.php`, make a hash, paste it into `config.php` as `owner_pass_hash`.
6. **Delete `setup.php`** from the server.
7. **Log in** at `https://lvudum.com/vpark/` (username `owner` unless you changed it).

## Update an existing server for Daily / Monthly plans

1. **Back up:** phpMyAdmin > select the database > Export > Go.
2. **Database:** phpMyAdmin > Import > choose `migrations/001-monthly.sql`. It only adds empty columns; existing vehicles stay as they are.
3. **Code:** push to Git, then deploy in cPanel (keep the server's `config.php`).
4. **Check:** open the dashboard. Old vehicles are under **Not set**; pick Daily or Monthly for each.

If you deploy the code before step 2, the dashboard shows a message asking you to import that file.

## How it works

- **Check in:** enter name, mobile (choose +91 India or +1 USA/Canada), vehicle number and type. The app saves the time and makes a random ticket code.
- **Send:** press "Send on WhatsApp". It opens WhatsApp with the ticket link ready to send. This is free.
- **Customer:** opens the link and sees the live timer, park time and QR code.
- **Plan:** choose Daily, Monthly, or leave it for later. Each vehicle shows on the Daily, Monthly or Not set tab, and you can change the plan anytime from the vehicle's row.
- **Monthly payments:** each monthly vehicle has a due date and a status: Upcoming → Due notice sent → Reminder sent → Paid. "Mark paid" moves the due date one month forward. After each step a WhatsApp message is ready to send, or you can skip it.
- **Check out:** scan the QR with your phone camera while logged in, or search the vehicle number, then press End.

## Files

| File | What it does |
|---|---|
| `index.php` | Owner dashboard: check in, list, search, end |
| `t.php` | Ticket page for the customer (owner also sees End) |
| `login.php`, `logout.php` | Owner login |
| `app.php` | Database, helpers, WhatsApp message |
| `assets/` | Styles and timer script |
| `schema.sql` | Database table (new installs) |
| `migrations/001-monthly.sql` | One-time update for an existing database |

## Later

- **Paid SMS:** India needs DLT registration and a provider (MSG91, Fast2SMS, Twilio). Add the API call in `send_sms()` in `app.php`.
- **Clean-up:** to delete data older than 6 months, run in phpMyAdmin:
  `DELETE FROM parkings WHERE out_at IS NOT NULL AND out_at < UNIX_TIMESTAMP() - 180*86400;`
- Never upload `config.php` to GitHub (it is in `.gitignore`).
- **Upgrading from the +91-only version:** run this once in phpMyAdmin > SQL:
  `ALTER TABLE parkings MODIFY phone VARCHAR(15) NOT NULL; UPDATE parkings SET phone = CONCAT('91', phone) WHERE CHAR_LENGTH(phone) = 10;`
