# MediaWiki + Keycloak Setup Guide

MediaWiki connected to KeyCloak for Auth using Docker. This MediaWiki comes with two extensions necessary to connect with KeyCloak:

- OpenIDConnect
- PluggableAuth

## Prerequisites

- Docker 

## MediaWiki Installation

### 1 Start the Docker Services

```bash
docker compose up -d
```

- [MediaWiki](http://localhost:8080)
- [Keycloak](http://localhost:8081)

### 2 Let MediaWiki installation create the database

1. Open http://localhost:8080 in your browser
2. Click "set up the wiki" to start the installation wizard
3. Defaults are fine. Keep clicking until the database part. Follow the installation steps with these database settings:
   - Database type: `MariaDB, MySQL, or compatible`
   - Database host: `database`
   - Database name: `mediawiki`
   - Database username: `mediawiki`
   - Database password: `mediawiki_password`
   Continue
4. Pick a wiki name (doesn't matter)
5. Make up some admin account details (remember these)
6. Select "I'm bored already, just install the wiki."
7. Continue

### 3 Uncomment LocalSettings.php

Edit the docker-compose.yml to uncomment the LocalSettings.php and restart the Docker Compose services

```bash
docker compose down
docker compose up -d
```

MediaWiki should now be accessible at http://localhost:8080 

### Configure Keycloak

1. Go to the KeyCloak http://localhost:8081 in your browser
2. Login with these credentials:
   - Username: `admin`
   - Password: `admin`
3. Click "Manage Realms" in sidebar
4. Create Realm: `mediawiki`
5. Click "Clients" in sidebar
6. Create a client
  6.1. General Settings
    - Client type: `OpenID Connect`
    - Client ID: `mediawiki`
  6.2. Capability Config
    - Client authentication: `ON`
    - Auth flows: `Standard flow` and `Direct access grants`
  6.3. Login settings
    - Root URL: `http://localhost:8080`
    - Home URL: `http://localhost:8080`
    - Valid redirect URIs: `http://localhost:8080/*`
    - Valid post logout redirect URIs: `http://localhost:8080/*`
    - Web origins: `http://localhost:8080`

