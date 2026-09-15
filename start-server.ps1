<#
.NET: start-server.ps1
Quick helper to run PHP built-in server from the project root and open the login page in the default browser.
Usage: Right-click -> Run with PowerShell or from PowerShell: .\start-server.ps1
Requirements: PHP must be installed and available on PATH. MySQL (XAMPP/WAMP) should be running and the database imported.
#>
param(
    [int]$Port = 8000,
    [string]$Host = '127.0.0.1'
)

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Definition
Write-Host "Starting PHP built-in server at http://$Host:$Port"
Write-Host "Document root: $scriptDir"
Write-Host "Make sure PHP is installed and MySQL (e.g., XAMPP) is running and the database 'student_ai_helper' is imported."

# Try to start php -S in a new window so the terminal stays usable
$phpCmd = "php"
$phpArgs = "-S $Host`:$Port -t \"$scriptDir\""

try {
    Start-Process -FilePath $phpCmd -ArgumentList $phpArgs -WindowStyle Normal
    Start-Sleep -Seconds 1
    Start-Process "http://$Host:$Port/login.php"
    Write-Host "Server started. If the browser didn't open, visit: http://$Host:$Port/login.php"
} catch {
    Write-Host "Failed to start PHP server. Make sure 'php' is available on PATH. You can also start the server manually with:`nphp -S $Host:$Port -t .`n" -ForegroundColor Red
}
