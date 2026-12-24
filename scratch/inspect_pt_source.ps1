$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')
$ws = $wb.Sheets.Item("Resumen General")

Write-Host "--- PIVOT TABLES IN 'Resumen General' ---"
foreach ($pt in $ws.PivotTables()) {
    Write-Host ("Name: " + $pt.Name)
    Write-Host ("TableRange1: " + $pt.TableRange1.Address)
    Write-Host ("SourceData: " + $pt.SourceData)
    
    Write-Host "PageFields (Filters):"
    foreach ($pf in $pt.PageFields) {
        Write-Host ("  " + $pf.Name + " = " + $pf.CurrentPage)
    }
    
    Write-Host "RowFields:"
    foreach ($rf in $pt.RowFields) {
        Write-Host ("  " + $rf.Name)
    }
    
    Write-Host "ColumnFields:"
    foreach ($cf in $pt.ColumnFields) {
        Write-Host ("  " + $cf.Name)
    }
    
    Write-Host "DataFields:"
    foreach ($df in $pt.DataFields) {
        Write-Host ("  " + $df.Name + " (Function: " + $df.Function + ")")
    }
    
    Write-Host "Slicers connected:"
    # Check slicers
    Write-Host "----------------------------------"
}

Write-Host "`n--- SLICERS IN WORKBOOK ---"
foreach ($sc in $wb.SlicerCaches) {
    Write-Host ("SlicerCache: " + $sc.Name + " SourceField: " + $sc.SourceName)
    $selected = @()
    foreach ($si in $sc.SlicerItems) {
        if ($si.Selected) {
            $selected += $si.Name
        }
    }
    Write-Host ("  Selected: " + ($selected -join ", "))
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
