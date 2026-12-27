# Odin Domain Monitor

## Disclaimer

Odin started as an example project for the [Maelstrom CMS Toolkit](https://www.maelstrom-cms.com/), and no longer uses it.

It is not a final release - it's an in-house tool which we use to provide basic monitoring with email alerts that receives regular bug fixes and new features as/when we need them internally.

We're simply open-sourcing it to allow others that might find it useful to use to use, we don't provide any support SLAs, however if bugs are found we'll investigate when we can, and if there's feature requests we'll consider. Pull Requests for new features/bug fixes are welcome, however we recommend opening an issue and discussing them before spending time doing it.

It needs PHP 8.4 or newer and Node.js 22.12 or newer. We run on nginx but would work on apache 2.4+. The tests run with `php artisan test`.

## What is it?

Odin is a domain monitoring tool which has the following monitors:

-   OpenGraph extraction.
-   Uptime Monitoring with response-time graph and e-mail notifications.
-   Downtime event tracking with duration.
-   SSL Certificate grading via SSL Labs.
-   SSL Health Monitoring with expiry and e-mail notifications.
-   Robots.txt Monitoring to email changes for review - No more accidentally blocking your website.
-   Basic DNS Monitoring to detect name-server and primary A Records changes
-   Cron job Schedule Monitoring - Ping the API before and after your jobs run to check they're running on schedule.
-   Website Crawling with Error Reporting - Crawls SSR websites and reports on 404s, errors, mixed-content warnings etc etc, if it appears in the browser console it will appear in here.

## Notifications Fired

-   CertificateHasExpired
-   CertificateIsExpiring
-   CertificateIsInvalid
-   CertificateIsWeak
-   CertificateWillExpire
-   VisualDifferenceFound
-   DnsHasChanged
-   RobotsHasChanged
-   WebsiteIsBackUp
-   WebsiteIsDown
-   BrowserMessageDetected

## Installing

-   git clone the repository
-   composer install
-   npm install
-   copy .env.example to .env and modify the settings
-   php artisan key:generate
-   php artisan migrate
-   php artisan storage:link
-   npm run build (or npm run dev, while working on the interface)

For the scans to run, add Laravel's scheduler to your crontab: `* * * * * cd /path/to/odin && php artisan schedule:run`

There is a step by step guide for [Ubuntu](docs/INSTALLATION_UBUNTU.md).

You can then visit the webpage and / register to create an account.

By default the Jobs are able to be queued and executed by a queue worker/horizon - We use horizon, but you can configure/protect this however you need.

### With Docker

Put the secrets in a `.env` file next to `docker-compose.yml`, then start it with `docker compose up -d --build` and open http://localhost:8080.

```sh
echo "APP_KEY=base64:$(openssl rand -base64 32)" >> .env
echo "DB_PASSWORD=$(openssl rand -hex 24)" >> .env
echo "REDIS_PASSWORD=$(openssl rand -hex 24)" >> .env
```

Mail only goes to the log until you set `MAIL_DRIVER` and its settings in the same file. The other settings are in `docker-compose.yml`.

## Using the Crawler and the Visual Diff

Both use a headless Chrome, through [spatie/browsershot](https://spatie.be/docs/browsershot) and Puppeteer. Puppeteer and Pixelmatch, which compares the screenshots, are installed by `npm install`, so keep `node_modules` on the server. Chrome itself is a separate download:

```sh
npx puppeteer browsers install chrome
```

On a Linux server, Chrome also needs [some system libraries](https://pptr.dev/troubleshooting#chrome-doesnt-launch-on-linux).

These optional settings go in `.env`:

| Setting | Use it when |
| --- | --- |
| `BROWSER_CHROME_PATH` | you want to use a Chrome or Chromium that is already installed |
| `BROWSER_NODE_PATH` | `node` is not on the path of the queue worker or the web server |
| `BROWSER_NO_SANDBOX=true` | Chrome's sandbox can't start, as in most containers |

## SSL grades

The grades come from [SSL Labs](https://www.ssllabs.com/). Set `SSLLABS_EMAIL` to an address that you registered with them to use the current version of their API; without it, the older one is used.

## Updating from the Laravel 7 version

Back up the database first. The move has not been tried on a database with real data.

-   Install PHP 8.4 or newer and Node.js 22.12 or newer, then run `composer install --no-dev`, `npm install`, `npm run build` and `php artisan migrate`. The compiled files in `public` are no longer part of the repository, so the build step is needed.
-   Everyone has to sign in again.
-   If you used the `APP_KEY` from the old `docker-compose.yml`, make a new one. It was public.

With Docker, save the database before you update, using the old password:

```sh
docker exec odin-db mariadb-dump -u odin -p'<old password>' odin > odin.sql
```

`docker-compose.yml` no longer contains any secrets, so create the `.env` file described above. An existing database keeps its old password: put that one in `DB_PASSWORD`, and change it in MariaDB as well if it was the public one from the old file.

## Deploying

Deploying the project is very similar to installing it, the steps will differ depending on your hosting environment, there's plenty of tutorials online about how to deploy onto various platforms: https://www.google.com/search?q=how+to+deploy+laravel%20project

## Screenshots

### Creating an account

![register](https://user-images.githubusercontent.com/1094740/66187514-d5465400-e67c-11e9-8582-08d2aa331daa.png)

### Logging in

![login](https://user-images.githubusercontent.com/1094740/66187512-d5465400-e67c-11e9-9c2e-8b81e58ec73a.png)

### Editing your profile

![profile](https://user-images.githubusercontent.com/1094740/66187513-d5465400-e67c-11e9-9a54-133c4e270eb2.png)

### Creating a monitor

![create](https://user-images.githubusercontent.com/1094740/66187508-d4adbd80-e67c-11e9-922b-501156069934.png)

### Editing a monitor

![edit](https://user-images.githubusercontent.com/1094740/66187510-d4adbd80-e67c-11e9-95ed-4ee3bd77f591.png)

### Viewing all monitors

![listing](https://user-images.githubusercontent.com/1094740/66187511-d5465400-e67c-11e9-95af-e15f89e7f5e8.png)

### Viewing a report/monitor

![report](https://user-images.githubusercontent.com/1094740/66187515-d5465400-e67c-11e9-9a37-081b841ae11c.png)
