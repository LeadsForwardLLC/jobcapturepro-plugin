# Testing a released version

A throwaway WordPress site for trying the plugin the way customers get it: from the release zip, including updates. To work on the code, use the `docker-compose.yml` in the repository root instead. That one runs the plugin from your git checkout, which is never offered updates.

Run the commands from the repository root. You need Docker.

## Start the site

1. Run `docker compose -f testing/docker-compose.yml up -d`.
2. Open http://localhost:8889 and finish the WordPress setup. If you see a database error, wait a few seconds and reload.
3. Download `jobcapturepro.zip` from the [release](https://github.com/LeadsForwardLLC/jobcapturepro-plugin/releases) you want to test. To test an update, take an older one, 1.1.10 or later. Safari may unzip it, so use another browser.
4. Under **Plugins > Add Plugin > Upload Plugin**, install and activate the zip.
5. Under **Settings > General**, enter an API key with `read:companies` and `read:checkins`.
6. Publish a page with the shortcode `[jobcapturepro_full pagesize="3"]`. The small page size makes the slider fetch more check-ins from the browser when you reach the last one.

## Use staging

Releases call the production API, which doesn't accept staging keys. With one, the page says "Check back later". To switch the test site to staging:

```
bash testing/set-api-url.sh https://<staging API address>/v1
```

The staging address is in the README of the `jcp-backend` repository. The script changes only the plugin on the test site and prints the address now in use. An update replaces the plugin's files, so run it again after updating.

Reload the page. The map and check-ins should load, and the browser's Network tab should show calls to the staging address.

## Test an update

1. Under **Dashboard > Updates**, press **Check again**. The latest release should be offered.
2. Update the plugin. It should stay active, and the API key should still be saved.
3. Check that the new version calls production:

   ```
   docker compose -f testing/docker-compose.yml exec wp grep -r "define('JOBCAPTUREPRO_API_BASE_URL" wp-content/plugins
   ```

This covers the update button. WordPress's scheduled automatic updates may not run here, because the site can't reach its own address from inside the container.

## Clean up

`docker compose -f testing/docker-compose.yml down -v` removes the site and its database, including the API key.
