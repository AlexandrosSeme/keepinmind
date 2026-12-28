#!/usr/bin/env python3
"""
Reception door listener for a USB keyboard-wedge QR scanner.

The Melos page does not need to be open. This program hears the scanner on
the reception computer and posts only live member entry tokens (MEL1...).
Other typing is ignored and is not saved.

Windows:
  py -3 scripts/reception_scanner.py

Config file next to this script, or scripts/.env.reception-scanner:
  MELOS_API_URL=https://api.melos.gr/api/v1
  MELOS_EMAIL=reception@...
  MELOS_PASSWORD=...
"""

from __future__ import annotations

import json
import os
import re
import sys
import threading
import time
import urllib.error
import urllib.request
from pathlib import Path

TOKEN_RE = re.compile(r"MEL1\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+")
SCAN_END_MS = 0.12
DUPLICATE_SECONDS = 2.0

GREEK_KEY_TO_LATIN = {
    ";": "q",
    ":": "Q",
    "ς": "w",
    "΅": "W",
    "ε": "e",
    "Ε": "E",
    "ρ": "r",
    "Ρ": "R",
    "τ": "t",
    "Τ": "T",
    "υ": "y",
    "Υ": "Y",
    "θ": "u",
    "Θ": "U",
    "ι": "i",
    "Ι": "I",
    "ο": "o",
    "Ο": "O",
    "π": "p",
    "Π": "P",
    "α": "a",
    "Α": "A",
    "σ": "s",
    "Σ": "S",
    "δ": "d",
    "Δ": "D",
    "φ": "f",
    "Φ": "F",
    "γ": "g",
    "Γ": "G",
    "η": "h",
    "Η": "H",
    "ξ": "j",
    "Ξ": "J",
    "κ": "k",
    "Κ": "K",
    "λ": "l",
    "Λ": "L",
    "ζ": "z",
    "Ζ": "Z",
    "χ": "x",
    "Χ": "X",
    "ψ": "c",
    "Ψ": "C",
    "ω": "v",
    "Ω": "V",
    "β": "b",
    "Β": "B",
    "ν": "n",
    "Ν": "N",
    "μ": "m",
    "Μ": "M",
}


def recover_greek_layout(text: str) -> str:
    return "".join(GREEK_KEY_TO_LATIN.get(char, char) for char in text)


def extract_token(raw: str) -> str | None:
    compact = re.sub(r"\s+", "", raw.replace("\ufeff", "").strip())
    compact = re.sub(r"^\][A-Za-z]\d", "", compact)
    match = TOKEN_RE.search(compact) or TOKEN_RE.search(recover_greek_layout(compact))
    return match.group(0) if match else None


def load_config() -> dict[str, str]:
    values = {
        "MELOS_API_URL": os.environ.get("MELOS_API_URL", "https://api.melos.gr/api/v1"),
        "MELOS_EMAIL": os.environ.get("MELOS_EMAIL", ""),
        "MELOS_PASSWORD": os.environ.get("MELOS_PASSWORD", ""),
    }
    config_path = Path(__file__).with_name(".env.reception-scanner")
    if config_path.exists():
        for line in config_path.read_text(encoding="utf-8").splitlines():
            line = line.strip()
            if not line or line.startswith("#") or "=" not in line:
                continue
            key, value = line.split("=", 1)
            values[key.strip()] = value.strip().strip('"').strip("'")
    if not values["MELOS_EMAIL"] or not values["MELOS_PASSWORD"]:
        raise SystemExit(
            "Missing MELOS_EMAIL or MELOS_PASSWORD in scripts/.env.reception-scanner"
        )
    values["MELOS_API_URL"] = values["MELOS_API_URL"].rstrip("/")
    return values


