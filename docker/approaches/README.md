# Test environments for the current search and the three approaches

`docker compose up -d --build` starts the current search and one app per approach in the [search performance report](https://claude.ai/artifact/F1RsqGSQCZXgGFSs97XmtG). Each has its own database, loaded with the 1,116,001 sample customers. They share this branch's code, and `CUSTOMER_SEARCH_DRIVER` picks the search.

| Approach | App | MySQL | Other |
|---|---|---|---|
| Current search | http://localhost:8080 | `127.0.0.1:3310` | |
| 1. Combined MySQL design | http://localhost:8081 | `127.0.0.1:3311` | |
| 2. Full-text word index | http://localhost:8082 | `127.0.0.1:3312` | |
| 3. Meilisearch | http://localhost:8083 | `127.0.0.1:3313` | http://localhost:7713 |

The MySQL user is `kangaroo` and the database is `vokke_kangaroo`.

## Passwords and keys

`./docker/setup-env.sh` puts random values in `.env` in the repository root. Git ignores that file, so each person has their own.

| Value in `.env` | Used for |
|---|---|
| `DOCKER_DB_PASSWORD` | MySQL user `kangaroo` |
| `DOCKER_DB_ROOT_PASSWORD` | MySQL user `root` |
| `DOCKER_MEILI_KEY` | Meilisearch |
| `DOCKER_APP_KEY` | Laravel encryption |

MySQL sets its passwords only when its database is first created. If `.env` is lost or the passwords change, run `docker compose down -v` and start again.

## Commands

Run from the repository root:

```sh
./docker/setup-env.sh              # first time only: create the passwords
docker compose up -d --build       # build and start all four (first run takes a few minutes)
docker compose logs -f             # watch the data load
docker compose stop                # stop, keep the data
docker compose down -v             # remove, including the data
```

To run only one, name it. Its database and index come with it:

```sh
docker compose up -d approach-1
```

PHP and Blade changes apply immediately to all four. Rebuild after changing dependencies.

For fair timings, run only the approach you're measuring: they share the same CPU and memory.

## Good to know

- The current search is the original code on the original tables, including the bugs listed in the report.
- Approaches 1 and 2 are built as tested, so the gaps listed in the report are still there. For example, `9467` and `@example.com` find nothing in Approach 1.
- Approach 3 ranks by relevance, then newest. The others sort newest first.
- `php artisan customers:seed` writes straight to MySQL. In Approach 3, run `docker compose exec approach-3 php artisan search:prepare` afterwards to reload Meilisearch.
