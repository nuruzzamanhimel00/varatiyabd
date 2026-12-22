param([Parameter(Mandatory)][string]$Name)
$ErrorActionPreference = 'Stop'
$main = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$path = Join-Path (Join-Path (Split-Path $main -Parent) 'varatiyabd-wt') $Name
# Remove the node_modules junction first so nothing recurses into the main checkout.
if (Test-Path "$path\node_modules") { cmd /c rmdir "$path\node_modules" | Out-Null }
git -C $main worktree remove --force $path
