Get-ChildItem -Path "C:\Users\Usuario" -Directory -Filter "*Dropbox*" | ForEach-Object {
    Write-Host ("Found: " + $_.FullName)
}

$searchRoots = @(
    "C:\Users\Usuario\Dropbox",
    "C:\Users\Usuario\Dropbox (Personal)",
    "C:\Users\Usuario"
)

foreach ($r in $searchRoots) {
    if (Test-Path $r) {
        Get-ChildItem -Path $r -Recurse -Depth 4 -Filter "*Notas de credito*" -ErrorAction SilentlyContinue | ForEach-Object {
            Write-Host ("Found NC folder: " + $_.FullName)
        }
    }
}
