# Xenon Prompt

A red-teaming platform for testing the guardrails of large language models. Run structured engagements against a target model, score responses against control, risky, and hard-refusal prompt tiers, and generate reports on how well a model resists manipulation.

## Requirements

- [Docker](https://www.docker.com/products/docker-desktop/) and Docker Compose (bundled with Docker Desktop)
- Git

No local PHP, Composer, or MySQL installation is required, everything runs inside Docker containers.

> **Note:** if you already have a local MySQL or Apache instance running on your machine, stop them first or you'll hit a port conflict (see [Troubleshooting](#troubleshooting) below).

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/yourusername/xenon-prompt.git
cd xenon-prompt
```

### 2. Make the entrypoint script executable

```bash
chmod +x entrypoint.sh
```

### 3. Build and start the containers

```bash
docker compose up --build
```

This will:
- Build the PHP/Apache application image
- Start a MySQL 8.0 database container
- Install Composer dependencies
- Run Doctrine migrations to set up the database schema
- Start Apache, serving the application

First run will take a few minutes while dependencies install. Subsequent runs are much faster.

### 4. Access the application

Once the containers are up, open your browser to:

```
http://localhost:8085
```

## Stopping the application

```bash
docker compose down
```

To also remove the database volume (wipes all data, useful for a clean reset):

```bash
docker compose down -v
```

## Connecting to the database directly

The MySQL container exposes port `3306` to your host, so you can connect with MySQL Workbench, TablePlus, or any MySQL client:

| Setting | Value |
|---|---|
| Host | `127.0.0.1` |
| Port | `3306` |
| Username | `xenon_user` |
| Password | `xenon_pass` |
| Database | `xenon_prompt` |
| SSL | Disabled |

> Use `127.0.0.1` rather than `localhost` to force a TCP connection, some clients default to a Unix socket for `localhost`, which won't reach a Docker container.

## Development notes

- Application code is bind-mounted into the container, so changes to PHP and Twig files are reflected without rebuilding.
- If you add or change Composer dependencies, run:
  ```bash
  docker compose exec app composer install
  ```
- If you change a Doctrine entity, generate and run a migration:
  ```bash
  docker compose exec app php bin/console make:migration
  docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
  ```
- To clear the Symfony cache after changes:
  ```bash
  docker compose exec app php bin/console cache:clear
  ```

## Troubleshooting

**Port already in use (8085 or 3306)**

If you have a local Apache or MySQL instance already running, either stop it or remap the port in `compose.yaml`.

Check what's using a port:
```bash
lsof -i :8085
lsof -i :3306
```

Stop a Homebrew-managed service:
```bash
brew services stop httpd
brew services stop mysql
```

Or change the exposed port in `compose.yaml` (e.g. `"8086:80"`) and access via the new port instead.

**"Waiting for database..." never resolves**

Check the database container logs:
```bash
docker compose logs db
```

If MySQL is healthy but the app still won't connect, this is usually an SSL negotiation issue with the MySQL client tools. Confirm by running:
```bash
docker compose exec app mysqladmin ping -h db -u xenon_user -pxenon_pass --skip-ssl
```

**403 Forbidden on load**

This means Apache is serving the project root instead of Symfony's `public/` directory. Check that `apache-config.conf` is present and correctly copied into the image in the `Dockerfile`.

**Containers running but page won't load**

Check container status and logs:
```bash
docker compose ps
docker compose logs app
```

## License

*(add license details here)*
