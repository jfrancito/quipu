$files = Get-ChildItem "C:\Users\Usuario\Desktop\Notas de credito\*.csv"
foreach ($f in $files) {
    Write-Host "File: " $f.Name
    $lines = Get-Content $f.FullName
    Write-Host "  Total lines: " $lines.Count
}

$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$xlFiles = Get-ChildItem "C:\Users\Usuario\Desktop\Notas de credito\NOTAS_CREDITO_ALL *.xlsm"
foreach ($f in $xlFiles) {
    $wb = $excel.Workbooks.Open($f.FullName)
    $ws = $wb.Sheets.Item(1)
    $usedRows = $ws.UsedRange.Rows.Count
    Write-Host ("File " + $f.Name + " used rows: " + $usedRows)
    
    # Count mes 1
    $m1Count = 0
    for ($r = 2; $r -le $usedRows; $r++) {
        $fecha = $ws.Cells.Item($r, 3).Text
        if ($fecha -match "^(\d{1,2})[/.-]0?1[/.-](\d{4})") {
            $m1Count++
        }
    }
    Write-Host ("  Mes 1 (Enero) count: " + $m1Count)
    $wb.Close($false)
}
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
