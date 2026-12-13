import mysql from 'mysql2/promise';
import pg from 'pg';

const { Client } = pg;
const apply = process.argv.includes('--apply');
const transientTables = new Set(['cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'migrations', 'sessions']);
const targetUrl = process.env.TARGET_DATABASE_URL || process.env.RENDER_DATABASE_URL;

if (!targetUrl) {
    throw new Error('Set TARGET_DATABASE_URL to the Render external PostgreSQL URL.');
}

const source = {
    host: process.env.SOURCE_DB_HOST || '127.0.0.1',
    port: Number(process.env.SOURCE_DB_PORT || 3306),
    database: process.env.SOURCE_DB_DATABASE || 'library',
    user: process.env.SOURCE_DB_USERNAME || 'root',
    password: process.env.SOURCE_DB_PASSWORD || '',
};
const target = new URL(targetUrl);
const mysqlConnection = await mysql.createConnection({ ...source, charset: 'utf8mb4' });
const pgClient = new Client({
    host: target.hostname,
    port: Number(target.port || 5432),
    database: target.pathname.replace(/^\//, ''),
    user: decodeURIComponent(target.username),
    password: decodeURIComponent(target.password),
    ssl: { rejectUnauthorized: false },
});

const quotePg = (name) => {
    if (!/^[A-Za-z_][A-Za-z0-9_]*$/.test(name)) throw new Error(`Unsafe PostgreSQL identifier: ${name}`);
    return `"${name}"`;
};
const quoteMysql = (name) => `\`${name.replaceAll('`', '``')}\``;

try {
    await pgClient.connect();
    const [sourceTableRows] = await mysqlConnection.query('SHOW TABLES');
    const sourceTables = sourceTableRows.map((row) => Object.values(row)[0]);
    const { rows: targetTableRows } = await pgClient.query("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname = 'public'");
    const targetTables = new Set(targetTableRows.map((row) => row.tablename));
    const tables = sourceTables.filter((table) => !transientTables.has(table) && targetTables.has(table));
    const orderedTables = await orderByForeignKeys(pgClient, tables);

    console.log(`Migration mode: ${apply ? 'APPLY' : 'PREVIEW (destination will not be changed)'}`);
    console.log(`Source tables found: ${sourceTables.length}; application tables selected: ${orderedTables.length}\n`);
    for (const table of orderedTables) {
        const [rows] = await mysqlConnection.query(`SELECT COUNT(*) AS count FROM ${quoteMysql(table)}`);
        console.log(`${table.padEnd(48)}${rows[0].count} row(s)`);
    }

    if (!apply) {
        console.log('\nPreview complete. Re-run with --apply to replace destination application data.');
        process.exit(0);
    }

    if (!orderedTables.length) throw new Error('No matching application tables were found in the destination database.');
    await pgClient.query('BEGIN');
    await pgClient.query(`TRUNCATE TABLE ${orderedTables.map(quotePg).join(', ')} RESTART IDENTITY CASCADE`);
    for (const table of orderedTables) await copyTable(mysqlConnection, pgClient, table);
    await resetSequences(pgClient, orderedTables);
    await pgClient.query('COMMIT');
    console.log('\nMigration completed successfully.');
} catch (error) {
    try { await pgClient.query('ROLLBACK'); } catch {}
    console.error(`Migration failed: ${error.message}`);
    process.exitCode = 1;
} finally {
    await mysqlConnection.end().catch(() => {});
    await pgClient.end().catch(() => {});
}

async function orderByForeignKeys(client, tables) {
    const tableSet = new Set(tables);
    const dependencies = new Map(tables.map((table) => [table, new Set()]));
    const { rows } = await client.query(`
        SELECT tc.table_name, ccu.table_name AS referenced_table
        FROM information_schema.table_constraints tc
        JOIN information_schema.constraint_column_usage ccu
          ON ccu.constraint_name = tc.constraint_name
         AND ccu.constraint_schema = tc.constraint_schema
        WHERE tc.constraint_type = 'FOREIGN KEY' AND tc.table_schema = 'public'
    `);
    for (const row of rows) {
        if (tableSet.has(row.table_name) && tableSet.has(row.referenced_table) && row.table_name !== row.referenced_table) {
            dependencies.get(row.table_name).add(row.referenced_table);
        }
    }

    const ordered = [];
    while (dependencies.size) {
        let ready = [...dependencies.entries()].filter(([, needs]) => needs.size === 0).map(([table]) => table);
        if (!ready.length) ready = [dependencies.keys().next().value];
        for (const table of ready) {
            ordered.push(table);
            dependencies.delete(table);
        }
        for (const needs of dependencies.values()) for (const table of ready) needs.delete(table);
    }
    return ordered;
}

async function copyTable(mysqlConnection, pgClient, table) {
    const [sourceColumns] = await mysqlConnection.query(`SHOW COLUMNS FROM ${quoteMysql(table)}`);
    const sourceColumnSet = new Set(sourceColumns.map((column) => column.Field));
    const { rows: targetColumns } = await pgClient.query(`
        SELECT column_name, data_type, udt_name
        FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = $1
        ORDER BY ordinal_position
    `, [table]);
    const columns = targetColumns.filter((column) => sourceColumnSet.has(column.column_name));
    if (!columns.length) return console.log(`Skipped ${table}: no matching columns.`);

    const names = columns.map((column) => quotePg(column.column_name)).join(', ');
    const selectColumns = columns.map((column) => quoteMysql(column.column_name)).join(', ');
    const [sourceRows] = await mysqlConnection.query(`SELECT ${selectColumns} FROM ${quoteMysql(table)}`);
    const batchSize = Math.max(1, Math.floor(5000 / columns.length));
    for (let offset = 0; offset < sourceRows.length; offset += batchSize) {
        const batch = sourceRows.slice(offset, offset + batchSize);
        const values = [];
        const rowsSql = batch.map((row, rowIndex) => {
            const rowPlaceholders = columns.map((column, columnIndex) => `$${rowIndex * columns.length + columnIndex + 1}`);
            for (const column of columns) values.push(normalize(row[column.column_name], column.data_type));
            return `(${rowPlaceholders.join(', ')})`;
        });
        await pgClient.query(`INSERT INTO ${quotePg(table)} (${names}) VALUES ${rowsSql.join(', ')}`, values);
    }
    console.log(`Imported ${table}: ${sourceRows.length} row(s)`);
}

function normalize(value, dataType) {
    if (value === null || value === undefined) return null;
    if (dataType === 'boolean') return value === true || value === 1 || value === '1';
    return value;
}

async function resetSequences(client, tables) {
    for (const table of tables) {
        const { rows: idColumns } = await client.query(`
            SELECT 1
            FROM information_schema.columns
            WHERE table_schema = 'public' AND table_name = $1 AND column_name = 'id'
            LIMIT 1
        `, [table]);
        if (!idColumns.length) continue;

        const { rows } = await client.query(`SELECT pg_get_serial_sequence('public.${table.replaceAll("'", "''")}', 'id') AS sequence`);
        const sequence = rows[0]?.sequence;
        if (!sequence) continue;
        const { rows: maxRows } = await client.query(`SELECT COALESCE(MAX(${quotePg('id')}), 0) AS max_id FROM ${quotePg(table)}`);
        const maxId = Number(maxRows[0].max_id || 0);
        await client.query(`SELECT setval($1, $2, $3)`, [sequence, maxId || 1, maxId > 0]);
    }
}
