#!/usr/bin/env python3
"""
Diego Music Store - Local Print Agent (v1.1.0)
Lightweight HTTP Server for Direct/Silent Printing on Windows, macOS, and Linux.
Runs on 127.0.0.1:18920
"""

import os
import sys
import json
import base64
import shutil
import tempfile
import threading
import subprocess
import platform
from datetime import datetime
from http.server import HTTPServer, BaseHTTPRequestHandler
from urllib.parse import urlparse, parse_qs

PORT = 18920
VERSION = "1.1.0"
AGENT_NAME = "Diego Print Agent"

def get_installed_printers():
    """Detect all installed printer names on the current operating system."""
    system = platform.system()
    printers = []

    if system == "Windows":
        # 1. Try win32print if installed
        try:
            import win32print
            flags = win32print.PRINTER_ENUM_LOCAL | win32print.PRINTER_ENUM_CONNECTIONS
            installed = win32print.EnumPrinters(flags)
            for p in installed:
                # p[2] is the printer name
                if p[2] and p[2] not in printers:
                    printers.append(p[2])
            if printers:
                return printers
        except ImportError:
            pass

        # 2. Fallback to PowerShell Get-Printer
        try:
            cmd = ['powershell', '-NoProfile', '-Command', 'Get-Printer | Select-Object -ExpandProperty Name']
            result = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, timeout=5)
            if result.returncode == 0:
                lines = [line.strip() for line in result.stdout.strip().splitlines() if line.strip()]
                for p in lines:
                    if p not in printers:
                        printers.append(p)
            if printers:
                return printers
        except Exception:
            pass

        # 3. Fallback to wmic
        try:
            cmd = ['wmic', 'printer', 'get', 'name']
            result = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, timeout=5)
            if result.returncode == 0:
                lines = [line.strip() for line in result.stdout.strip().splitlines() if line.strip() and line.strip().lower() != 'name']
                for p in lines:
                    if p not in printers:
                        printers.append(p)
        except Exception:
            pass

    elif system in ["Linux", "Darwin"]:
        # Try lpstat -p
        try:
            result = subprocess.run(['lpstat', '-p'], stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, timeout=5)
            if result.returncode == 0:
                for line in result.stdout.splitlines():
                    # Format: "printer Printer_Name is idle..."
                    parts = line.split()
                    if len(parts) >= 2 and parts[0] == 'printer':
                        printers.append(parts[1])
        except Exception:
            pass

    # If no physical printer detected or in development/container, provide sample mock printers
    if not printers:
        if system == "Windows":
            printers = ["Microsoft Print to PDF", "OneNote for Windows 10"]
        else:
            printers = ["Default_Thermal_Printer (Mock)", "Default_Barcode_Printer (Mock)"]

    return printers

def print_raw_windows(printer_name, raw_bytes, doc_name="Diego Print Job"):
    """Send raw bytes directly to a Windows printer spooler."""
    try:
        import win32print
        hPrinter = win32print.OpenPrinter(printer_name)
        try:
            hJob = win32print.StartDocPrinter(hPrinter, 1, (doc_name, None, "RAW"))
            try:
                win32print.StartPagePrinter(hPrinter)
                win32print.WritePrinter(hPrinter, raw_bytes)
                win32print.EndPagePrinter(hPrinter)
            finally:
                win32print.EndDocPrinter(hPrinter)
        finally:
            win32print.ClosePrinter(hPrinter)
        return True, "Cetak berhasil terkirim ke spooler Windows."
    except ImportError:
        # Fallback to temporary file printing via PowerShell
        import tempfile
        try:
            with tempfile.NamedTemporaryFile(delete=False, suffix=".prn") as tmp:
                tmp.write(raw_bytes)
                tmp_path = tmp.name

            ps_cmd = f'Copy-Item -Path "{tmp_path}" -Destination "\\\\localhost\\{printer_name}"'
            subprocess.run(['powershell', '-NoProfile', '-Command', ps_cmd], check=False, timeout=5)
            try:
                os.remove(tmp_path)
            except Exception:
                pass
            return True, "Cetak diproses via Windows spooler copy."
        except Exception as e:
            return False, f"Gagal mencetak: {str(e)}"
    except Exception as e:
        return False, f"Windows Printer Error: {str(e)}"

