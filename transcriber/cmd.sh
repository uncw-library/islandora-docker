#!/usr/bin/env bash

set -eou pipefail

INPUT_URL="$1"
EXT="${INPUT_URL##*.}"
BASE_URL=$(dirname "$INPUT_URL")

input_temp=$(mktemp /tmp/whisper-input-XXXXXX)
output_file="${input_temp}_16khz.wav"
whisper_log="${input_temp}.log"

cleanup() {
  rm -f "$input_temp" "$input_temp.vtt" "$output_file" "$whisper_log"
}

trap cleanup EXIT

# all A/V files need to be 16-bit Little-Endian PCM
if [[ "$EXT" == "m3u8" ]]; then
  # For m3u8, replace relative *.ts URLs with absolute URL and stream with HLS demuxer
  cat | sed 's|^\([^#].*\)|'"$BASE_URL"'/\1|' | \
    ffmpeg -hide_banner -loglevel error \
    -protocol_whitelist https,fd,tls,tcp,pipe \
    -f hls -i - -vn -acodec pcm_s16le \
    -ar 16000 -ac 2 "$output_file" > /dev/null 2>&1
else
  # For other formats, pass input URL directly to ffmpeg to convert to wav
  ffmpeg -hide_banner -loglevel error \
    -i "$INPUT_URL" -vn -acodec pcm_s16le \
    -ar 16000 -ac 2 "$output_file" > /dev/null 2>&1
fi

if [ -n "${CUDA_VISIBLE_DEVICES:-}" ]; then
  best_gpu=$(nvidia-smi --query-gpu=memory.free --format=csv,noheader,nounits | \
    awk '{print $1}' | nl -v 0 | sort -k2 -nr | head -n"$WHISPER_PROCESSORS" | awk '{print $1}' | tr '\n' ',' | sed 's/,$/\n/')
  export CUDA_VISIBLE_DEVICES=$best_gpu
fi

# Build the whisper-cli arguments from the environment (see README for each setting).
whisper_args=(
  -t "$WHISPER_THREADS"
  -p "$WHISPER_PROCESSORS"
  -m "/app/models/ggml-${WHISPER_MODEL}.bin"
  -l "${WHISPER_LANGUAGE:-en}"
  --output-vtt
  -f "$output_file"
  --output-file "$input_temp"
)
if [ -n "${WHISPER_PROMPT:-}" ]; then
  whisper_args+=(--prompt "$WHISPER_PROMPT")
fi
# Voice-activity detection: only transcribe detected speech.
if [ "${WHISPER_VAD:-true}" = "true" ]; then
  whisper_args+=(--vad --vad-model "/app/models/ggml-${WHISPER_VAD_MODEL}.bin")
fi
# 0 = do not feed earlier text back in as context, which stops repetition loops. -1 = whisper's default.
if [ -n "${WHISPER_MAX_CONTEXT:-}" ]; then
  whisper_args+=(-mc "$WHISPER_MAX_CONTEXT")
fi
# Suppress non-speech tokens such as [MUSIC] or (applause).
if [ "${WHISPER_SUPPRESS_NST:-true}" = "true" ]; then
  whisper_args+=(-sns)
fi
# Anything else whisper-cli accepts, e.g. "-bs 5 -nth 0.6".
if [ -n "${WHISPER_EXTRA_ARGS:-}" ]; then
  read -r -a extra_args <<< "$WHISPER_EXTRA_ARGS"
  whisper_args+=("${extra_args[@]}")
fi

whisper_status=0
/app/whisper-cli "${whisper_args[@]}" > "$whisper_log" 2>&1 || whisper_status=$?

if [ "$whisper_status" -ne 0 ]; then
  echo "whisper-cli exited with status ${whisper_status}: $(cat "$whisper_log")" >&2
  exit 1
fi

if [ ! -s "$input_temp.vtt" ] || ! grep -q WEBVTT "$input_temp.vtt"; then
  echo "whisper-cli exited successfully but produced no valid VTT output: $(cat "$whisper_log")" >&2
  exit 1
fi

cat "$input_temp.vtt"
