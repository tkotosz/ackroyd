<#
.SYNOPSIS
    Runs a bash command in WSL exactly as written, whatever it contains.

.DESCRIPTION
    Ackroyd runs where PHP is, and on Windows that is usually WSL. An agent on the Windows side
    that passes a command through PowerShell, then wsl, then bash meets three layers of quoting,
    and any of them can change the command. This script takes the command as a here-string or
    from standard input, encodes it as base64 (letters, digits, + / =, which no layer changes),
    and runs `wsl bash -c "echo <base64> | base64 -d | bash"`. Its exit code is the command's.

.EXAMPLE
    .\wsl-run.ps1 @'
    ackroyd cloud:db:query "SELECT entity_id FROM sales_order WHERE increment_id = '000000042'" -p abc -e staging
    '@

.EXAMPLE
    'ackroyd cloud:tunnel:list --format json' | .\wsl-run.ps1
#>
param(
    [Parameter(Position = 0)]
    [string] $Command
)

$ErrorActionPreference = 'Stop'

if ([string]::IsNullOrEmpty($Command)) {
    $Command = [Console]::In.ReadToEnd()
}
if ([string]::IsNullOrWhiteSpace($Command)) {
    Write-Error 'No command: give it as the first argument (a here-string) or on standard input.'
    exit 2
}

# bash reads Unix line endings; a command written in Windows has CR LF
$Command = $Command -replace "`r`n", "`n"
$Encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($Command))

wsl bash -c "echo $Encoded | base64 -d | bash"
exit $LASTEXITCODE
