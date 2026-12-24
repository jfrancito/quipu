$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')

foreach ($sc in $wb.SlicerCaches) {
    Write-Host ("SlicerCache: " + $sc.Name + " (" + $sc.SourceName + ")")
    if ($sc.OLAP) {
        Write-Host "  VisibleSlicerItemsList:"
        foreach ($v in $sc.VisibleSlicerItemsList) {
            Write-Host ("    " + $v)
        }
    }
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
