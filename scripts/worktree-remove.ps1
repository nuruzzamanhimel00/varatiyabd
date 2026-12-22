param([Parameter(Mandatory)][string]$Name)
$ErrorActionPreference = 'Stop'
$main = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$path = Join-Path (Join-Path (Split-Path $main -Parent) 'varatiyabd-wt') $Name
# Remove junctions first so nothing recurses into the main checkout's vendor/node_modules.
foreach ($dir in 'vendor', 'node_modules') {
    if (Test-Path "$path\$dir") { cmd /c rmdir "$path\$dir" | Out-Null }
}
git -C $main worktree remove --force $path
