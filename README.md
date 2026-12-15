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

## Layout and tests

As the Turnout skeleton (see `AGENTS.md`): `src/Domain/`, `src/Application/<UseCase>/`
(`SavePreferences`, `ReadPreferences`), `src/Infrastructure/` (PostgreSQL, in memory), and the
ways in: `src/Presentation/Http/` and `src/Presentation/Cli/` (`db:migrate`). The five kinds of
tests: `features/` (Behat), `tests/Unit/`, `tests/Ports/`, `tests/Contract/` (in memory and
PostgreSQL), `tests/EndToEnd/`.
