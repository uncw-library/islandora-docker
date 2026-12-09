# Islanodora Docker

Downstream output of https://github.com/Islandora-Devops/isle-site-template.  Heavily modified & trimmed.

## Update steps
   - check upstream for the latest image versions.  Bump the .env to those versions.
   - check for upstream changes to env_files variables.
   - check for upstream code/config changes.

Why not just use isle-site-template as is?
   - that repo installed a root cert on my work macbook
   - more explicit env setup, fewer shared variables
   - simpler docker-compose.yml

## Dev box
   - `unzip env_files.zip`
   - set the values in env_files folder (not git committed):
      - use same values for MATCH_x items across the files
      - change CHANGEME items to a unique value
      - others can stay as they are
   - make the ./env_files jwt files
      - run in bash shell:  `source make_jwt_files.sh`
   - make the ./dev_certs files
      - run in bash shell: `source make_cert_files.sh`

## Start the dev box
   ```
   docker compose up -d && docker compose logs -f
   docker compose exec islandora drush updatedb
   docker compose exec islandora drush cache-rebuild
   ```

## Refresh the solr index
   ```
   docker compose exec islandora drush search-api:reset-tracker
   docker compose exec islandora drush search-api:index
   ```

## Refresh the Blazegraph index
   (this can take a long time)
   ```
   docker compose exec islandora drush php:eval '\Drupal::service("account_switcher")->switchTo(\Drupal\user\Entity\User::load(1)); foreach (["node" => "index_node_in_triplestore", "media" => "index_media_in_triplestore", "taxonomy_term" => "index_taxonomy_term_in_the_triplestore"] as $t => $a) { $ids = \Drupal::entityQuery($t)->accessCheck(FALSE)->execute(); \Drupal::entityTypeManager()->getStorage("action")->load($a)->execute(\Drupal::entityTypeManager()->getStorage($t)->loadMultiple($ids)); echo count($ids) . " $t queued\n"; }'
   ```

## Look at your dev container's web UIs
   - Traefik: https://traefik.islandora.dev/dashboard/#/
   - Drupal: https://islandora.dev/admin/content
   - Fedora: https://fcrepo.islandora.dev/fcrepo/rest
   - Blazegraph: https://blazegraph.islandora.dev/bigdata/#query
      - First select the 'islandora' namespace (Namespaces tab -> "Use" next to islandora).
      - The page defaults to the empty 'kb' namespace, so queries there return 0 results.
      - An example SPARQL query:
         ```
         PREFIX pcdm: <http://pcdm.org/models#>
         PREFIX dcterms: <http://purl.org/dc/terms/>
         SELECT ?item ?title ?type
         WHERE {
            ?item a ?type .
            FILTER(?type IN (pcdm:Collection, pcdm:Object))
            OPTIONAL { ?item dcterms:title ?title }
         }
         ORDER BY ?type ?title
         ```
   - ActiveMQ: https://activemq.islandora.dev/admin/queues.jsp    
      - user "admin"
      - password from ./env_files/activemq.env
   - Cantaloupe: https://islandora.dev/cantaloupe/health
   - Solr: https://solr.islandora.dev/solr/#/default/query



## Hard refresh
   ```
   docker compose down -v      # removes every volume, incl. fcrepo-data, drupal-public, drupal-private
   (?? make new certs_files & new jwt_files ??)
   docker compose up -d && docker compose logs -f
   ```

## To build images
   The Islandora version lives in one place: `ISLANDORA_TAG` in `.env` (next to docker-compose.yml).
   For a fully fresh build (ignore cached layers and re-pull the base images):
   ```
   source .env        # sets ISLANDORA_TAG
   docker login
   for svc in drupal solr alpaca transcriber; do
   docker buildx build --pull --platform linux/amd64,linux/arm64 \
      --build-arg REPOSITORY=islandora --build-arg TAG=$ISLANDORA_TAG \
      -t uncwlibrary/islandora-$svc:$ISLANDORA_TAG --push ./$svc
   done
   docker compose pull
   ```

## Production
   - use the branch matching your servername
   - set the env_files
   - run `./make_jwt_files.sh`



## Enabling the "3D Object" model (for .glb / .gltf imports)
An existing site (installed before `install.sh` ran this migration) lacks the "3D Object" term, so Workbench rows with
`field_model: 3D Object` fail with `422 field_model.0.target_id: This value should be of the correct primitive type`.
Add it once:
```bash
docker exec islandora drush migrate:status dgi_3d_islandora_model     # expect Total 1, Imported 0
docker exec islandora drush migrate:import dgi_3d_islandora_model --userid=1
docker exec islandora drush sqlq "select tid,name from taxonomy_term_field_data where name='3D Object'"
```

Only `.glb` and `.gltf` with embedded buffers display in the viewer. Use a real model file.

## Database notes
   - `islandora_drupal`: Drupal's content, config, users, taxonomy, media records (~400 MB, ~320 tables).
      - (db + user) is created on first start by the mariadb image from `MYSQL_DATABASE`/`MYSQL_USER`/`MYSQL_PASSWORD` in `env_files/mariadb.env`. `DRUPAL_DEFAULT_DB_*` in `env_files/drupal.env` must match.
   - `fcrepo`: Fedora's index only (containment, ID map, search); the files themselves live in the `fcrepo-data` volume (~15 MB, 14 tables).
      - (db + user) is created by the fcrepo container's setup script from `FCREPO_DB_*` in `env_files/fcrepo.env`.
   - Data lives in the `mariadb-data` volume. If `fcrepo-data` is wiped but `mariadb-data` is kept (or the reverse), Fedora's index goes stale and uploads fail. `docker compose down -v` removes both together (see Hard refresh).

