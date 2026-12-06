#!/usr/bin/env python3
r"""
One-off script that copies selected data from the SQLite database used by the
Laravel project into the PostgreSQL database configured in the project's .env file.

Only copies: migrations, users, Fractions, website_dates

Prerequisites
-------------
pip install psycopg2-binary   # or psycopg2
"""

import os
import sqlite3
import psycopg2
import sys
import codecs
from dotenv import load_dotenv

# ---------------------------------------------------------------------------
# Configuration – pull from .env if present, otherwise use defaults
# ---------------------------------------------------------------------------
load_dotenv()

PG_HOST = os.environ.get('DB_HOST')
PG_PORT = os.environ.get('DB_PORT')
PG_DB     = os.environ.get('DB_DATABASE')
PG_USER   = os.environ.get('DB_USERNAME')
PG_PWD    = os.environ.get('DB_PASSWORD')

# Use the project root's database folder one level up from this script
SQLITE_PATH = os.path.join(
    os.path.dirname(__file__), "database.sqlite"
)

# Tables we actually want to copy (skip system tables like sqlite_sequence)
TARGET_TABLES = ["migrations", "users", "Fractions", "website_dates"]

# ---------------------------------------------------------------------------
# Connect to SQLite
# ---------------------------------------------------------------------------
try:
    sqlite_conn = sqlite3.connect(SQLITE_PATH)
    sqlite_cur = sqlite_conn.cursor()
except Exception as e:
    print("Failed to open SQLite database:", SQLITE_PATH)
    print("Error:", e)
    sys.exit(1)

# ---------------------------------------------------------------------------
# Connect to PostgreSQL
# ---------------------------------------------------------------------------
try:
    pg_conn = psycopg2.connect(
        host=PG_HOST,
        dbname=PG_DB,
        user=PG_USER,
        password=PG_PWD,
        port=PG_PORT,
    )
    pg_conn.autocommit = False
    pg_cur = pg_conn.cursor()
except Exception as e:
    print("Failed to connect to PostgreSQL", PG_HOST + "/" + PG_DB)
    print("Error:", e)
    sqlite_conn.close()
    sys.exit(1)

# ---------------------------------------------------------------------------
# Discover tables in SQLite
# ---------------------------------------------------------------------------
sqlite_cur.execute("SELECT name FROM sqlite_master WHERE type='table'")
sqlite_tables = [row[0] for row in sqlite_cur.fetchall()]

print("SQLite tables found:", sqlite_tables)

# Filter to only the target tables
tables_to_copy = [t for t in TARGET_TABLES if t in sqlite_tables]

if not tables_to_copy:
    print("None of the target tables found in SQLite.")
    pg_conn.close()
    sqlite_conn.close()
    sys.exit(0)

print("Copying tables:", tables_to_copy)

# ---------------------------------------------------------------------------
# Copy each table
# ---------------------------------------------------------------------------
for table in tables_to_copy:
    # Get column names
    sqlite_cur.execute("PRAGMA table_info('" + table + "')")
    columns = sqlite_cur.fetchall()
    col_names = [c[1] for c in columns]  # c[1] is the column name

    if not col_names:
        print("  Table '" + table + "' has no columns - skipping.")
        continue

    # Fetch all rows from SQLite
    sqlite_cur.execute("SELECT " + ', '.join(col_names) + " FROM '" + table + "'")
    rows = sqlite_cur.fetchall()

    if not rows:
        print("  Table '" + table + "' is empty.")
        continue

    # Build the INSERT statement for PostgreSQL (using ON CONFLICT to skip duplicates)
    placeholders = ", ".join(["%s"] * len(col_names))
    cols_joined = ', '.join(['"' + c + '"' for c in col_names])
    insert_sql = 'INSERT INTO "' + table + '" (' + cols_joined + ') VALUES (' + placeholders + ') ON CONFLICT (id) DO NOTHING'

    try:
        pg_cur.executemany(insert_sql, rows)
        pg_conn.commit()
        print("  Copied " + str(len(rows)) + " row(s) from SQLite table '" + table + "'.")
    except Exception as e:
        pg_conn.rollback()
        print("  Error copying table '" + table + "':", e)

# ---------------------------------------------------------------------------
# Cleanup
# ---------------------------------------------------------------------------
pg_conn.close()
sqlite_conn.close()
print("Script finished.")