def print_raw_cups(printer_name, raw_bytes):
    """Send raw data to CUPS on Linux/macOS."""
    try:
        try:
            status_res = subprocess.run(['lpstat', '-p', printer_name], stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, timeout=3)
            if status_res.returncode == 0 and 'disabled' in status_res.stdout.lower():
                return False, f"Printer '{printer_name}' sedang berstatus disabled/paused di CUPS. Jalankan 'cupsenable {printer_name}' atau Resume Printer di CUPS."
        except Exception:
            pass

        proc = subprocess.Popen(['lp', '-d', printer_name, '-o', 'raw'], stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        out, err = proc.communicate(input=raw_bytes, timeout=5)
        if proc.returncode == 0:
            return True, "Cetak berhasil dikirim ke CUPS."
        return False, f"CUPS Error: {err.decode('utf-8', errors='ignore')}"
    except Exception as e:
        return False, f"Linux/macOS Print Error: {str(e)}"

def send_to_printer(printer_name, raw_bytes, doc_name="Diego Print"):
    """Dispatch raw print job to the appropriate OS handler."""
    system = platform.system()
    if system == "Windows":
        return print_raw_windows(printer_name, raw_bytes, doc_name)
    elif system in ["Linux", "Darwin"]:
        return print_raw_cups(printer_name, raw_bytes)
    else:
        return True, f"Mock print simulated for {printer_name} ({len(raw_bytes)} bytes)."

def _schedule_temp_cleanup(file_path, delay_seconds=30):
    """Delete a temporary file asynchronously after a delay."""
    def _cleanup():
        try:
            if os.path.exists(file_path):
                os.remove(file_path)
        except Exception:
            pass

    timer = threading.Timer(delay_seconds, _cleanup)
    timer.daemon = True
    timer.start()

def _normalize_pdf_media(paper_size):
    size_key = str(paper_size or "A5").strip().lower()
    if size_key == "a4":
        return "A4"
    if size_key == "letter":
        return "Letter"
    return "A5"

def print_pdf_cups(printer_name, pdf_bytes, paper_size="A5", doc_name="Diego Invoice PDF"):
    """Print a PDF document directly through CUPS on Linux/macOS."""
    tmp_path = None
    try:
        try:
            status_res = subprocess.run(['lpstat', '-p', printer_name], stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, timeout=3)
            if status_res.returncode == 0 and 'disabled' in status_res.stdout.lower():
                return False, f"Printer '{printer_name}' sedang berstatus disabled/paused di CUPS. Jalankan 'cupsenable {printer_name}' atau Resume Printer di CUPS."
        except Exception:
            pass

        with tempfile.NamedTemporaryFile(delete=False, suffix=".pdf") as tmp:
            tmp.write(pdf_bytes)
            tmp_path = tmp.name

        media = _normalize_pdf_media(paper_size)
        cmd = [
            'lp',
            '-d', printer_name,
            '-t', doc_name,
            '-o', f'media={media}',
            '-o', 'fit-to-page',
            tmp_path,
        ]
        result = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, timeout=15)
        if result.returncode == 0:
            return True, f"PDF ({media}) berhasil dikirim ke CUPS [{printer_name}]."
        err_msg = (result.stderr or result.stdout or '').strip()
        return False, f"CUPS PDF Error: {err_msg}"
    except Exception as e:
        return False, f"Linux/macOS PDF Print Error: {str(e)}"
    finally:
        if tmp_path and os.path.exists(tmp_path):
            try:
                os.remove(tmp_path)
            except Exception:
                pass

def _find_windows_exe(names, extra_paths):
    for name in names:
        found = shutil.which(name)
        if found and os.path.exists(found):
            return found
    for path in extra_paths:
        if path and os.path.exists(path):
            return path
    return None

