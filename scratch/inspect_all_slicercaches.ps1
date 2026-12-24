$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')

foreach ($sc in $wb.SlicerCaches) {
    Write-Host "============================="
    Write-Host ("SlicerCache Name: " + $sc.Name)
    Write-Host ("SourceField: " + $sc.SourceName)
    Write-Host ("OLAP: " + $sc.OLAP)
    
    $selected = @()
    $all = @()
    foreach ($item in $sc.SlicerItems) {
        $all += $item.Name
        if ($item.Selected) {
            $selected += $item.Name
        }
    }
    Write-Host ("All Items (" + $all.Count + "): " + ($all -join ", "))
    Write-Host ("Selected Items (" + $selected.Count + "): " + ($selected -join ", "))
    
    Write-Host "PivotTables connected:"
    foreach ($pt in $sc.PivotTables) {
        Write-Host ("  - " + $pt.Name + " (Sheet: " + $pt.Parent.Name + ")")
    }
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
