$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')

# Let's inspect the Pivot Table 'CantEmision' exactly
$ws = $wb.Sheets.Item("Resumen General")
$pt = $ws.PivotTables("CantEmision")

Write-Host "Pivot Table CantEmision:"
Write-Host "MDX Subtotal: " $pt.MDX

# Let's dump all cells of the PivotTable
$rng = $pt.TableRange2
Write-Host ("Pivot Table Range: " + $rng.Address)
for ($r = 1; $r -le $rng.Rows.Count; $r++) {
    $rowVals = @()
    for ($c = 1; $c -le $rng.Columns.Count; $c++) {
        $rowVals += $rng.Cells.Item($r, $c).Text
    }
    Write-Host ("PT Row " + $r + ": " + ($rowVals -join " | "))
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
