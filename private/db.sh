#!/bin/bash

# Configuration
DB_NAME="bunec_test"
DB_USER="bunec_admin"
DB_PASS="BUNEC_admin_2026!"
SQL_FILE="new_db.sql"
DB_ROOT_PASS="Junior_1234!"

echo "Detecting MySQL root access method..."

# Function to run the SQL block
run_sql_block() {
    local cmd=$1
    $cmd <<EOF
DROP USER IF EXISTS '$DB_USER'@'localhost';
CREATE USER '$DB_USER'@'localhost' IDENTIFIED WITH mysql_native_password BY '$DB_PASS';
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\`;
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
EOF
}

# 1. Try passwordless root (Common on Ubuntu/Debian with sudo)
if sudo mysql -u root -e "exit" >/dev/null 2>&1; then
    echo "Using: Passwordless sudo access."
    run_sql_block "sudo mysql -u root"
# 2. Try with the provided root password
elif mysql -u root -p"$DB_ROOT_PASS" -e "exit" >/dev/null 2>&1; then
    echo "Using: Root password access."
    run_sql_block "mysql -u root -p$DB_ROOT_PASS"
else
    echo "❌ Error: Could not connect to MySQL as root (tried sudo and password)."
    exit 1
fi

echo "Permissions updated. Importing $SQL_FILE..."

# 2. Import the tables
if [ -f "$SQL_FILE" ]; then
    # Using export to avoid the CLI warning and spacing issues
    export MYSQL_PWD="$DB_PASS"
    mysql -u "$DB_USER" "$DB_NAME" < "$SQL_FILE"
    unset MYSQL_PWD
    echo "✅ Success: Tables imported into $DB_NAME."
else
    echo "❌ Error: $SQL_FILE not found."
fi