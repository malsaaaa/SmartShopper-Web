# SmartShopper Web

**A Laravel web app for comparing product and grocery prices across Malaysian retailers, with shopping lists, a Gemini chatbot, a Telegram bot and an admin dashboard.**

SmartShopper collects prices from retailer websites with Python scrapers, stores them in MySQL, and lets shoppers search, compare prices and plan a shopping budget. This is the web version of the project. The Flutter mobile app is in [smartshopper-mobile](https://github.com/malsaaaa/smartshopper-mobile).

**Live demo:** [smartshopper-demo.onrender.com](https://smartshopper-demo.onrender.com/). Log in as `student@test.com` / `password`. It runs on Render's free plan, so the first visit after a quiet period can take up to a minute, and data resets on every restart (see [Deploy a live demo on Render](#deploy-a-live-demo-on-render)).

## Screenshots

### For shoppers

| Marketplace | Search results |
| :---: | :---: |
| <img src="docs/screenshots/home.png" alt="Marketplace home page" width="440"> | <img src="docs/screenshots/search.png" alt="Product search results" width="440"> |

| Product page with a price alert | Budget plan with spending warning |
| :---: | :---: |
| <img src="docs/screenshots/product.png" alt="Product page with offers, price alert and price history" width="440"> | <img src="docs/screenshots/budget-plan.png" alt="Budget plan page" width="440"> |

<p align="center">
  <img src="docs/screenshots/chatbot.png" alt="Gemini shopping assistant chat widget" width="620">
</p>

### On a phone

| Search results | Navigation menu |
| :---: | :---: |
| <img src="docs/screenshots/mobile-search.png" alt="Search results on a phone" width="240"> | <img src="docs/screenshots/mobile-menu.png" alt="Mobile navigation menu" width="240"> |

### For admins

| Dashboard with the section menu | Products |
| :---: | :---: |
| <img src="docs/screenshots/admin-dashboard.png" alt="Admin dashboard" width="440"> | <img src="docs/screenshots/admin-products.png" alt="Admin product list" width="440"> |

<p align="center">
  <img src="docs/screenshots/admin-scraper-settings.png" alt="Scraper settings page" width="620">
</p>

*Screenshots use the demo seed data, which has no product photos, so placeholders show. They were taken on a local install.*

---

## Features

### For shoppers
- **Price comparison.** Search a product and see its price at each retailer, with links to the retailer's page.
- **Search.** Every word you type must match a product's name or category. Filter by category, sort by best match, lowest price, biggest saving or name, and add the cheapest offer to your plan. Live Shopee results are fetched only when you click "Search Shopee", so a slow crawler never delays the page.
- **Shopping and budget lists.** Add items with quantities, notes, wishlist marks and photos, set a spending limit, and watch the running total. Lists can be shared with other users.
- **Price alerts.** Set a target price on a product page. When the lowest price reaches it, you get a Telegram message (if your account is linked) or an email. Alerts are checked hourly by `php artisan alerts:check` and re-arm if the price rises again.
- **Price reports.** Report a wrong or outdated price. Admins review the reports.
- **AI shopping assistant.** A chat widget powered by Google Gemini (`gemini-2.0-flash`) with saved conversations.
- **Telegram bot.** Log in with a Telegram link, check your list and prices, see trending products and deals, and receive a warning when your spending goes over your budget limit.
- **Accounts.** Registration, email verification, password reset, profile page and profile picture (Laravel Breeze).

### For admins
- A section menu on every page, with a count of pending price reports.
- Manage **products**, **retailers** (with logos), and **prices**. Deleting a product or price asks for confirmation.
- Review **price reports** and update their status.
- Manage **users**, including who is an admin (with a confirmation before a role changes).
- **Scraper settings:** turn automatic scraping on or off, choose the frequency and time, and see the last run's status.

### Data collection
- Python scrapers for **Mydin**, **Lotus's**, **Shopee** and **Lazada**, run by the Laravel scheduler through `php artisan scraper:run`.
- Several scraping back ends for hard-to-scrape pages: Selenium and undetected Chrome, Playwright, [Apify](https://apify.com/) and [Firecrawl](https://www.firecrawl.dev/).
- Import and clean-up commands for prices (see [Artisan commands](#artisan-commands)).
- Sample product data in the JSON files at the project root, loaded by the database seeders.

### Public JSON API

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/products/search?q=...` | Search products |
| `GET` | `/api/products/all` | All products |
| `GET` | `/api/products/category/{category}` | Products in a category |

## Tech stack

| Layer | Technology |
| :--- | :--- |
| Backend | PHP 8.1+, Laravel 10, Laravel Breeze, Sanctum |
| Database | MySQL |
| Front end | Blade templates, Tailwind CSS, Alpine.js, Vite |
| Scraping | Python 3.8+: Selenium, undetected-chromedriver, Playwright, BeautifulSoup, Apify client, Firecrawl |
| AI | Google Gemini API |
| Bot | Telegram Bot API (webhook) |
| Tests | PHPUnit |

## Project structure

```
SmartShopper-Web/
├── app/
│   ├── Console/Commands/      # scraper:run, prices:import and other Artisan commands
│   ├── Http/Controllers/      # Budget, Chat, Telegram bot, Admin, Price report, Product search
│   ├── Models/                # Product, Retailer, Price, ShoppingList, Chat, ScraperSetting ...
│   └── Services/              # Scraping helper services
├── database/
│   ├── migrations/            # Schema
│   └── seeders/               # Users, retailers, products and sample prices
├── resources/views/           # Blade views: dashboard, search, budget list, chat, admin
├── routes/                    # web.php and api.php
├── scrapers/                  # Python scrapers (see scrapers/README.md)
├── docs/                      # Setup notes for the chatbot, scheduler and Telegram bot
├── tests/                     # PHPUnit feature and unit tests
├── Dockerfile, docker/        # Image and start script for the Render demo
├── render.yaml                # Render blueprint for the demo site
├── firecrawl_mcp_server.py    # Firecrawl helper used by the Shopee scraper
├── *.json                     # Sample scrape results used as seed data
└── requirements.txt           # Python dependencies
```

## Getting started

### Requirements
- PHP 8.1 or newer with the usual Laravel extensions, and [Composer](https://getcomposer.org/)
- MySQL 8
- Node.js 18+ and npm
- Python 3.8+ (only for scraping)
- Google Chrome (for the Selenium scrapers)

### Install

```bash
git clone https://github.com/malsaaaa/SmartShopper-Web.git
cd SmartShopper-Web

composer install
npm install
pip install -r requirements.txt
```

### Configure

Copy the environment file and create an app key:

```bash
cp .env.example .env          # on Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

Edit `.env`: set the `DB_*` values for your MySQL database and `APP_NAME`. Optional keys, all of which you should keep out of version control:

```env
GEMINI_API_KEY=            # AI chat
TELEGRAM_BOT_TOKEN=        # Telegram bot
TELEGRAM_WEBHOOK_URL=
TELEGRAM_WEBHOOK_SECRET=     # optional: Telegram sends it with each webhook call and the app rejects calls without it
MAIL_MAILER=               # price alert emails (set MAIL_* for your SMTP server)
APIFY_API_TOKEN=           # Apify scraping (optional)
FIRECRAWL_API_KEY=         # Firecrawl scraping (optional)
```

### Set up the database and run

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Open http://localhost:8000. For front-end development, run `npm run dev` in a second terminal.

#### Windows with Laragon

1. Install [Laragon](https://laragon.org/) (Full), start **Apache/Nginx and MySQL**, and use its terminal so `php`, `composer` and `node` are on the path.
2. Clone the repo into `C:\laragon\www` (or anywhere) and run the install steps above.
3. Create a database named `smartshopper` (HeidiSQL or `mysql -u root -e "CREATE DATABASE smartshopper"`), then set `DB_DATABASE=smartshopper`, `DB_USERNAME=root` and an empty `DB_PASSWORD` in `.env`.
4. Run `php artisan migrate --seed`, `npm run build` and `php artisan serve`.
5. If you run PHP 8.5 you will see `PDO::MYSQL_ATTR_SSL_CA` deprecation notices. They are harmless. PHP 8.1 to 8.3 (the Laragon default) avoids them.
6. Calls to Telegram and Gemini skip TLS verification only when `APP_ENV=local`, because Windows PHP often has no CA bundle. Set `curl.cainfo` in `php.ini` if you want verification locally too.

To use the Telegram bot behind a tunnel such as ngrok, set `TELEGRAM_WEBHOOK_URL`, then open `/telegram/set-webhook` while logged in as an admin.

> **The seeders create two demo accounts** (an admin and a student) with simple passwords that appear in `database/seeders/UserSeeder.php`. They are skipped when `APP_ENV=production`. Never keep them on a public server.

### Deploy a live demo on Render

The repository includes a `Dockerfile` and a `render.yaml` blueprint for a free public demo. The demo runs on a SQLite database that is rebuilt and seeded with the sample products every time the service starts, so it needs no database server and no scraper.

1. Push the repository to GitHub.
2. In [Render](https://render.com/), choose **New > Blueprint**, pick this repository, and apply the blueprint. The first build takes several minutes.
3. Open the `onrender.com` address Render shows. Optionally set `APP_KEY` (the output of `php artisan key:generate --show`) in the service's environment so logins survive restarts.

What to expect from a demo deployment:
- The free plan **sleeps after about 15 minutes without traffic**, and the first visit afterwards takes up to a minute to wake it.
- **Data resets on every restart.** Accounts that visitors register disappear. The shopper demo account (`student@test.com` / `password`) is recreated each time. No admin account exists on the demo unless you set the two variables above.
- To get an admin on the demo, set `ADMIN_EMAIL` and `ADMIN_PASSWORD` (at least 8 characters) in the service's environment. The admin is created at each start, so you can log in with the **Admin** option on the login page. Pick your own password and keep it out of the repository.
- The scraper, the Telegram bot, price-alert delivery and the Gemini chat are not set up. Add the keys and a real database if you want them.

For a production site, use a managed MySQL database, remove `DEMO_MODE`, and run the scheduler.

### Run the scraper

```bash
php artisan scraper:run
```

For automatic scraping, run the Laravel scheduler (`php artisan schedule:work` in development, or a cron entry in production) and set the frequency in the admin **Scraper settings** page. If the database is not ready yet, it defaults to a daily run at 02:00 (Asia/Kuala_Lumpur). More details are in [`scrapers/README.md`](scrapers/README.md) and [`docs/SCHEDULER_SETUP.md`](docs/SCHEDULER_SETUP.md).

### Artisan commands

| Command | Purpose |
| :--- | :--- |
| `scraper:run` | Run the Python scraper and import the results |
| `prices:import` | Import scraped prices |
| `prices:parsehub` | Import prices from a ParseHub project |
| `prices:populate-quick` | Quickly fill sample prices |
| `populate:products-prices` | Fill sample products and prices |
| `cleanup:duplicate-prices` | Remove duplicate price rows |

## Documentation

- [Chatbot setup](docs/CHATBOT_SETUP.md)
- [Telegram bot setup](docs/TELEGRAM_BOT_SETUP.md)
- [Scheduler setup](docs/SCHEDULER_SETUP.md)
- [Troubleshooting](docs/TROUBLESHOOTING.md)
- [Scrapers](scrapers/README.md)

## Tests

```bash
php artisan test
```

The suite covers the budget list, price reports, price alerts, admin pages and permissions, demo seeding, search (multi-word queries, filters, sorting), profile pages, the main public pages, login and register form behaviour, and the Telegram security checks. Tests run on an in-memory SQLite database (enable the `pdo_sqlite` PHP extension), so they never touch your MySQL data.

## Limitations

- **Live Shopee search is optional and may return nothing.** It depends on the crawler, which needs the Python dependencies and often gets blocked. The database results always show.
- **Scraping is fragile.** Retailer sites change their layout and use bot detection, so scrapers need maintenance. Shopee in particular is difficult to scrape reliably.
- **Price alerts need the scheduler.** Run `php artisan schedule:work` (or a cron entry) so `alerts:check` runs. Email alerts also need working `MAIL_*` settings.
- **The demo seed has no product photos.** Pages show a placeholder icon until an `image_url` is set for a product.
- The sample JSON files are old snapshots, so their prices are not current.
- Built for Malaysian retailers and Malaysian ringgit.

## Data and scraping notice

Prices are collected from public retailer websites for **academic and demonstration purposes**. This project is not affiliated with or endorsed by Mydin, Lotus's, Shopee or Lazada. Store names and logos belong to their owners. Check each retailer's terms of use before scraping any site, and confirm prices in store or on the retailer's site before buying.

## License

Copyright (c) 2026 malsaaaa. All rights reserved.

This repository is public for viewing and portfolio purposes. No license is granted to copy, modify, distribute or use the code without the author's written permission.
