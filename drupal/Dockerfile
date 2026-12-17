# syntax=docker/dockerfile:1.27.0@sha256:bde3983e9c939224420ddaf6b784cc30e09b035a4dea01f581230c50809f372e
ARG REPOSITORY
ARG TAG
FROM ${REPOSITORY}/drupal:${TAG}

ARG TARGETARCH

COPY --link rootfs /
COPY --link themes/uncw_barrio /var/www/drupal/web/themes/custom/uncw_barrio
COPY --link modules/embargo_sync /var/www/drupal/web/modules/custom/embargo_sync
COPY --link modules/uncw_captions /var/www/drupal/web/modules/custom/uncw_captions

RUN --mount=type=cache,id=custom-drupal-composer-${TARGETARCH},sharing=locked,target=/root/.composer/cache \
    # No composer.lock: install resolves the newest versions allowed by composer.json. check composer.json advisories and patches if seeing errors.
    composer install -d /var/www/drupal && \
    # TODO: remove this sed when "lifecycle_link: See https://www.drupal.org/project/flysystem" in flysystem.info.yml no longer crashes Drupal.
    sed -i 's|^lifecycle_link: See |lifecycle_link: |' /var/www/drupal/web/modules/contrib/flysystem/flysystem.info.yml && \
    chown -R nginx:nginx /var/www/drupal && \
    cleanup.sh
