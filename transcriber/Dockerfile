ARG REPOSITORY
ARG TAG
FROM ${REPOSITORY}/transcriber:${TAG}
# islandora/transcriber is whisper.cpp + scyllaridae with the medium.en model.
# This adds: a better model (quantized large-v3-turbo), Silero VAD, and a cmd.sh
# that reads the WHISPER_* settings below (see ./cmd.sh). Variables are documented
# commented out in env_files/transcriber.env; set them there to change them.

ARG WHISPER_MODEL=large-v3-turbo-q8_0
ARG WHISPER_VAD_MODEL=silero-v6.2.0

# The base image ships whisper.cpp's download scripts in /app/models.
RUN cd /app/models \
    && bash ./download-ggml-model.sh "${WHISPER_MODEL}" \
    && bash ./download-vad-model.sh "${WHISPER_VAD_MODEL}" \
    && test -s "ggml-${WHISPER_MODEL}.bin" \
    && test -s "ggml-${WHISPER_VAD_MODEL}.bin"

COPY --link --chmod=755 cmd.sh /app/cmd.sh

ENV WHISPER_MODEL=${WHISPER_MODEL} \
    WHISPER_VAD_MODEL=${WHISPER_VAD_MODEL} \
    WHISPER_LANGUAGE=en \
    WHISPER_PROMPT="" \
    WHISPER_VAD=true \
    WHISPER_MAX_CONTEXT=0 \
    WHISPER_SUPPRESS_NST=true \
    WHISPER_EXTRA_ARGS="" \
    WHISPER_PROCESSORS=1 \
    WHISPER_THREADS=2
