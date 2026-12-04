# Enabel Coding Standard

A CLI tool to initialize coding standards configuration for PHP/Symfony projects. Generates ready-to-use configuration files for code quality tools, CI/CD pipelines, and development environments.

## Installation

```bash
composer require enabel/coding-standard --dev
```

## Usage

### Interactive Mode

Run the init command without options for interactive configuration:

```bash
vendor/bin/coding-standard init
```

You'll be prompted to configure:
- Project name and PHP version
- Symfony project or not (detected from `composer.json`)
- MariaDB version (MariaDB is the only database supported)
- Code quality tools (PHP-CS-Fixer, PHPStan, Rector, PHPUnit)
- GitHub Actions CI

### Non-Interactive Mode

Use CLI options for automated setup:

```bash
vendor/bin/coding-standard init \
    --project-name=my-project \
    --php-version=8.5 \
    --symfony \
    --database-version=11.8 \
    --no-interaction
```

### CLI Options

| Option | Description | Default |
|--------|-------------|---------|
| `--project-name` | Project name | Current directory name |
| `--php-version` | PHP version (8.4, 8.5) | 8.5 |
| `--symfony` / `--no-symfony` | Symfony project | detected from `composer.json` |
| `--database` / `--no-database` | Configure a MariaDB database (Symfony projects only) | yes |
| `--database-version` | MariaDB version (12.3, 11.8, 11.4) | 11.8 |
| `--ci` / `--no-ci` | Include GitHub Actions CI | yes |
| `--php-cs-fixer` / `--no-php-cs-fixer` | Include PHP-CS-Fixer | yes |
| `--phpstan` / `--no-phpstan` | Include PHPStan | yes |
| `--phpstan-level` | PHPStan level (6-9 or max) | max |
| `--rector` / `--no-rector` | Include Rector | yes |
| `--phpunit` / `--no-phpunit` | Include PHPUnit config | yes |
| `--makefile` / `--no-makefile` | Include Makefile | yes |
| `--src-path` | Source directory path | src |
| `--tests-path` | Tests directory path | tests |
| `--force` | Overwrite existing files | no |
| `--skip-existing` | Skip existing files | no |
| `--output-dir` | Output directory | . |

## Generated Files

### Code Quality Tools

| File | Description |
|------|-------------|
| `.php-cs-fixer.dist.php` | PHP-CS-Fixer configuration |
| `phpstan.neon` | PHPStan configuration |
| `rector.php` | Rector configuration |
| `phpunit.dist.xml` | PHPUnit configuration |
| `tools/php-cs-fixer/composer.json` | Isolated PHP-CS-Fixer dependencies |
| `tools/phpstan/composer.json` | Isolated PHPStan dependencies |
| `tools/rector/composer.json` | Isolated Rector dependencies |

### CI

| File | Description |
|------|-------------|
| `.github/workflows/ci.yml` | GitHub Actions workflow (validate, audit, lint, analyze, test) |
| `.github/ci/Dockerfile` | CI image, built and pushed to GHCR |

Update an existing project's CI with `vendor/bin/coding-standard ci:update`, or add it with `ci:add`.
Both detect the PHP version, the tools and the MariaDB version (`compose.yaml`) of the project.

### Development Environment

Symfony projects run with the Symfony CLI web server; Docker Compose only provides the services.

| File | Description |
|------|-------------|
| `compose.yaml` | Services: MariaDB, Redis |
| `compose.override.yaml` | Local ports, Mailpit, phpMyAdmin |
| `.symfony.local.yaml` | Symfony CLI: starts Docker Compose and the Messenger worker |
| `Makefile` | Development commands |

## Database Support

**MariaDB is the only database supported.** Only versions still supported by
[Upsun](https://developer.upsun.com/docs/add-services/mysql) are offered:

| Versions | Default |
|----------|---------|
| 12.3, 11.8, 11.4 | 11.8 (LTS — 12.3 is a short-term rolling release) |

When a database is configured:
- the CI workflow includes a MariaDB service container and installs `pdo_mysql`
- `DATABASE_URL` is set for Doctrine in CI; locally the Symfony CLI exposes it from Docker Compose

## Post-Installation

After running `init`:

### 1. Install Tool Dependencies

```bash
composer install -d tools/php-cs-fixer
composer install -d tools/phpstan
composer install -d tools/rector
```

Or use the Makefile:

```bash
make install
```

### 2. Start the Environment (Symfony projects)

```bash
make run    # docker compose up -d && symfony server:start -d
```

The Symfony CLI reads the Docker Compose services and exposes `DATABASE_URL`, `REDIS_URL` and
`MAILER_DSN` to the application: no `.env.local` is needed for them.

## Available Make Commands

| Command | Description |
|---------|-------------|
| `make help` | Show available commands |
| `make install` | Install all dependencies |
| `make run` | Start Docker services and the Symfony server |
| `make lint` | Run all linters |
| `make analyze` | Run static analysis |
| `make test` | Run tests |
| `make ci` | Run full CI pipeline |
| `make csf` | Check code style |
| `make csf-fix` | Fix code style |
| `make stan` | Run PHPStan |
| `make rector` | Check Rector (dry-run) |
| `make rector-fix` | Apply Rector fixes |

## License

MIT
