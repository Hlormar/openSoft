import psycopg2
from psycopg2 import sql
from dotenv import load_dotenv
import os

# Load environment variables from the .env file
load_dotenv()

# Параметры подключения к серверу PostgreSQL
DB_HOST = "127.0.0.1"
DB_PORT = os.environ.get('DB_PORT')
DB_USER = os.environ.get('DB_USERNAME')
DB_PASSWORD = os.environ.get('DB_PASSWORD')

# Имя создаваемой базы
DB_NAME = os.environ.get('DB_DATABASE')


def create_database():
    connection = None

    try:
        # Подключаемся к служебной БД postgres,
        # поскольку к ещё не созданной Warhammer подключиться нельзя.
        connection = psycopg2.connect(
            host=DB_HOST,
            port=DB_PORT,
            user=DB_USER,
            password=DB_PASSWORD,
            dbname="postgres"
        )

        # CREATE DATABASE нельзя выполнять внутри транзакции
        connection.autocommit = True

        with connection.cursor() as cursor:
            cursor.execute(
                "SELECT 1 FROM pg_database WHERE datname = %s",
                (DB_NAME,)
            )

            if cursor.fetchone():
                print(f"Database '{DB_NAME}' already exists.")
                return

            cursor.execute(
                sql.SQL("CREATE DATABASE {}").format(
                    sql.Identifier(DB_NAME)
                )
            )

            print(f"Database '{DB_NAME}' created successfully.")

    except psycopg2.Error as error:
        print(f"PostgreSQL error: {error}")

    finally:
        if connection is not None:
            connection.close()


if __name__ == "__main__":
    create_database()
