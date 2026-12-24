$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$file = 'C:\Users\Usuario\Desktop\Notas de credito\NOTAS_CREDITO_ALL 2026.xlsm'
$wb = $excel.Workbooks.Open($file)
$ws = $wb.Sheets.Item(1)
$usedRows = $ws.UsedRange.Rows.Count

$months = @{}
$estados = @{}
for ($r = 2; $r -le $usedRows; $r++) {
    $fecha = $ws.Cells.Item($r, 3).Text
    $estado = $ws.Cells.Item($r, 9).Text
    $m = $null
    if ($fecha -match "^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})") {
        $m = [int]$matches[2] # day is 1, month is 2
    }
    if ($m) {
        $key = "$m - $estado"
        if (-not $months.ContainsKey($m)) { $months[$m] = 0 }
        $months[$m]++
        if (-not $estados.ContainsKey($key)) { $estados[$key] = 0 }
        $estados[$key]++
    }
}

Write-Host "--- TOTAL ROWS BY MONTH IN NOTAS_CREDITO_ALL 2026.xlsm ---"
foreach ($k in ($months.Keys | Sort-Object)) {
    Write-Host ("Mes " + $k + " : " + $months[$k])
}

Write-Host "`n--- BY MONTH AND ESTADO ---"
foreach ($k in ($estados.Keys | Sort-Object)) {
    Write-Host ($k + " : " + $estados[$k])
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