class MelosDoor:
    def __init__(self, config: dict[str, str]) -> None:
        self.api = config["MELOS_API_URL"]
        self.email = config["MELOS_EMAIL"]
        self.password = config["MELOS_PASSWORD"]
        self.token = ""
        self.last_token = ""
        self.last_at = 0.0
        self.lock = threading.Lock()

    def request(self, method: str, path: str, body: dict | None = None, auth: bool = True) -> dict:
        data = None if body is None else json.dumps(body).encode("utf-8")
        headers = {"Accept": "application/json", "Content-Type": "application/json"}
        if auth:
            headers["Authorization"] = f"Bearer {self.token}"
        req = urllib.request.Request(self.api + path, data=data, headers=headers, method=method)
        try:
            with urllib.request.urlopen(req, timeout=15) as response:
                raw = response.read().decode("utf-8")
                return json.loads(raw) if raw else {}
        except urllib.error.HTTPError as error:
            raw = error.read().decode("utf-8", errors="replace")
            try:
                payload = json.loads(raw) if raw else {}
            except json.JSONDecodeError:
                payload = {"message": raw}
            payload["_status"] = error.code
            return payload

    def login(self) -> None:
        payload = self.request(
            "POST",
            "/auth/login",
            {
                "email": self.email,
                "password": self.password,
                "device_name": "reception-scanner",
            },
            auth=False,
        )
        token = (payload.get("data") or {}).get("token") or payload.get("token")
        if not token:
            raise SystemExit("Reception scanner login failed.")
        self.token = str(token)
        print("Reception scanner signed in.", flush=True)

    def submit(self, raw: str) -> None:
        token = extract_token(raw)
        if not token:
            return
        now = time.time()
        with self.lock:
            if token == self.last_token and now - self.last_at < DUPLICATE_SECONDS:
                return
            self.last_token = token
            self.last_at = now
        if not self.token:
            self.login()
        payload = self.request(
            "POST",
            "/attendance/check-in",
            {"code": token, "method": "qr"},
        )
        if payload.get("_status") == 401:
            self.login()
            payload = self.request(
                "POST",
                "/attendance/check-in",
                {"code": token, "method": "qr"},
            )
        status = payload.get("_status", 201)
        if status in (200, 201):
            print("Check-in saved.", flush=True)
            return
        message = payload.get("message") or "Check-in rejected."
        print(message, flush=True)


class ScanBuffer:
    def __init__(self, door: MelosDoor) -> None:
        self.door = door
        self.chars: list[str] = []
        self.timer: threading.Timer | None = None
        self.lock = threading.Lock()

    def add(self, char: str) -> None:
        with self.lock:
            self.chars.append(char)
            self.arm()

    def finish(self) -> None:
        with self.lock:
            raw = "".join(self.chars)
            self.chars = []
            if self.timer is not None:
                self.timer.cancel()
                self.timer = None
        if raw:
            threading.Thread(target=self.door.submit, args=(raw,), daemon=True).start()

    def arm(self) -> None:
        if self.timer is not None:
            self.timer.cancel()
        self.timer = threading.Timer(SCAN_END_MS, self.finish)
        self.timer.daemon = True
        self.timer.start()


def run_windows(buffer: ScanBuffer) -> None:
    import ctypes
    from ctypes import wintypes

    user32 = ctypes.windll.user32
    kernel32 = ctypes.windll.kernel32
    wh_keyboard_ll = 13
    wm_keydown = 0x0100
    wm_syskeydown = 0x0104
    vk_return = 0x0D

    class KBDLLHOOKSTRUCT(ctypes.Structure):
        _fields_ = [
            ("vkCode", wintypes.DWORD),
            ("scanCode", wintypes.DWORD),
            ("flags", wintypes.DWORD),
            ("time", wintypes.DWORD),
            ("dwExtraInfo", ctypes.c_size_t),
        ]

    hook_proc = ctypes.WINFUNCTYPE(
        ctypes.c_long, ctypes.c_int, wintypes.WPARAM, wintypes.LPARAM
    )

    def vk_to_char(vk: int, scan: int) -> str:
        state = (ctypes.c_ubyte * 256)()
        if not user32.GetKeyboardState(state):
            return ""
        buf = (ctypes.c_wchar * 8)()
        written = user32.ToUnicode(vk, scan, state, buf, 8, 0)
        return buf.value if written > 0 else ""

    def callback(code: int, wparam: int, lparam: int) -> int:
        if code >= 0 and wparam in (wm_keydown, wm_syskeydown):
            info = ctypes.cast(lparam, ctypes.POINTER(KBDLLHOOKSTRUCT)).contents
            if info.vkCode == vk_return:
                buffer.finish()
            else:
                char = vk_to_char(info.vkCode, info.scanCode)
                if char and char.isprintable():
                    buffer.add(char)
        return user32.CallNextHookEx(None, code, wparam, lparam)

    callback_ref = hook_proc(callback)
    hook = user32.SetWindowsHookExW(wh_keyboard_ll, callback_ref, kernel32.GetModuleHandleW(None), 0)
    if not hook:
        raise SystemExit("Could not listen to the USB scanner.")
    print("Reception scanner is listening. The Melos page can stay closed.", flush=True)
    msg = wintypes.MSG()
    while user32.GetMessageW(ctypes.byref(msg), None, 0, 0) != 0:
        user32.TranslateMessage(ctypes.byref(msg))
        user32.DispatchMessageW(ctypes.byref(msg))


def main() -> None:
    if len(sys.argv) == 3 and sys.argv[1] == "--token":
        print(extract_token(sys.argv[2]) or "")
        return
    if sys.platform != "win32":
        raise SystemExit("Run this listener on the Windows reception computer.")
    door = MelosDoor(load_config())
    door.login()
    run_windows(ScanBuffer(door))


if __name__ == "__main__":
    main()
