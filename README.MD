# Symfony Docker & BoltCMS Integration

## Introduction

This project is a simple integration of SymfonyDocker and BoltCMS.

It is built by forking the [bolt/project](https://github.com/bolt/project) repository and adding the relevant Docker
configuration files from the [Symfony Docker](https://github.com/dunglas/symfony-docker) repository.

Also, this project is setup using [Caddy Docker Proxy](https://github.com/lucaslorentz/caddy-docker-proxy) a reverse proxy to allow for BoltCMS to run as a backend API, such that we can use
a separate frontend application to consume the API.

### SymfonyDocker
Symfony Docker is a repository that contains a Docker-based installer and runtime for Symfony, using [FrankenPHP](https://frankenphp.dev/) and [Caddy](https://caddyserver.com/).

### BoltCMS
[Bolt CMS](https://boltcms.io/) is a sophisticated, lightweight and simple CMS built with Symfony components.

## Instructions

Installation and and execution is done similarly as you would the original Docker Symfony project. There are however some
alterations to the process, because Symfony Docker is an empty Symfony
project that does not use a Database by default.

The basic steps are described below.

### Development

- `git clone https://github.com/antiftw/bolt-project.git myproject`
- `docker compose build --no-cache`
- Change contents of `initialize.lock` to `1`
- `dockeer compose up --pull always`

### Production

- `git clone https://github.com/antiftw/bolt-project.git myproject`
- `docker compose build --pull --no-cache`
- Change contents of `initialize.lock` to `1`
- `dockeer compose -f docker-compose.yml -f docker-compose.prod.yml up -d --wait`
- Manually create the database:schema using `docker compose exec php bin/console doctrine:schema:create`

### Stop containers

- `docker compose down --remove-orphans`

### Prerequisites

- [Docker](https://docs.docker.com/get-docker/) with [Docker Compose](https://docs.docker.com/compose/migrate/)

## License

Both projects are licensed under the MIT License, and as such so is this project.
