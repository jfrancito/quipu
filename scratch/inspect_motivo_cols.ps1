$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')
$ws = $wb.Sheets.Item("Configuracion")
$lo = $ws.ListObjects.Item("MotivoDevolucion")

Write-Host "Columns in MotivoDevolucion:"
foreach ($col in $lo.ListColumns) {
    Write-Host ("- " + $col.Name)
}

Write-Host "`nFirst 10 rows:"
for ($r = 1; $r -le 10; $r++) {
    $rowVals = @()
    for ($c = 1; $c -le $lo.ListColumns.Count; $c++) {
        $rowVals += $lo.DataBodyRange.Cells.Item($r, $c).Text
    }
    Write-Host ("Row " + $r + ": " + ($rowVals -join " | "))
}

# Search for 1690 in any column
Write-Host "`nSearching for 1690 in MotivoDevolucion:"
for ($r = 1; $r -le $lo.ListRows.Count; $r++) {
    for ($c = 1; $c -le $lo.ListColumns.Count; $c++) {
        $t = $lo.DataBodyRange.Cells.Item($r, $c).Text
        if ($t -like "*1690*") {
            $rowVals = @()
            for ($x = 1; $x -le $lo.ListColumns.Count; $x++) {
                $rowVals += $lo.DataBodyRange.Cells.Item($r, $x).Text
            }
            Write-Host ("Found row " + $r + ": " + ($rowVals -join " | "))
            break
        }
    }
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
