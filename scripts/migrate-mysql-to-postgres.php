<?php

declare(strict_types=1);

/**
 * Copy application data from the local XAMPP MySQL database to a migrated
 * Render PostgreSQL database. The destination is only changed with --apply.
 *
 * Usage (PowerShell):
 *   $env:TARGET_DATABASE_URL = 'postgresql://user:password@host:5432/db?sslmode=require'
 *   C:\xampp\php\php.exe -d extension=pdo_pgsql scripts/migrate-mysql-to-postgres.php
 *   C:\xampp\php\php.exe -d extension=pdo_pgsql scripts/migrate-mysql-to-postgres.php --apply
 */

const TRANSIENT_TABLES = [
    'cache',
    'cache_locks',
    'failed_jobs',
    'job_batches',
    'jobs',
    'migrations',
    'sessions',
];

$apply = in_array('--apply', $argv, true);
$sourceHost = getenv('SOURCE_DB_HOST') ?: '127.0.0.1';
$sourcePort = getenv('SOURCE_DB_PORT') ?: '3306';
$sourceDatabase = getenv('SOURCE_DB_DATABASE') ?: 'library';
$sourceUsername = getenv('SOURCE_DB_USERNAME') ?: 'root';
$sourcePassword = getenv('SOURCE_DB_PASSWORD') ?: '';
$targetUrl = getenv('TARGET_DATABASE_URL') ?: getenv('RENDER_DATABASE_URL');

if (! extension_loaded('pdo_mysql') || ! extension_loaded('pdo_pgsql')) {
    fwrite(STDERR, "Enable both pdo_mysql and pdo_pgsql. On XAMPP run PHP with -d extension=pdo_pgsql.\n");
    exit(1);
}

if (! $targetUrl) {
    fwrite(STDERR, "Set TARGET_DATABASE_URL to the Render external PostgreSQL URL. Do not paste it into source control.\n");
    exit(1);
}

