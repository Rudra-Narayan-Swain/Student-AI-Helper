@echo off
echo =======================================
echo   Student AI Helper - GitHub Push Tool
echo =======================================
echo.

:: Check if git is installed
where git >nul 2>nul
if %errorlevel% NEQ 0 (
    echo [ERROR] Git is not installed or not in your PATH.
    echo Please install Git from https://git-scm.com/ and try again.
    pause
    exit /b 1
)

:: Initialize git repository if not already initialized
if not exist .git (
    echo [INFO] Initializing Git repository...
    git init
) else (
    echo [INFO] Git repository already initialized.
)

:: Add all files
echo [INFO] Staging files...
git add .

:: Commit
echo [INFO] Committing files...
git commit -m "Initial commit of Student AI Helper"
if %errorlevel% NEQ 0 (
    echo [WARNING] Git identity not configured on this computer.
    echo [INFO] Setting a local identity for this repository...
    git config user.email "rudra.swain@example.com"
    git config user.name "Rudra Narayan Swain"
    git commit -m "Initial commit of Student AI Helper"
)

echo.
echo Please enter your GitHub Repository URL (e.g., https://github.com/Rudra-Narayan-Swain/Student-AI-Helper.git):
set /p REPO_URL="Repository URL: "

if "%REPO_URL%"=="" (
    echo [WARNING] No repository URL entered. Staged and committed files locally only.
    pause
    exit /b 0
)

:: Check if origin remote already exists
git remote get-url origin >nul 2>nul
if %errorlevel% EQU 0 (
    echo [INFO] Origin remote already exists. Updating remote URL to: %REPO_URL%
    git remote set-url origin %REPO_URL%
) else (
    echo [INFO] Adding origin remote: %REPO_URL%
    git remote add origin %REPO_URL%
)

:: Rename branch to main
echo [INFO] Setting branch name to main...
git branch -M main

:: Push
echo [INFO] Pushing code to GitHub...
git push -u origin main

echo.
if %errorlevel% EQU 0 (
    echo [SUCCESS] Project successfully pushed to GitHub!
) else (
    echo [ERROR] Failed to push code. Please make sure:
    echo 1. You created the repository on GitHub.
    echo 2. The repository is empty (otherwise run 'git pull origin main --rebase' first).
    echo 3. You are logged into Git on your computer.
)

pause
