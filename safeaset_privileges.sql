-- Legacy entry point. Passwords and grants are now managed by the audited
-- Artisan command, so this file intentionally makes no account changes.
--
-- From backend/, after importing the schema and configuring .env:
--   php artisan app:secure-runtime-database --apply --admin-user=root
-- The administrator password is entered privately and never saved.
-- A separate random runtime password is saved only in the local .env.
--
-- On an already configured laptop:
--   php artisan app:secure-runtime-database --verify
--
-- Never use database-wide CRUD grants followed by narrower table grants:
-- narrower GRANT statements do not revoke broader existing privileges.
-- Existing accounts are not overwritten automatically.

SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Use backend: php artisan app:secure-runtime-database --apply --admin-user=root; then --verify';
