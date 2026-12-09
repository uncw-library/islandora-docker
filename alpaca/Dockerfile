ARG REPOSITORY
ARG TAG
FROM ${REPOSITORY}/alpaca:${TAG}
# islandora/alpaca hardcodes its derivative systems in alpaca.properties.tmpl.
# This appends a "whisper" system (queue -> the transcriber container) to that
# template and to ALPACA_DERIVATIVE_SYSTEMS, so the base image's list is kept
# if a newer tag adds systems. Enable it with ALPACA_DERIVATIVE_WHISPER_ENABLED=true
# in env_files/alpaca.env.

COPY --link whisper.properties.tmpl /tmp/whisper.properties.tmpl
RUN { echo; cat /tmp/whisper.properties.tmpl; } >> /etc/confd/templates/alpaca.properties.tmpl \
    && rm /tmp/whisper.properties.tmpl

ENV ALPACA_DERIVATIVE_SYSTEMS="${ALPACA_DERIVATIVE_SYSTEMS},whisper" \
    ALPACA_DERIVATIVE_WHISPER_ASYNC_CONSUMER=true \
    ALPACA_DERIVATIVE_WHISPER_CONSUMERS=-1 \
    ALPACA_DERIVATIVE_WHISPER_ENABLED=false \
    ALPACA_DERIVATIVE_WHISPER_MAX_CONSUMERS=-1 \
    ALPACA_DERIVATIVE_WHISPER_QUEUE=queue:islandora-connector-whisper \
    ALPACA_DERIVATIVE_WHISPER_URL=http://transcriber:8080/
