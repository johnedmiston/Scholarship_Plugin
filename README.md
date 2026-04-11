# Moodle Scholarship Plugin

This repository contains two Moodle 5.1 plugins that work together:

- `local/scholarship`: issues, emails, redeems, revokes, and expires scholarship codes.
- `availability/condition/scholarship`: adds a Restrict access condition so quizzes/exams can unlock when the student has an active scholarship.

The original design brief is in `docs/moodle-scholarship-plugin.md`.

## Development Bootstrap

The repo includes a Docker-based Moodle development scaffold. It keeps Moodle core in `.dev/moodle` and symlinks these plugins into the correct Moodle plugin directories.

The bootstrap script runs `scripts/link-plugins.sh` for you. You only need to run `scripts/link-plugins.sh` manually if you already have a Moodle checkout and want to relink these plugins into it.

The Docker setup also bind-mounts this repo's plugin source directories into the container so those symlinks resolve correctly inside Moodle.

```bash
./scripts/bootstrap-moodle.sh
docker compose up -d
docker compose exec web php admin/cli/install.php \
  --wwwroot=http://localhost:8080 \
  --dataroot=/var/www/moodledata \
  --dbtype=mariadb \
  --dbhost=db \
  --dbname=moodle \
  --dbuser=moodle \
  --dbpass=moodle \
  --fullname="Scholarship Dev" \
  --shortname="Scholarship" \
  --adminuser=admin \
  --adminpass='Admin123!' \
  --adminemail=admin@example.com \
  --non-interactive \
  --agree-license
docker compose exec web php admin/cli/upgrade.php --non-interactive
docker compose exec web php admin/cli/cfg.php --name=smtphosts --set=mailpit:1025
docker compose exec web php admin/cli/cfg.php --name=noreplyaddress --set=noreply@example.com
```

Then visit `http://localhost:8080` and log in with `admin` / `Admin123!`.

Mailpit is available at `http://localhost:8025`. The CLI config above sends Moodle email to Mailpit and sets a valid development no-reply address. Without those settings Moodle may use PHP mail instead of Mailpit, or reject email because `noreply@localhost` is not a valid sender address.

If the Moodle installer reports `!! unicode !!`, the database was created before the MariaDB UTF-8 defaults were applied. For an empty failed install, the simplest fix is to recreate the dev database volume:

```bash
docker compose down -v
docker compose up -d
```

If you want to preserve the existing database, alter the database default instead:

```bash
docker compose exec db mariadb -uroot -proot -e "ALTER DATABASE moodle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

## Linking Plugins Manually

If you already have a Moodle checkout, point `MOODLE_DIR` at it and run the linker:

```bash
MOODLE_DIR=/path/to/moodle ./scripts/link-plugins.sh
```

For Moodle 5.1 checkouts with a `public/` webroot, the script links into:

```text
/path/to/moodle/public/local/scholarship
/path/to/moodle/public/availability/condition/scholarship
```

For older/non-public checkouts, it links into:

```text
/path/to/moodle/local/scholarship
/path/to/moodle/availability/condition/scholarship
```

## Manual Installation

For Moodle 5.1+, plugin directories live below Moodle's webroot, usually `public/`:

```bash
cp -R local/scholarship /path/to/moodle/public/local/scholarship
cp -R availability/condition/scholarship /path/to/moodle/public/availability/condition/scholarship
php /path/to/moodle/admin/cli/upgrade.php --non-interactive
```

If your Moodle checkout does not use a `public/` directory, copy the plugins to `/path/to/moodle/local/scholarship` and `/path/to/moodle/availability/condition/scholarship` instead.

## Moodle Setup

1. Go to Site administration -> Plugins -> Local plugins -> Scholarship Manager.
2. Confirm the inactivity, unredeemed-code, and warning-day settings.
3. Go to Site administration -> Server -> Scheduled tasks and confirm `Expire scholarship codes` is enabled.
4. On each paid quiz/exam, configure Restrict access to match `ANY` of payment access or `Scholarship` access.

## Quality Checks

The repository is wired for Moodle-native plugin QA:

- PHP syntax checks run inside the Moodle Docker PHP container.
- PHPCS uses the stricter `moodle-extra` ruleset through `moodlehq/moodle-cs`.
- PHPMD runs a Moodle-tuned maintainability ruleset over both plugins.
- PHPUnit runs through Moodle's own test bootstrap.
- Behat is configured for Moodle acceptance tests, with Selenium available for future JavaScript scenarios.

Set up the tooling and Moodle test sites:

```bash
./scripts/setup-quality.sh
```

Run the default checks:

```bash
./scripts/check-quality.sh
```

Run the Behat smoke scenarios as well:

```bash
RUN_BEHAT=1 ./scripts/check-quality.sh
```

The setup script adds the local PHPUnit and Behat settings to `.dev/moodle/config.php`.
Because `.dev/` is ignored, rerun `./scripts/configure-moodle-tests.sh` after recreating the Moodle checkout.

## License

This project is released under the GNU General Public License v3.0 or later. See [`LICENSE`](LICENSE) for the full license text.

Copyright &copy; 2026 Cybermissions.

Cybermissions is a Christian nonprofit using computers and the Internet to support evangelism, discipleship, theological training, counseling, and leadership development. Learn more at [Cybermissions.org](https://cybermissions.org/).