def print_pdf_windows(printer_name, pdf_bytes, paper_size="A5", doc_name="Diego Invoice PDF"):
    """Print a PDF document silently on Windows using SumatraPDF, Acrobat, or ShellExecute."""
    tmp_path = None
    defer_cleanup = False
    try:
        with tempfile.NamedTemporaryFile(delete=False, suffix=".pdf") as tmp:
            tmp.write(pdf_bytes)
            tmp_path = tmp.name

        media = _normalize_pdf_media(paper_size)
        local_app = os.environ.get("LOCALAPPDATA", "")
        prog_files = os.environ.get("ProgramFiles", r"C:\Program Files")
        prog_files_x86 = os.environ.get("ProgramFiles(x86)", r"C:\Program Files (x86)")

        # 1. SumatraPDF (preferred: truly silent and synchronous)
        sumatra = _find_windows_exe(
            ["SumatraPDF.exe", "SumatraPDF"],
            [
                os.path.join(prog_files, "SumatraPDF", "SumatraPDF.exe"),
                os.path.join(prog_files_x86, "SumatraPDF", "SumatraPDF.exe"),
                os.path.join(local_app, "SumatraPDF", "SumatraPDF.exe") if local_app else "",
            ],
        )
        if sumatra:
            cmd = [
                sumatra,
                '-print-to', printer_name,
                '-silent',
                '-print-settings', 'portrait,fit',
                tmp_path,
            ]
            result = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, timeout=20)
            if result.returncode == 0:
                return True, f"PDF ({media}) berhasil dicetak via SumatraPDF ke [{printer_name}]."
            return False, f"SumatraPDF Error: {(result.stderr or result.stdout or '').strip()}"

        # 2. Adobe Acrobat Reader / Acrobat
        acrobat = _find_windows_exe(
            ["AcroRd32.exe", "Acrobat.exe"],
            [
                os.path.join(prog_files, "Adobe", "Acrobat DC", "Acrobat", "Acrobat.exe"),
                os.path.join(prog_files_x86, "Adobe", "Acrobat Reader DC", "Reader", "AcroRd32.exe"),
                os.path.join(prog_files, "Adobe", "Acrobat Reader DC", "Reader", "AcroRd32.exe"),
            ],
        )
        if acrobat:
            subprocess.Popen([acrobat, '/t', tmp_path, printer_name])
            defer_cleanup = True
            _schedule_temp_cleanup(tmp_path, 30)
            return True, f"PDF ({media}) dikirim ke Acrobat Reader untuk dicetak ke [{printer_name}]."

        # 3. win32api.ShellExecute printto
        try:
            import win32api
            win32api.ShellExecute(0, "printto", tmp_path, f'"{printer_name}"', ".", 0)
            defer_cleanup = True
            _schedule_temp_cleanup(tmp_path, 30)
            return True, f"PDF ({media}) dikirim via Windows ShellExecute ke [{printer_name}]."
        except Exception:
            pass

        # 4. Fallback: PowerShell Start-Process -Verb PrintTo
        safe_path = tmp_path.replace("'", "''")
        safe_printer = str(printer_name).replace("'", "''")
        ps_cmd = f"Start-Process -FilePath '{safe_path}' -Verb PrintTo -ArgumentList '{safe_printer}'"
        subprocess.run(['powershell', '-NoProfile', '-Command', ps_cmd], check=False, timeout=15)
        defer_cleanup = True
        _schedule_temp_cleanup(tmp_path, 30)
        return True, f"PDF ({media}) dikirim via PowerShell PrintTo ke [{printer_name}]."
    except Exception as e:
        return False, f"Windows PDF Print Error: {str(e)}"
    finally:
        if tmp_path and not defer_cleanup and os.path.exists(tmp_path):
            try:
                os.remove(tmp_path)
            except Exception:
                pass

def send_pdf_to_printer(printer_name, pdf_bytes, paper_size="A5", doc_name="Diego Invoice PDF"):
    """Dispatch PDF print job to the appropriate OS handler."""
    system = platform.system()
    if system == "Windows":
        return print_pdf_windows(printer_name, pdf_bytes, paper_size, doc_name)
    elif system in ["Linux", "Darwin"]:
        return print_pdf_cups(printer_name, pdf_bytes, paper_size, doc_name)
    else:
        return True, f"Mock PDF print simulated for {printer_name} ({len(pdf_bytes)} bytes, {paper_size})."

