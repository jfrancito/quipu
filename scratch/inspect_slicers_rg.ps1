$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')
$ws = $wb.Sheets.Item("Resumen General")

Write-Host "--- Slicers on sheet 'Resumen General' ---"
foreach ($shape in $ws.Shapes) {
    if ($shape.Type -eq 25) { # msoSlicer
        Write-Host ("Slicer Name: " + $shape.Name)
        $slicer = $shape.Slicer
        Write-Host ("  Caption: " + $slicer.Caption)
        Write-Host ("  SlicerCache: " + $slicer.SlicerCache.Name + " (" + $slicer.SlicerCache.SourceName + ")")
        $sel = @()
        foreach ($item in $slicer.SlicerCache.SlicerItems) {
            if ($item.Selected) {
                $sel += $item.Name
            }
        }
        Write-Host ("  Selected items: " + ($sel -join ", "))
    }
}

Write-Host "`n--- CantEmision PivotTable details ---"
$pt = $ws.PivotTables("CantEmision")
Write-Host "Table Name: " $pt.Name
Write-Host "RowFields:"
foreach ($f in $pt.RowFields) {
    Write-Host (" - " + $f.Name)
}
Write-Host "ColumnFields:"
foreach ($f in $pt.ColumnFields) {
    Write-Host (" - " + $f.Name)
}
Write-Host "PageFields (Filters):"
foreach ($f in $pt.PageFields) {
    Write-Host (" - " + $f.Name + " = " + $f.CurrentPageName)
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
