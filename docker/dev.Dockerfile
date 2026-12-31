# The images behind compose.yaml, for local development and tests. They hold
# nothing but tools: code and scripts are mounted.
FROM docker.io/library/node:24-bookworm-slim AS node

FROM docker.io/library/php:8.4-cli-bookworm AS dev
RUN apt-get update && apt-get install -y --no-install-recommends git unzip poppler-utils postgresql-client libpq-dev libzip-dev libpng-dev libicu-dev \
  && docker-php-ext-install -j"$(nproc)" pdo_pgsql pcntl zip gd intl bcmath sockets \
  && printf 'memory_limit=1G\nupload_max_filesize=20M\npost_max_size=20M\n' > /usr/local/etc/php/conf.d/dev.ini
COPY --from=docker.io/library/composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
ENV HOME=/tmp/home COMPOSER_HOME=/packages/composer COMPOSER_CACHE_DIR=/packages/composer npm_config_cache=/packages/npm npm_config_update_notifier=false npm_config_fund=false
WORKDIR /app

# The browser test. The version must be the one of @playwright/test in package-lock.json.
FROM dev AS e2e
ENV PLAYWRIGHT_BROWSERS_PATH=/ms-playwright
RUN HOME=/root npm_config_cache=/tmp/npm npx --yes playwright@1.59.1 install --with-deps chromium
