$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$file = 'C:\Users\Usuario\Desktop\Notas de credito\NOTAS_CREDITO_ALL 2026.xlsm'
Write-Host "Opening $file ..."
$wb = $excel.Workbooks.Open($file)
$ws = $wb.Sheets.Item(1)
Write-Host "Sheet name: " $ws.Name
$usedRows = $ws.UsedRange.Rows.Count
$usedCols = $ws.UsedRange.Columns.Count
Write-Host "Used range: $usedRows rows, $usedCols cols"

$header = @()
for ($c = 1; $c -le $usedCols; $c++) {
    $header += $ws.Cells.Item(1, $c).Text
}
Write-Host "Headers: " ($header -join " | ")

# Count by month
$months = @{}
for ($r = 2; $r -le $usedRows; $r++) {
    $fecha = $ws.Cells.Item($r, 3).Text # FECHA col usually
    if ($fecha -match "(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})") {
        # Check day/month
    }
}

# Let's dump first 5 rows
for ($r = 1; $r -le 5; $r++) {
    $rowVals = @()
    for ($c = 1; $c -le 10; $c++) {
        $rowVals += $ws.Cells.Item($r, $c).Text
    }
    Write-Host ("Row " + $r + ": " + ($rowVals -join " | "))
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
