# Temporary Railway database mode

Railway currently starts this Laravel app with a local SQLite database while the hosted MySQL service is unavailable. The MySQL connection, migrations, and SQL schema remain in the project. The Railway start command selects SQLite, runs pending migrations without demo seeding, then starts the web server. Sessions and cache use files, and queued work runs synchronously, so those features do not need MySQL either.

Do not use the tracked SQLite snapshot as a production database. Provision a clean persistent database and audit existing demo accounts, sessions and passwords before any rollout. The local seeder is restricted to local and testing environments. Existing records are preserved.

## Return to MySQL

When the Railway MySQL service is ready again, remove the temporary `startCommand` in `railway.toml` (or replace it with the normal production start command), set Railway's `DB_CONNECTION=mysql` and MySQL connection variables, and deploy. The MySQL connection config and migration files are unchanged.

SQLite data created during the temporary period is separate from MySQL and is not merged automatically. Export or migrate any user-created data you need before switching back. The SQLite file lives in the deployment filesystem, so it can be lost when Railway replaces that instance; use a Railway volume mounted for the database path if that data must survive instance replacement.
