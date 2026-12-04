services:
<?php if ($hasDatabase): ?>
  database:
    image: <?= $databaseImage ?>

    volumes:
      - database_data:/var/lib/mysql
    environment:
<?php foreach ($databaseEnvVars as $key => $value): ?>
      <?= $key ?>: "<?= $value ?>"
<?php endforeach; ?>
      MARIADB_AUTO_UPGRADE: "1"
    healthcheck:
      test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
      interval: 10s
      timeout: 5s
      retries: 5
      start_period: 30s

<?php endif; ?>
  redis:
    image: redis:8-alpine
    healthcheck:
      test: ["CMD", "redis-cli", "ping"]
      interval: 10s
      timeout: 5s
      retries: 5
<?php if ($hasDatabase): ?>

volumes:
  database_data:
<?php endif; ?>