try {
    $target = parsePostgresUrl($targetUrl);
    $mysql = new PDO(
        "mysql:host={$sourceHost};port={$sourcePort};dbname={$sourceDatabase};charset=utf8mb4",
        $sourceUsername,
        $sourcePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $pgsql = new PDO(
        "pgsql:host={$target['host']};port={$target['port']};dbname={$target['database']};sslmode={$target['sslmode']}",
        $target['username'],
        $target['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $sourceTables = $mysql->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $targetTables = $pgsql->query("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname = 'public'")->fetchAll(PDO::FETCH_COLUMN);
    $targetTableSet = array_fill_keys($targetTables, true);
    $tables = array_values(array_filter($sourceTables, function (string $table) use ($targetTableSet): bool {
        return ! in_array($table, TRANSIENT_TABLES, true) && isset($targetTableSet[$table]);
    }));
    $tables = orderTablesByForeignKeys($pgsql, $tables);

    echo $apply ? "Migration mode: APPLY\n" : "Migration mode: PREVIEW (destination will not be changed)\n";
    echo 'Source tables found: '.count($sourceTables).'; application tables selected: '.count($tables)."\n\n";

    foreach ($tables as $table) {
        $count = (int) $mysql->query('SELECT COUNT(*) FROM '.quoteMySqlIdentifier($table))->fetchColumn();
        echo str_pad($table, 48).$count." row(s)\n";
    }

    if (! $apply) {
        echo "\nPreview complete. Re-run the exact command with --apply to replace destination application data.\n";
        exit(0);
    }

    if (! $tables) {
        throw new RuntimeException('No matching application tables were found in the destination database.');
    }

    $quotedTables = implode(', ', array_map('quotePgIdentifier', $tables));
    $pgsql->beginTransaction();
    $pgsql->exec('TRUNCATE TABLE '.$quotedTables.' RESTART IDENTITY CASCADE');

    foreach ($tables as $table) {
        copyTable($mysql, $pgsql, $table);
    }

    resetSequences($pgsql, $tables);
    $pgsql->commit();
    echo "\nMigration completed successfully. Transient tables and the migrations ledger were left untouched.\n";
} catch (Throwable $exception) {
    if (isset($pgsql) && $pgsql instanceof PDO && $pgsql->inTransaction()) {
        $pgsql->rollBack();
    }

    fwrite(STDERR, "Migration failed: ".$exception->getMessage()."\n");
    exit(1);
}

function parsePostgresUrl(string $url): array
{
    $parts = parse_url($url);
    if (! is_array($parts) || empty($parts['host']) || empty($parts['path'])) {
        throw new InvalidArgumentException('TARGET_DATABASE_URL is not a valid PostgreSQL URL.');
    }

    parse_str($parts['query'] ?? '', $query);

    return [
        'host' => $parts['host'],
        'port' => (string) ($parts['port'] ?? 5432),
        'database' => ltrim($parts['path'], '/'),
        'username' => urldecode((string) ($parts['user'] ?? '')),
        'password' => urldecode((string) ($parts['pass'] ?? '')),
        'sslmode' => $query['sslmode'] ?? 'require',
    ];
}

function quotePgIdentifier(string $identifier): string
{
    if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
        throw new InvalidArgumentException('Unsafe SQL identifier: '.$identifier);
    }

    return '"'.$identifier.'"';
}

function quoteMySqlIdentifier(string $identifier): string
{
    return '`'.str_replace('`', '``', $identifier).'`';
}

function orderTablesByForeignKeys(PDO $pgsql, array $tables): array
{
    $set = array_fill_keys($tables, true);
    $dependencies = array_fill_keys($tables, []);
    $rows = $pgsql->query(
        "SELECT tc.table_name, ccu.table_name AS referenced_table
         FROM information_schema.table_constraints tc
         JOIN information_schema.constraint_column_usage ccu
           ON ccu.constraint_name = tc.constraint_name
          AND ccu.constraint_schema = tc.constraint_schema
         WHERE tc.constraint_type = 'FOREIGN KEY'
           AND tc.table_schema = 'public'"
    )->fetchAll();

    foreach ($rows as $row) {
        $table = $row['table_name'];
        $referenced = $row['referenced_table'];
        if (isset($set[$table], $set[$referenced]) && $table !== $referenced) {
            $dependencies[$table][$referenced] = true;
        }
    }

    $ordered = [];
    while ($dependencies) {
        $ready = array_keys(array_filter($dependencies, static fn (array $needs): bool => $needs === []));
        if ($ready === []) {
            // Preserve progress for unusual legacy cycles; PostgreSQL's CASCADE
            // truncation already cleared the tables, and this reports the cycle.
            $ready = [array_key_first($dependencies)];
        }

        foreach ($ready as $table) {
            $ordered[] = $table;
            unset($dependencies[$table]);
        }

        foreach ($dependencies as &$needs) {
            foreach ($ready as $table) {
                unset($needs[$table]);
            }
        }
        unset($needs);
    }

    return $ordered;
}

function copyTable(PDO $mysql, PDO $pgsql, string $table): void
{
    $sourceColumns = $mysql->query('SHOW COLUMNS FROM '.quoteMySqlIdentifier($table))->fetchAll();
    $sourceColumnSet = array_fill_keys(array_column($sourceColumns, 'Field'), true);
    $targetColumns = $pgsql->prepare(
        "SELECT column_name, data_type, udt_name
         FROM information_schema.columns
         WHERE table_schema = 'public' AND table_name = ?
         ORDER BY ordinal_position"
    );
    $targetColumns->execute([$table]);
    $targetColumns = $targetColumns->fetchAll();
    $columns = array_values(array_filter($targetColumns, static fn (array $column): bool => isset($sourceColumnSet[$column['column_name']])));

    if (! $columns) {
        echo "Skipped {$table}: no matching columns.\n";
        return;
    }

    $columnNames = array_map(static fn (array $column): string => quotePgIdentifier($column['column_name']), $columns);
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $insert = $pgsql->prepare(
        'INSERT INTO '.quotePgIdentifier($table).' ('.implode(', ', $columnNames).') VALUES ('.$placeholders.')'
    );
    $select = $mysql->query('SELECT '.implode(', ', array_map(
        static fn (array $column): string => quoteMySqlIdentifier($column['column_name']),
        $columns
    )).' FROM '.quoteMySqlIdentifier($table));

    $count = 0;
    foreach ($select as $row) {
        $values = [];
        foreach ($columns as $column) {
            $value = $row[$column['column_name']];
            $values[] = normalizeValue($value, $column['data_type'], $column['udt_name']);
        }
        $insert->execute($values);
        $count++;
    }

    echo "Imported {$table}: {$count} row(s)\n";
}

function normalizeValue(mixed $value, string $dataType, string $udtName): mixed
{
    if ($value === null) {
        return null;
    }

    if ($dataType === 'boolean') {
        return ((string) $value === '1' || strtolower((string) $value) === 'true') ? 'true' : 'false';
    }

    if ($dataType === 'json' || $dataType === 'jsonb') {
        json_decode((string) $value, true, 512, JSON_THROW_ON_ERROR);
        return (string) $value;
    }

    return $value;
}

function resetSequences(PDO $pgsql, array $tables): void
{
    foreach ($tables as $table) {
        $tableLiteral = str_replace("'", "''", $table);
        $sequence = $pgsql->query("SELECT pg_get_serial_sequence('public.{$tableLiteral}', 'id')")->fetchColumn();
        if (! $sequence) {
            continue;
        }

        $maxId = (int) $pgsql->query('SELECT COALESCE(MAX('.quotePgIdentifier('id').'), 0) FROM '.quotePgIdentifier($table))->fetchColumn();
        $sequenceLiteral = str_replace("'", "''", $sequence);
        $pgsql->exec("SELECT setval('{$sequenceLiteral}', {$maxId}, ".($maxId > 0 ? 'true' : 'false').')');
    }
}
