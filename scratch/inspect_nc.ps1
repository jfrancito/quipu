$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')
Write-Host "Sheets in workbook:"
foreach ($s in $wb.Sheets) {
    Write-Host ("- " + $s.Name)
}
$ws = $wb.Sheets.Item("Resumen General")
Write-Host "`n--- Resumen General (Rows 1 to 45) ---"
for ($r = 1; $r -le 45; $r++) {
    $line = @()
    for ($c = 1; $c -le 16; $c++) {
        $val = $ws.Cells.Item($r, $c).Text
        if ($val -ne "") {
            $line += ("[$c]:" + $val)
        }
    }
    if ($line.Count -gt 0) {
        Write-Host ("Row $r : " + ($line -join " | "))
    }
}

Write-Host "`n--- Pivot Tables in Resumen General ---"
foreach ($pt in $ws.PivotTables()) {
    Write-Host ("Pivot Table: " + $pt.Name + " Source: " + $pt.SourceData)
    Write-Host ("Row Fields:")
    foreach ($rf in $pt.RowFields) {
        Write-Host ("  - " + $rf.Name)
    }
    Write-Host ("Column Fields:")
    foreach ($cf in $pt.ColumnFields) {
        Write-Host ("  - " + $cf.Name)
    }
    Write-Host ("Data Fields:")
    foreach ($df in $pt.DataFields) {
        Write-Host ("  - " + $df.Name + " (" + $df.Function + ")")
    }
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
