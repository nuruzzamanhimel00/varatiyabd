<#
.SYNOPSIS
  Create an isolated git worktree for a parallel agent and make it runnable.

.EXAMPLE
  powershell -File scripts/worktree-setup.ps1 -Name 0a-schema -Branch mvp/0a-schema

Worktrees live in ../varatiyabd-wt/<Name>. vendor/ is a copy; node_modules/ is a junction to the main checkout (never run composer/npm install inside a worktree).
Tear down with scripts/worktree-remove.ps1 (removes junctions first).
#>
param(
    [Parameter(Mandatory)][string]$Name,
    [Parameter(Mandatory)][string]$Branch,
    [string]$Base = 'mvp/integration'
)

$ErrorActionPreference = 'Stop'
$main = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$root = Join-Path (Split-Path $main -Parent) 'varatiyabd-wt'
$path = Join-Path $root $Name

New-Item -ItemType Directory -Force $root | Out-Null
git -C $main worktree add -b $Branch $path $Base
if ($LASTEXITCODE -ne 0) { throw 'git worktree add failed' }

Copy-Item (Join-Path $main '.env') (Join-Path $path '.env')
# vendor/ is COPIED, not junctioned: Composer, Pest and Laravel derive the base path
# from vendor's real location, so a junction makes tests run against the main checkout.
robocopy "$main\vendor" "$path\vendor" /E /MT:16 /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw 'robocopy vendor failed' }
$global:LASTEXITCODE = 0

# node_modules/ is safe to junction (Vite resolves from the working directory).
cmd /c mklink /J "$path\node_modules" "$main\node_modules" | Out-Null

# Tests must never touch the MySQL dev database.
$envFile = Join-Path $path '.env'
(Get-Content $envFile) `
    -replace '^DB_CONNECTION=.*', 'DB_CONNECTION=sqlite' `
    -replace '^DB_DATABASE=.*', 'DB_DATABASE=:memory:' | Set-Content $envFile

Push-Location $path
try {
    npm run build | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'npm run build failed in worktree' }
} finally { Pop-Location }

Write-Host "Worktree ready: $path (branch $Branch)"