class PrintAgentHandler(BaseHTTPRequestHandler):
    def _send_cors_headers(self):
        self.send_header('Access-Control-Allow-Origin', '*')
        self.send_header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
        self.send_header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Access-Control-Request-Private-Network')
        self.send_header('Access-Control-Allow-Private-Network', 'true')

    def do_OPTIONS(self):
        self.send_response(200)
        self._send_cors_headers()
        self.end_headers()

    def _respond_json(self, status_code, data):
        self.send_response(status_code)
        self._send_cors_headers()
        self.send_header('Content-Type', 'application/json; charset=utf-8')
        self.end_headers()
        self.wfile.write(json.dumps(data).encode('utf-8'))

    def do_GET(self):
        parsed = urlparse(self.path)
        path = parsed.path

        if path == "/" or path == "/api/status":
            self._respond_json(200, {
                "status": "online",
                "name": AGENT_NAME,
                "version": VERSION,
                "platform": platform.system(),
                "node": platform.node(),
                "port": PORT,
                "capabilities": ["receipt", "barcode", "invoice_pdf"]
            })
        elif path == "/api/printers":
            printers = get_installed_printers()
            self._respond_json(200, {
                "status": "success",
                "count": len(printers),
                "printers": printers
            })
        else:
            self._respond_json(404, {"status": "error", "message": "Endpoint not found."})

    def do_POST(self):
        parsed = urlparse(self.path)
        path = parsed.path

        # Read JSON body
        content_length = int(self.headers.get('Content-Length', 0))
        body_bytes = self.rfile.read(content_length)
        try:
            payload = json.loads(body_bytes.decode('utf-8')) if body_bytes else {}
        except Exception:
            payload = {}

        if path == "/api/test/receipt":
            printer_name = payload.get("printer")
            if not printer_name:
                self._respond_json(400, {"status": "error", "message": "Printer name is required."})
                return

            custom_text = payload.get("raw_text", "")
            if custom_text:
                raw_data = custom_text.encode('utf-8', errors='ignore')
                if payload.get("cut", True):
                    raw_data += b"\n\n\n\x1d\x56\x41\x10"
            else:
                # Construct ESC/POS sample test receipt
                # ESC @ (Initialize), ESC a 1 (Center), etc.
                lines = [
                    b'\x1b\x40', # Init
                    b'\x1b\x61\x01', # Center align
                    b'\x1b\x21\x30', # Double height & width
                    b'DIEGO MUSIC STORE\n',
                    b'\x1b\x21\x00', # Normal font
                    b'*** TEST CETAK STRUK BERHASIL ***\n',
                    b'--------------------------------\n',
                    b'\x1b\x61\x00', # Left align
                    f"Waktu Cetak : {datetime.now().strftime('%d/%m/%Y %H:%M:%S')}\n".encode('utf-8', errors='ignore'),
                    f"Target Driver: {printer_name}\n".encode('utf-8', errors='ignore'),
                    f"Status Agent: Terhubung (v{VERSION})\n".encode('utf-8', errors='ignore'),
                    b"--------------------------------\n",
                    b"Item Sample 1       x1   Rp  50.000\n",
                    b"Item Sample 2       x2   Rp 150.000\n",
                    b"--------------------------------\n",
                    b"TOTAL BELANJA            Rp 200.000\n",
                    b"================================\n",
                    b'\x1b\x61\x01', # Center align
                    b'Direct Print Agent Berfungsi Sempurna!\n\n',
                    b'\x1d\x56\x41\x10', # Paper Cut
                    b'\x1b\x70\x00\x19\xfa' # Cash drawer kick pulse
                ]
                raw_data = b''.join(lines)
            success, msg = send_to_printer(printer_name, raw_data, "Test Print Struk")
            self._respond_json(200 if success else 500, {
                "status": "success" if success else "error",
                "message": msg,
                "printer": printer_name
            })

        elif path == "/api/test/barcode":
            printer_name = payload.get("printer")
            if not printer_name:
                self._respond_json(400, {"status": "error", "message": "Printer name is required."})
                return

            custom_commands = payload.get("raw_commands", "")
            if custom_commands:
                raw_data = custom_commands.encode('utf-8', errors='ignore')
            else:
                # Sample TSPL / ESC-POS / Plain text test for Barcode
                # TSPL format (Standard for Xprinter / TSC / Zebra label thermal printers)
                tspl_commands = [
                    b"SIZE 40 mm, 30 mm\n",
                    b"GAP 2 mm, 0 mm\n",
                    b"CLS\n",
                    b'TEXT 20,20,"3",0,1,1,"DIEGO MUSIC STORE"\n',
                    b'TEXT 20,50,"2",0,1,1,"Gitar Yamaha F310"\n',
                    b'BARCODE 20,80,"128",50,1,0,2,2,"899123456789"\n',
                    b'TEXT 20,150,"2",0,1,1,"Rp 1.500.000"\n',
                    b"PRINT 1,1\n"
                ]
                raw_data = b''.join(tspl_commands)
            success, msg = send_to_printer(printer_name, raw_data, "Test Print Barcode")
            self._respond_json(200 if success else 500, {
                "status": "success" if success else "error",
                "message": msg,
                "printer": printer_name
            })

        elif path == "/api/print/receipt":
            printer_name = payload.get("printer")
            raw_text = payload.get("raw_text", "")
            base64_data = payload.get("base64_data", "")

            if not printer_name:
                self._respond_json(400, {"status": "error", "message": "Printer name is required."})
                return

            if base64_data:
                import base64
                raw_bytes = base64.b64decode(base64_data)
            else:
                # ESC @ (init), left align, Font A normal + trailing feeds before cut
                clean_text = raw_text.rstrip() + "\n\n\n\n"
                raw_bytes = b"\x1b\x40\x1b\x61\x00\x1b\x21\x00" + clean_text.encode('utf-8', errors='ignore')
                if payload.get("cut", True):
                    raw_bytes += b"\x1d\x56\x41\x10"

            success, msg = send_to_printer(printer_name, raw_bytes, payload.get("title", "Struk Transaksi"))
            self._respond_json(200 if success else 500, {
                "status": "success" if success else "error",
                "message": msg,
                "printer": printer_name
            })

        elif path == "/api/test/invoice":
            printer_name = payload.get("printer")
            if not printer_name:
                self._respond_json(400, {"status": "error", "message": "Printer name is required."})
                return

            custom_text = payload.get("raw_text", "")
            if custom_text:
                raw_data = custom_text.encode("utf-8", errors="ignore")
                if payload.get("form_feed", True):
                    raw_data += b"\x0c"
            else:
                lines = [
                    "============================================================\r\n",
                    "                     DIEGO MUSIC STORE                      \r\n",
                    "            *** TEST CETAK KWITANSI / INVOICE ***           \r\n",
                    "============================================================\r\n",
                    f"Waktu Cetak  : {datetime.now().strftime('%d/%m/%Y %H:%M:%S')}\r\n",
                    f"Target Driver: {printer_name}\r\n",
                    f"Status Agent : Terhubung (v{VERSION})\r\n",
                    "------------------------------------------------------------\r\n",
                    "No. Faktur   : INV-TEST-0001\r\n",
                    "Pelanggan    : Pelanggan Uji Coba\r\n",
                    "------------------------------------------------------------\r\n",
                    "Item Sample Invoice x1                       Rp 1.500.000\r\n",
                    "------------------------------------------------------------\r\n",
                    "TOTAL INVOICE                                Rp 1.500.000\r\n",
                    "============================================================\r\n",
                    "Direct Print Agent Kwitansi / Invoice Berfungsi Sempurna!\r\n",
                    "\x0c",
                ]
                raw_data = "".join(lines).encode("utf-8", errors="ignore")
            success, msg = send_to_printer(printer_name, raw_data, "Test Print Kwitansi / Invoice")
            self._respond_json(200 if success else 500, {
                "status": "success" if success else "error",
                "message": msg,
                "printer": printer_name
            })

        elif path == "/api/print/invoice":
            printer_name = payload.get("printer")
            pdf_base64 = payload.get("pdf_base64", "")
            raw_text = payload.get("raw_text", "")
            base64_data = payload.get("base64_data", "")

            if not printer_name:
                self._respond_json(400, {"status": "error", "message": "Printer name is required."})
                return

            if pdf_base64:
                try:
                    pdf_bytes = base64.b64decode(pdf_base64)
                except Exception:
                    self._respond_json(400, {"status": "error", "message": "Data pdf_base64 tidak valid."})
                    return

                if not pdf_bytes.startswith(b"%PDF-"):
                    self._respond_json(400, {"status": "error", "message": "Payload bukan file PDF yang valid."})
                    return

                paper_size = payload.get("paper_size", "A5")
                title = payload.get("title", "Invoice")
                success, msg = send_pdf_to_printer(printer_name, pdf_bytes, paper_size, title)
                self._respond_json(200 if success else 500, {
                    "status": "success" if success else "error",
                    "message": msg,
                    "printer": printer_name,
                    "mode": "pdf",
                    "paper_size": _normalize_pdf_media(paper_size)
                })
                return

            if base64_data:
                raw_bytes = base64.b64decode(base64_data)
            else:
                clean_text = raw_text.rstrip() + "\n"
                raw_bytes = b"\x1b\x40" + clean_text.encode('utf-8', errors='ignore')
                if payload.get("form_feed", True):
                    raw_bytes += b"\x0c"

            success, msg = send_to_printer(printer_name, raw_bytes, payload.get("title", "Cetak Kwitansi / Invoice"))
            self._respond_json(200 if success else 500, {
                "status": "success" if success else "error",
                "message": msg,
                "printer": printer_name
            })

        elif path == "/api/print/barcode":
            printer_name = payload.get("printer")
            raw_commands = payload.get("raw_commands", "")
            base64_data = payload.get("base64_data", "")

            if not printer_name:
                self._respond_json(400, {"status": "error", "message": "Printer name is required."})
                return

            if base64_data:
                import base64
                raw_bytes = base64.b64decode(base64_data)
            else:
                raw_bytes = raw_commands.encode('utf-8', errors='ignore')

            success, msg = send_to_printer(printer_name, raw_bytes, payload.get("title", "Cetak Barcode Label"))
            self._respond_json(200 if success else 500, {
                "status": "success" if success else "error",
                "message": msg,
                "printer": printer_name
            })

        else:
            self._respond_json(404, {"status": "error", "message": "Endpoint not found."})

