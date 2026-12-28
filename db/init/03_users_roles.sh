#!/bin/bash
set -e

mysql --protocol=socket -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL

CREATE ROLE IF NOT EXISTS 'app_rw';

GRANT SELECT, INSERT, UPDATE, DELETE
ON food_delivery.*
TO 'app_rw';

CREATE USER IF NOT EXISTS '${APP_DB_USER}'@'%'
IDENTIFIED BY '${APP_DB_PASSWORD}';

GRANT 'app_rw' TO '${APP_DB_USER}'@'%';

SET DEFAULT ROLE 'app_rw'
TO '${APP_DB_USER}'@'%';

SQL