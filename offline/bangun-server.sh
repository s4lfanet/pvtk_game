#!/usr/bin/env bash
# Kompilasi server untuk HP Android (binary statis musl). Hasil: <folder>/arm64-v8a dan <folder>/armeabi-v7a.
# Butuh: cargo-zigbuild + ziglang (pip), dan pustaka target Rust
# (rustup target add ..., atau paket rust-src distro dengan RUSTC_BOOTSTRAP=1 dan FLAGS="-Z build-std=std,panic_abort").
set -euo pipefail
OUT="$(mkdir -p "${1:?folder hasil}" && cd "$1" && pwd)"
cd "$(dirname "$0")/../backend"
for pair in aarch64-unknown-linux-musl:arm64-v8a armv7-unknown-linux-musleabihf:armeabi-v7a; do
  RUSTFLAGS="-C link-self-contained=no -C target-feature=+crt-static" cargo zigbuild --release ${FLAGS:-} --target "${pair%:*}"
  mkdir -p "$OUT/${pair#*:}"
  cp "${CARGO_TARGET_DIR:-target}/${pair%:*}/release/pvtk-server" "$OUT/${pair#*:}/libpvtk.so"
done
