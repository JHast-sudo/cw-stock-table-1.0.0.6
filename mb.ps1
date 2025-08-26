# PLUGIN SNAPSHOT - Quick Command Version
# Usage: .\ps.ps1 "Achievement_Description"

param([Parameter(Mandatory=$true)][string]$Achievement)
& ".\plugin-snapshot.ps1" $Achievement
