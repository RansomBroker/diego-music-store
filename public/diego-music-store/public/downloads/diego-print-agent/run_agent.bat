@echo off
title Diego Music Store - Print Agent
echo ======================================================
echo    Diego Music Store - Local Print Agent (v1.1.0)
echo ======================================================
echo Menjalankan agent di port 18920...

if exist "%~dp0diego-print-agent.exe" (
    "%~dp0diego-print-agent.exe" %*
) else if exist "%~dp0agent.py" (
    python "%~dp0agent.py" %*
) else if exist "%~dp0diego-print-agent.py" (
    python "%~dp0diego-print-agent.py" %*
) else (
    echo [ERROR] File agent.py atau diego-print-agent.exe tidak ditemukan di folder ini.
    echo Letakkan agent.py atau diego-print-agent.exe dalam satu folder dengan run_agent.bat.
)
pause
