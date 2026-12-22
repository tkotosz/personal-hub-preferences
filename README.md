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
in `var/traces/`, on the volume `preferences-traces` (it lasts across versions). Only the failed runs, without values (requests
and data may be personal): what ran, on which rail, how long, and what threw where. At most 200 a
pipeline, the oldest removed first. The tests keep none. Every run and stage is also a span in the
traces (`tkotosz/turnout-opentelemetry`), inside the request's span.

The log line of a step that threw names its run (`runId` beside `traceId`);
so does its span in the monitoring (`turnout.run_id`). The run's file is
`var/traces/<pipeline>/<runId>.json`, its pipeline's document in `var/traces/_pipelines/`.

To replay one, copy the pipeline's folder and `_pipelines/` from where it runs (personal-hub's
`bin/run-fetch preferences <run id>` does, and prints the folder), then, here, on the host:

```sh
vendor/bin/turnout view --traces <that folder>   # on boards, in the browser
vendor/bin/turnout run <run id> --traces <that folder>   # as text
```

In a running container: `vendor/bin/turnout runs --failed`.

## Working on it

```sh
make test      # Behat and PHPUnit, with a PostgreSQL of their own
make lint      # PHPStan (level max, the layers) and PHPCS
```

They need only Docker. To run a checkout on a local personal-hub: `make dev service=preferences` there; its
`make contract-verify` checks the service with the others.

## The image

`tkotosz/personal-hub-preferences:X.Y.Z`, published by the release `vX.Y.Z`. HTTP on port 8080: `/graphql/admin`, `/health`, `/metrics`.

| Setting | What it is |
|---|---|
| `DATABASE_URL` | PostgreSQL, `postgresql://user:password@host:5432/database` |
| `OTEL_*` | OpenTelemetry's own settings; off without `OTEL_PHP_AUTOLOAD_ENABLED=true` |

| Command | When |
|---|---|
| (the image's own) | The HTTP server |
| `vendor/bin/turnout db:migrate` | Once before each new version starts |

It writes to `/tmp` and to `/app/var/traces` ("Failed runs"), the volume `preferences-traces` on the hub.

## Layout and tests

As the Turnout skeleton (see `AGENTS.md`): `src/Domain/`, `src/Application/<UseCase>/`
(`SavePreferences`, `ReadPreferences`), `src/Infrastructure/` (PostgreSQL, in memory), and the
ways in: `src/Presentation/Http/` and `src/Presentation/Cli/` (`db:migrate`). The five kinds of
tests: `features/` (Behat), `tests/Unit/`, `tests/Ports/`, `tests/Contract/` (in memory and
PostgreSQL), `tests/EndToEnd/`.