def run():
    import argparse
    parser = argparse.ArgumentParser(description="Diego Music Store Print Agent")
    parser.add_argument("--host", default="127.0.0.1", help="Host address to bind (use 0.0.0.0 for LAN sharing)")
    parser.add_argument("--port", type=int, default=PORT, help="Port to listen on (default: 18920)")
    parser.add_argument("--ssl", action="store_true", help="Enable SSL/HTTPS mode")
    parser.add_argument("--cert", default="cert.pem", help="SSL certificate file path")
    parser.add_argument("--key", default="key.pem", help="SSL private key file path")
    args = parser.parse_args()

    server_address = (args.host, args.port)
    httpd = HTTPServer(server_address, PrintAgentHandler)
    proto = "http"

    if args.ssl:
        import ssl
        if os.path.exists(args.cert) and os.path.exists(args.key):
            context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
            context.load_cert_chain(certfile=args.cert, keyfile=args.key)
            httpd.socket = context.wrap_socket(httpd.socket, server_side=True)
            proto = "https"
        else:
            print(f"[Peringatan] File sertifikat {args.cert} atau {args.key} tidak ditemukan. Berjalan dalam mode HTTP.")

    print(f"======================================================")
    print(f"   {AGENT_NAME} v{VERSION} Aktif")
    print(f"   Listening on: {proto}://{args.host}:{args.port}")
    if args.host == "0.0.0.0":
        print(f"   Mode Jaringan LAN: Printer dapat diakses oleh PC kasir lain di WiFi/LAN toko")
    print(f"   Status: Menunggu perintah cetak dari Diego POS...")
    print(f"======================================================")
    try:
        httpd.serve_forever()
    except KeyboardInterrupt:
        print("\nAgent dihentikan oleh pengguna.")
        httpd.server_close()

if __name__ == '__main__':
    run()
