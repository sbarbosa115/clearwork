# Clearwork

Proof-of-concept website for Clearwork, a consultancy that fixes business problems with software and AI.

- **Landing page**: a static page (`public/index.html`) with a "book a call / join early access" form.
- **Backend**: a small Symfony 7.4 LTS app that saves each form submission to MySQL and emails you.
- **Admin**: a password-protected page at `/admin` to list, search, filter, update and delete contacts, and export them to CSV.

It is built to run on ordinary cPanel shared hosting (for example Namecheap Stellar plans).

## What's where

| Path | What it is |
| --- | --- |
| `public/index.html` | Landing page. The form posts to `/lead`. |
| `public/thanks.html` | Thank-you page for visitors with JavaScript turned off. |
| `public/.htaccess` | Apache rules: forces HTTPS, serves the static page, routes `/lead` and `/admin` to Symfony. |
| `src/Controller/LeadController.php` | Receives the form: validation, honeypot spam trap, rate limit (5 per IP per 10 min), save, email. |
| `src/Controller/Admin/LeadAdminController.php` | Admin list, detail/edit, delete and CSV export. |
| `src/Entity/Lead.php` | The contact record (table `leads`). |
| `migrations/` | Database migrations. |
| `database/schema.sql` | The same schema as plain SQL, for importing with phpMyAdmin. |
| `.github/workflows/build.yml` | Builds a ready-to-upload zip with all dependencies included. |

## Requirements

- PHP 8.2 or newer with `pdo_mysql`, `ctype` and `iconv` (all standard on cPanel).
- A MySQL or MariaDB database.

## Deploy to cPanel

### 1. Buy the domain on Namecheap and point it at your hosting

- **Hosting also at Namecheap:** buy the domain, then in the Namecheap dashboard choose your hosting plan and add the domain (or pick it as the main domain when you order hosting). DNS is set up for you.
- **Hosting somewhere else:** in Namecheap go to **Domain List → Manage → Nameservers**, choose **Custom DNS**, and enter the nameservers your host gave you. Changes take from a few minutes to a few hours.

Once the domain points at the server, cPanel's **SSL/TLS Status → Run AutoSSL** issues a free HTTPS certificate.

### 2. Pick the PHP version

cPanel → **Select PHP Version** (or **MultiPHP Manager**) → choose **8.2** or newer for the domain.

### 3. Create the database

1. cPanel → **MySQL Databases**.
2. Create a database (cPanel names it like `cpuser_clearwork`).
3. Create a user with a strong password.
4. **Add User To Database** and tick **All Privileges**.
5. Note the server version from **phpMyAdmin** (home screen, "Server version"), for example `10.6.21-MariaDB` or `8.0.39`.

### 4. Get the code onto the server

Easiest without a terminal:

1. On GitHub open **Actions → Build cPanel package**, open the latest run on `main`, and download the **clearwork-cpanel** artifact. Unzip it once to get `clearwork-cpanel.zip`.
2. cPanel → **File Manager**. In your home folder (next to `public_html`, **not inside it**) create a folder `clearwork`, upload the zip into it and **Extract**.

With cPanel **Terminal** or SSH you can instead run `git clone https://github.com/sbarbosa115/clearwork.git ~/clearwork && cd ~/clearwork && composer install --no-dev --optimize-autoloader`.

Keeping the app outside `public_html` means your settings, code and dependencies can't be downloaded from the web. Only the `public/` folder is served.

### 5. Point the website at `clearwork/public`

Pick one:

- **Domain document root (best).** cPanel → **Domains**, click **Manage** for your domain, and set the document root to `clearwork/public`. Most hosts allow this for addon domains. Some hosts don't allow it for the account's main domain; use the next option there.
- **Symlink (main domain).** In cPanel **Terminal**:
  ```bash
  mv ~/public_html ~/public_html.bak
  ln -s ~/clearwork/public ~/public_html
  ```
  If you have no Terminal, ask your host's support to create that symlink. It's a common request.

### 6. Configure the app

In File Manager, inside `clearwork/`, create a file named `.env.local` (enable **Settings → Show Hidden Files** to see it) with:

```dotenv
APP_ENV=prod
APP_SECRET=put-a-random-32-character-string-here

DATABASE_URL="mysql://DB_USER:DB_PASSWORD@localhost:3306/DB_NAME?serverVersion=10.6.21-MariaDB&charset=utf8mb4"

# A mailbox you create in cPanel > Email Accounts, used to send the alerts.
MAILER_DSN="smtp://website%40yourdomain.com:MAILBOX_PASSWORD@mail.yourdomain.com:465"
MAILER_FROM=website@yourdomain.com
LEAD_NOTIFY_TO=you@yourdomain.com

ADMIN_USERNAME=sergio
ADMIN_PASSWORD_HASH='$2y$13$...paste the hash here...'
```

Notes:

- Use the real `serverVersion` from step 3. If your DB password has special characters (`@ : / ? #`), URL-encode them (for example `@` becomes `%40`). The same applies to the `@` in the SMTP username, as shown.
- `APP_SECRET`: any random string, for example from a password manager.
- **Admin password hash:** run `php bin/console security:hash-password` (in cPanel Terminal from `~/clearwork`, or on any computer with PHP and this repo) and paste the `$2y$...` value. Keep it in **single quotes**, because the `$` signs would otherwise be read as variables.
- If SMTP is a hassle, `MAILER_DSN=sendmail://default` uses the server's own mail. It's simpler but more likely to land in spam.

### 7. Create the table

- **With Terminal:** `cd ~/clearwork && php bin/console doctrine:migrations:migrate --no-interaction`
- **Without Terminal:** cPanel → **phpMyAdmin**, select your database, **Import**, and upload `database/schema.sql`.

### 8. Check it

1. Open your domain. The landing page should load over HTTPS.
2. Submit the form. You should see the thank-you message and get an alert email.
3. Open `https://yourdomain.com/admin`, sign in, and you'll see the contact.

If you see an error page, check `clearwork/var/log/prod.log`.

## Updating the site later

- **Only the landing page text changed:** upload the new `public/index.html` over the old one.
- **Code changed:** download the new zip from Actions and extract it over `~/clearwork` (your `.env.local` isn't in the zip, so it's kept). Then delete the `clearwork/var/cache` folder. If the change added a migration, run step 7 again (Terminal) or import the new SQL it comes with.

## Admin features

- List of all contacts, newest first, with counts per status.
- Search by name, email, company, message or notes; filter by status (New, Contacted, Qualified, Won, Lost).
- Contact page with all details, a status dropdown and private notes.
- Delete a contact.
- **Export CSV** of the current search/filter (opens in Excel or Google Sheets).

Security: one admin account from `.env.local` with a hashed password, CSRF protection on every form, login lockout after 5 failed attempts per minute, and the whole `/admin` area is marked `noindex`.

## Local development

Needs PHP 8.2+, Composer and MySQL/MariaDB.

```bash
composer install
cp .env .env.local   # then set APP_SECRET (any random string), DATABASE_URL, ADMIN_USERNAME, ADMIN_PASSWORD_HASH
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php -S 127.0.0.1:8000 -t public public/index.php
```

Then open http://127.0.0.1:8000. Emails are discarded locally (`MAILER_DSN=null://null`). On `localhost` the form only shows a "preview version" message; use `127.0.0.1` to test real submissions.
