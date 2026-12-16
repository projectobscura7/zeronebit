# ZeroOneBit

ZeroOneBit is a gear-review website for discovering cameras, lenses, accessories, and other configurable product groups. It combines editorial product pages with taxonomy-based browsing and a cinematic, responsive homepage.

## Features

- Homepage sections and gear groups generated from product-group data
- Camera, lens, accessory, and generic gear archives with filters
- Product pages with specifications, related products, and affiliate links
- Live search, editorial pages, reviews, and HTML/XML sitemaps
- Admin and interactive UI built with Filament and Livewire

## Tech stack

- Laravel 12 and PHP
- Blade, Livewire 3, and Filament 3
- MySQL or SQLite
- Vite, JavaScript, and GSAP

## Local setup

Use PHP 8.4.1 or later, Composer, Node.js, and MySQL. The committed Composer lock file requires PHP 8.4.1 or later.

1. Install PHP and JavaScript dependencies:

   ```sh
   composer install
   npm install
   ```

2. Create the local environment file and application key:

   ```sh
   cp .env.example .env
   php artisan key:generate
   ```

   On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`.

3. Configure the database in `.env`, create the database, and run migrations:

   ```sh
   php artisan migrate
   ```

   The environment example defaults to SQLite. Create `database/database.sqlite` before migrating with SQLite (for example, `New-Item database/database.sqlite -ItemType File` in PowerShell). For MySQL, create a database and set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.

4. Build frontend assets and start the development server:

   ```sh
   npm run build
   php artisan serve
   ```

   Open the URL printed by Laravel, usually `http://127.0.0.1:8000`.

The database, environment file, and generated build output are intentionally not included. Add products and other site content to your local database after setup.
