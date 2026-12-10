# AGENTS.md

Instructions for AI agents working on this project.

## Project Overview

Enabel Coding Standard is a PHP CLI tool that generates configuration files for PHP/Symfony projects. It initializes code quality tools (PHP-CS-Fixer, PHPStan, Rector, PHPUnit), a GitHub Actions CI, and the development environment (Symfony CLI + Docker Compose services, Makefile).

## Language

- Commit messages must be in English
- Conventional commits: `feat:`, `fix:`, `chore:`, `refactor:`, `test:`, `docs:`

## Commands

Everything runs through the Symfony CLI; the Makefile wraps the common tasks.

```bash
make install      # Install dependencies
make test         # Run PHPUnit
make qa           # Code style check + PHPStan + tests
make csf-fix      # Fix code style
make rector       # Rector (dry-run)

# Run the CLI tool from this repository
bin/coding-standard init              # Interactive mode
bin/coding-standard init --no-interaction [options]  # Non-interactive
```

Outside the Makefile, run PHP as `symfony php ...` and Composer as `symfony composer ...`.

## Architecture

**Entry Point:** `bin/coding-standard` → `Application.php` → `InitCommand.php` (`init`, the default command), `CiAddCommand.php` (`ci:add`), `CiUpdateCommand.php` (`ci:update`)

**Core Flow:**
1. `InitCommand` orchestrates the process using Symfony Console
2. `InteractiveIO` handles user input collection (interactive mode)
3. `Configuration` (readonly data class) holds all settings and the supported PHP and MariaDB versions
4. `ExistingConfigDetector` checks for file conflicts
5. Generators produce output files using `TemplateRenderer`

**Generator Pattern:**
- All generators extend `AbstractGenerator` and implement `GeneratorInterface`
- Each generator has `generate(Configuration $config)` and `supports(Configuration $config)` methods
- Templates in `/templates/` directory use PHP's `extract()` + `include` for variable injection

**Generators (src/Generator/):**
- `PhpCsFixerGenerator`, `PhpStanGenerator`, `RectorGenerator`, `PhpUnitGenerator` - Code quality tools
- `GitHubActionsGenerator` - CI pipeline (GitHub Actions is the only CI provider)
- `DockerComposeGenerator`, `MakefileGenerator`, `ComposerScriptsGenerator`, `ToolsGitIgnoreGenerator` - Dev environment
- `AgentsMdGenerator` - `AGENTS.md` for the target project: one shared body (`templates/agents-md-body.tpl`) between markers, written as a new file or merged into an existing `AGENTS.md`; a later run replaces the marked block in place

**Key Classes:**
- `Configuration` - Holds all settings and the supported versions
  - MariaDB is the only database: `databaseVersion` is the MariaDB version, `null` means no database.
    Do not reintroduce MySQL or PostgreSQL.
  - The dev environment is always the Symfony CLI web server with Docker Compose for the services
    (no PHP container, no "local PHP" mode).
  - `MARIADB_VERSIONS` and `PHP_VERSIONS` only list supported versions (see the
    links in the class docblocks); the `DEFAULT_*` constants hold the recommended one (latest LTS for
    MariaDB, not necessarily the latest release). Check the Upsun docs before adding or removing a
    version. `ProjectDetector::parsePhpConstraint()` deliberately still detects PHP 8.3.
- `ConflictResolution` - Enum for handling existing files (`SKIP`, `REPLACE`, `ASK`)
- `TemplateRenderer` - Simple template engine, throws `RuntimeException` on errors

**Namespace:** `Enabel\CodingStandard\` → `src/`

## Adding New Generators

1. Create class in `src/Generator/` extending `AbstractGenerator`
2. Implement `supports()` to check if generator should run based on `Configuration`
3. Implement `generate()`: build the content with `$this->render()` and return a map of relative file path → content (`InitCommand` writes the files)
4. Add template in `/templates/`
5. Register in `InitCommand::createGenerators()`

## Development Workflow

### Adding a Feature
1. Follow TDD: write the test, then write the code to make it pass
2. Run the full test suite before committing

### Code Quality
- Use the configured tools (PHPStan, PHP-CS-Fixer, Rector) — run them, fix issues
- Do not add `@phpstan-ignore` or baseline entries to silence errors — fix the root cause
- Do not disable PHP-CS-Fixer rules — adapt your code to the standard
- Code must run on PHP 8.4: `composer.json` requires `>=8.4` and CI tests 8.4 and 8.5, so no 8.5-only syntax (pipe operator, etc.)

### Testing
- Avoid mocks: use real objects, temporary directories and the real templates
- Test directory structure must mirror `src/` under `tests/`
- Prefer integration tests when possible, unit tests for isolated logic

## What to Avoid

- Over-engineering when a simple solution exists
- Suggesting JS frameworks when working in a PHP/Symfony context
