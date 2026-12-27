## Odin installation guide for Ubuntu 24.04 LTS

This has been written for Ubuntu 24.04 LTS, but will likely work for future versions as well.
Installations for Debian will be fairly similar as well.

All commands should be run as root or with sudo.

### Odin
#### Add PHP and MariaDB repositories
- `apt -y install software-properties-common curl`
- `LC_ALL=C.UTF-8 add-apt-repository -y ppa:ondrej/php`
- `curl -sS https://downloads.mariadb.com/MariaDB/mariadb_repo_setup | sudo bash`
- `apt update`

#### Install PHP and dependencies
- `apt install -y php8.5-{cli,fpm,curl,intl,mbstring,mysql,xml,zip}`

#### Node.js setup
- `curl -fsSL https://deb.nodesource.com/setup_24.x | sudo -E bash -`

#### Install dependencies
- `apt install -y curl unzip git nodejs nginx mariadb-server`

#### Install Composer
- `curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer`

#### Clone Odin from GitHub
- `cd /var/www`
- `git clone https://github.com/TheTechNetwork/odin-ttn-.git odin`
- `cd /var/www/odin`

#### Run Composer to install required dependencies
- `composer install --no-dev`

#### Run npm to install required Node.js dependencies
- `npm install`

#### Set up the database
- `mysql -u root -p`

> **Note:** If you just installed MySQL, and did not set up a password, you can just press enter when it asks for a password.

- `USE mysql;`
- `CREATE USER 'odin'@'127.0.0.1' IDENTIFIED BY 'somePassword';`

> **Note:** Replace `somePassword` here with your own password.

- `CREATE DATABASE odin;`
- `GRANT ALL PRIVILEGES ON odin.* TO 'odin'@'127.0.0.1' WITH GRANT OPTION;`
- `FLUSH PRIVILEGES;`
- `exit;`

#### .env File
- `cp .env.example .env`

> **Note:** You should modify this file to match what you need, and the details you set for the MySQL database.

#### Generate an application key
- `php artisan key:generate`

#### Link the storage directory
- `php artisan storage:link`

#### Set up the database
- `php artisan migrate`

#### Build the web interface
- `npm run build`

## Webserver configuration

> **Note:** This guide uses NGINX. Apache2 will probably work too.

#### Set required permissions
- `chown -R www-data:www-data /var/www/odin`
- `chmod -R u+rw /var/www/odin`

#### Set NGINX to start on boot
- `systemctl enable nginx`

#### NGINX configuration


> **Note:** You should change this file to work for your situation. For SSL, see NGINX guides on this topic :)  

Paste the following in `/etc/nginx/sites-available/odin.conf`

```
server {
    listen 80;
    server_name example.com;
    root /var/www/odin/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}

```
- Enable the configuration: `ln -s /etc/nginx/sites-available/odin.conf /etc/nginx/sites-enabled/odin.conf`
- Restart NGINX: `systemctl restart nginx`

## Running the scans

#### Schedule
- Add this line with `crontab -u www-data -e`: `* * * * * cd /var/www/odin && php artisan schedule:run >> /dev/null 2>&1`

#### Queue
By default every scan runs inside the schedule or the web page that asks for it. With Redis they run in the background instead.

- `apt install -y redis-server`
- Set `QUEUE_CONNECTION=redis` and `HORIZON_ENABLED=true` in `.env`
- Paste the following in `/etc/systemd/system/odin.service`

```
[Unit]
Description=Odin queue workers
After=network.target redis-server.service mariadb.service

[Service]
User=www-data
WorkingDirectory=/var/www/odin
ExecStart=/usr/bin/php artisan horizon
Restart=always

[Install]
WantedBy=multi-user.target
```

- `systemctl daemon-reload`
- `systemctl enable --now odin`

## Using the Crawler and the Visual Diff

Both need Chrome. Google's own package brings the system libraries it needs with it.

- `curl -fsSLO https://dl.google.com/linux/direct/google-chrome-stable_current_amd64.deb`
- `apt install -y ./google-chrome-stable_current_amd64.deb`
- Set `BROWSER_CHROME_PATH=/usr/bin/google-chrome` in `.env`

## Updating

- `git pull`
- `composer install --no-dev`
- `npm install`
- `npm run build`
- `php artisan migrate`
- `php artisan horizon:terminate`, if you use the queue
