#!/usr/bin/env bash

set -euo pipefail

readonly checker_version='0.1.0'
readonly project_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
readonly cache_dir="${project_root}/build"

case "$(uname -s)-$(uname -m)" in
    Darwin-arm64)
        asset='ai-instruction-checker-0.1.0-macos-aarch64'
        expected_sha256='ee30d5a20943b410896d1c700a7681ba75d8ec871f70c6dc077263774d659ec9'
        ;;
    Darwin-x86_64)
        asset='ai-instruction-checker-0.1.0-macos-x86_64'
        expected_sha256='68d2ab5d2cd8568c5645aa3db78721e5e22b455477a412d07519b04f79f0440c'
        ;;
    Linux-aarch64)
        asset='ai-instruction-checker-0.1.0-linux-aarch64'
        expected_sha256='a841e02b02f684983c15d8d9c849537b3872cb69f5c13407c62bcbb5f73912c5'
        ;;
    Linux-x86_64)
        asset='ai-instruction-checker-0.1.0-linux-x86_64'
        expected_sha256='e1b40ea26bccd175653e29789ddcf03f3786f98a8cb9ef0085534595ed8eb3fc'
        ;;
    *)
        echo "Unsupported platform: $(uname -s)-$(uname -m)" >&2
        exit 1
        ;;
esac

readonly binary="${cache_dir}/${asset}"

verify_checksum() {
    local path="$1"
    local checksum

    checksum="$(shasum -a 256 "$path" | awk '{print $1}')"

    if [[ "$checksum" != "$expected_sha256" ]]; then
        echo "Checksum verification failed for ${path}" >&2
        exit 1
    fi
}

if [[ ! -f "$binary" ]]; then
    mkdir -p "$cache_dir"

    temporary_binary="$(mktemp "${cache_dir}/${asset}.XXXXXX")"
    trap 'rm -f "$temporary_binary"' EXIT

    curl --fail --location --silent --show-error \
        "https://github.com/agentic-vibes/ai-instruction-checker/releases/download/${checker_version}/${asset}" \
        --output "$temporary_binary"
    verify_checksum "$temporary_binary"
    chmod +x "$temporary_binary"
    mv "$temporary_binary" "$binary"
    trap - EXIT
fi

verify_checksum "$binary"

"$binary" check "$project_root" --config "$project_root/instruction-checker.toml" --profile all
