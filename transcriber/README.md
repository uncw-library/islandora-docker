# Transcriber

Whisper as a service: returns a WebVTT caption file for an audio or video file. Used by Alpaca's `whisper`
derivative system (see `../alpaca`) and the `uncw_captions` Drupal module (see `../drupal/modules/uncw_captions`).

This image extends the upstream `islandora/transcriber:${ISLANDORA_TAG}` (isle-buildkit: whisper.cpp + scyllaridae,
`medium.en` model) with:

- the `large-v3-turbo` model (8-bit quantized) instead of `medium.en`,
- Silero voice-activity detection (VAD), which stops text being invented during silence,
- `cmd.sh`, replacing upstream's, so the settings below take effect.

Rebuild after changing anything in this folder: `docker compose build transcriber && docker compose up -d transcriber`.

## Settings

All settings are environment variables. Set them in `env_files/transcriber.env` (the defaults are listed there,
commented out) and recreate the container; no rebuild is needed, except to change the model
(see [Build arguments](#build-arguments)).

| Environment Variable   | Default | Description                                                                                                                                         |
| :--------------------- | :------ | :-------------------------------------------------------------------------------------------------------------------------------------------------- |
| `WHISPER_PROCESSORS`   | `1`     | How many processors the transcription service will use to transcribe the A/V. Values above 1 split the audio into chunks and change the output.      |
| `WHISPER_THREADS`      | `2`     | How many threads the transcription service will use to transcribe the A/V.                                                                          |
| `WHISPER_LANGUAGE`     | `en`    | Spoken language code, or `auto` to detect it. Needs a multilingual model.                                                                           |
| `WHISPER_PROMPT`       | _empty_ | Optional text to bias the transcription toward names and terms, e.g. `WWAY, Wilmington, UNCW`.                                                      |
| `WHISPER_VAD`          | `true`  | Only transcribe detected speech (Silero VAD). Prevents text, such as repeated lines, being invented during silence or noise. `false` turns it off.  |
| `WHISPER_MAX_CONTEXT`  | `0`     | Number of earlier text tokens fed back in as context. `0` stops repetition loops; `-1` is whisper.cpp's default.                                    |
| `WHISPER_SUPPRESS_NST` | `true`  | Suppress non-speech tokens such as `[MUSIC]`.                                                                                                       |
| `WHISPER_EXTRA_ARGS`   | _empty_ | Any other `whisper-cli` arguments, space separated, e.g. `-bs 5 -nth 0.6`.                                                                          |

## Build arguments

| Build argument      | Default             | Description                                                                                                                                                     |
| :------------------ | :------------------ | :-------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `WHISPER_MODEL`     | `large-v3-turbo-q8_0` | Model baked into the image. Any name accepted by whisper.cpp's `download-ggml-model.sh` (shipped in the base image's `/app/models`), including quantized ones (`large-v3-turbo-q5_0` is smaller and faster). |
| `WHISPER_VAD_MODEL` | `silero-v6.2.0`     | Voice-activity-detection model baked into the image (`download-vad-model.sh`).                                                                          |

To use a different model, add it under `build.args` for `transcriber` in `docker-compose.yml`
(for example `WHISPER_MODEL: large-v3-turbo-q5_0`) and rebuild.

## Attribution

- [OpenAI/whisper](https://github.com/openai/whisper)
- [ggerganov/whisper.cpp](https://github.com/ggerganov/whisper.cpp) to interact with the OpenAI Whisper model
