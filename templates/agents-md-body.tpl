### Language

- Commit messages must be in English
- Conventional commits: `feat:`, `fix:`, `chore:`, `refactor:`, `test:`, `docs:`

### Running Commands

- PHP runs on the host through the Symfony CLI: `symfony php ...`, `symfony composer ...`
<?php if ($isSymfony): ?>
- Console: `symfony console ...`
- Docker Compose only provides the services (database, redis, mailer)
<?php endif; ?>
<?php if ($includeMakefile): ?>
- The Makefile wraps the common tasks: use a `make` target when one exists
<?php endif; ?>

<?php if ($isSymfony): ?>
### Architecture & Patterns

#### Controllers
- Controllers MUST be invokable: one action = one controller
- Use PHP attributes for routing (`#[Route]`)

#### Entities
- New entities use a ULID identifier (`#[ORM\CustomIdGenerator(class: UlidGenerator::class)]`); existing entities keep the identifier they have
- Use immutable timestamps for date fields (e.g. `\DateTimeImmutable` for `createdAt`, `updatedAt`)
- Set timestamps automatically with Doctrine lifecycle callbacks

#### Messenger
- Use Symfony Messenger for long-running or non-critical tasks
- Prefer asynchronous transport for anything that doesn't need an immediate response

#### File Management
- Use Flysystem (`league/flysystem-bundle`) for file storage abstraction
- Store uploaded and application-managed files through Flysystem, not direct filesystem calls

#### Images
- Use LiipImagineBundle for image processing (resizing, thumbnails, optimization)
- Define standard filter sets for consistent image formats across the project

### Frontend

#### CSS & Styling
- Never use inline CSS
- Use the existing theme or CSS framework — do not add custom CSS unless strictly necessary
- Maintain UX consistency with what is already in place

#### JavaScript
- No SPA frameworks (React, Vue, etc.): vanilla JavaScript with Stimulus (Symfony UX)
- For dynamic/interactive blocks, use Twig Live Components (`symfony/ux-live-component`)

#### Twig
- Use Twig Components (`symfony/ux-twig-component`) for reusable UI blocks
- Do not use Twig macros — prefer components
- For dynamic interactivity, use Live Components

### Discover, Don't Guess

Framework APIs change between versions. Look things up in the project instead of relying on memory:
- `symfony console about`, `debug:router`, `debug:container`, `debug:autowiring <name>`, `debug:config <bundle>`
- Validate before running: `symfony console lint:container`, `lint:yaml config/`, `lint:twig templates/`
- Read the installed source and docblocks under `vendor/`

<?php endif; ?>
### Development Workflow

#### Adding a Feature
1. Follow TDD: write the test, then write the code to make it pass
2. Run the full test suite before committing

#### Code Quality
- Use the configured code quality tools — run them, fix issues
- Do not add `@phpstan-ignore` or baseline entries to silence errors — fix the root cause
- Do not disable PHP-CS-Fixer rules — adapt your code to the standard

#### Testing
<?php if ($isSymfony): ?>
- Avoid mocks: use real services (`KernelTestCase`), in-memory implementations or fixtures; at external boundaries prefer Symfony test doubles (`MockHttpClient`, `MockClock`) over PHPUnit mocks
<?php else: ?>
- Avoid mocks: use real objects, in-memory implementations or fixtures
<?php endif; ?>
- Test directory structure must mirror `<?= $srcPath ?>/` under `<?= $testsPath ?>/`
- Prefer integration tests when possible, unit tests for isolated logic

### What to Avoid

- Over-engineering when a simple solution exists
- Suggesting SPA frameworks (React, Vue, etc.) when working in a PHP/Symfony context
