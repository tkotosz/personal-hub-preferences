# preferences

A [personal-hub](https://github.com/tkotosz/personal-hub) app built with the
[Turnout](https://turnout.readthedocs.io/) framework: the owner's settings documents by key, such
as the admin app's Home layouts (`dashboard.phone`, `dashboard.wide`), kept in the hub so every
device opens with the same settings.

- **A settings document:** a JSON object of at most 64 KB (65,536 bytes as JSON), kept under a key
  of 1 to 64 characters (a-z, 0-9, dot and hyphen). Saving under a key replaces what was there.
  A document is read back exactly as it was saved: its text is kept as it came (a `json` column),
  and the GraphQL endpoint keeps a JSON object an object both ways, so an empty `{}` never comes
  back as `[]`.
- **Admin GraphQL** at `/graphql/admin` (`schema/admin.graphql`): `preferences(key)` (the
  document and `updatedAt`; null before the first save) and `savePreferences(key, document)`
  (`userErrors`: `INVALID_KEY`, `NOT_AN_OBJECT`, `TOO_LARGE`).
- **No events and no tools for Claude:** nothing else needs to know when a setting changes. So
  there is no worker, no outbox and no broker connection: only the service and its `-migrate`
  container.
- `GET /health`, `GET /metrics` (`preferences_documents_total`); JSON logs, traces, migrations in
  the `-migrate` container, as personal-hub's service contract asks. Kept in its own database, so
  the platform's nightly backup has the documents.
- **Failed runs** kept to replay, a span for every Turnout run and stage, `runId` in the log line
  of a step that threw: see below.

## Failed runs

A run where a step threw (a request, a command, a use case run from a resolver) is kept as a file
in `var/traces/`, on the volume `preferences-traces` (`compose.yaml`; it lasts across deploys, in
`/opt/services/preferences` on the server too). Only the failed runs, without values (requests
and data may be personal): what ran, on which rail, how long, and what threw where. At most 200 a
pipeline, the oldest removed first. The tests keep none. Every run and stage is also a span in the
traces (`tkotosz/turnout-opentelemetry`), inside the request's span.

The log line of a step that threw names its run (`runId` beside `traceId`);
so does its span in the monitoring (`turnout.run_id`). The run's file is
`var/traces/<pipeline>/<runId>.json`, its pipeline's document in `var/traces/_pipelines/`.

To replay one, copy the pipeline's folder and `_pipelines/` from the server (personal-hub's
`bin/run-fetch <service> <run id>` copies them into its `var/runs/<service>/`), then, here, on
the host:

```sh
vendor/bin/turnout view --traces ../personal-hub/var/runs/preferences   # on boards, in the browser
vendor/bin/turnout run <run id> --traces ../personal-hub/var/runs/preferences   # as text
```

Locally (`make up`) the runs stay in the local volume: `docker compose --env-file .env.docker exec
preferences vendor/bin/turnout runs --failed`.

## Running it

personal-hub runs beside it (`../personal-hub`, `make up` there):

```sh
make up        # .env.docker with its database (bin/add-service), build, start, compose the schemas
make test      # Behat and PHPUnit in a container (the contract tests on the service's own database)
make lint      # PHPStan (level max, the layers) and PHPCS
make down
```

In personal-hub, `make contract-verify` checks it with the other services.

## Deploying

`make deploy` deploys the latest commit on GitHub's `main` to the server: it waits for that
commit's image on Docker Hub (GitHub Actions builds `tkotosz/personal-hub-preferences:<commit>` on
every push to main, and the deploy starts the build when the commit has none, as after a
Dependabot auto-merge), creates the service's database on the first deploy (`bin/add-service`),
copies `compose.yaml` to `/opt/services/preferences/`, starts it on the platform's network and
composes the gateways' schemas. It reads the server's address and the deploy key from
personal-hub's `.env.production` (`PLATFORM_DIR`, default `../personal-hub`) and needs `gh`
logged in. `DRY_RUN=1 bin/deploy` prints what would run on the server instead.
Before anything changes on the server, personal-hub's `bin/schema-check` has the schema registry
check the commit's `schema/` files against the live APIs, and a refusal (a breaking change, or one
that breaks a tool or a public operation) stops the deploy; `ACCEPT_BREAKING=1 make deploy` lets
breaking changes through on purpose.

## Layout and tests

As the Turnout skeleton (see `AGENTS.md`): `src/Domain/`, `src/Application/<UseCase>/`
(`SavePreferences`, `ReadPreferences`), `src/Infrastructure/` (PostgreSQL, in memory), and the
ways in: `src/Presentation/Http/` and `src/Presentation/Cli/` (`db:migrate`). The five kinds of
tests: `features/` (Behat), `tests/Unit/`, `tests/Ports/`, `tests/Contract/` (in memory and
PostgreSQL), `tests/EndToEnd/`.
