$folder = "C:\Users\Usuario\Dropbox Dropbox\Operativos Induamerica\01 BD\Carga automatica\Notas de credito"
if (Test-Path $folder) {
    Write-Host "Files in $folder :"
    Get-ChildItem -Path $folder | ForEach-Object {
        Write-Host ("- " + $_.Name + " (" + $_.Length + " bytes, LastWrite: " + $_.LastWriteTime + ")")
    }
} else {
    Write-Host "Folder does not exist: $folder"
}
