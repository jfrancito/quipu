$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')

Write-Host "--- Inspecting MotivoDevolucion Table ---"
foreach ($ws in $wb.Sheets) {
    foreach ($lo in $ws.ListObjects) {
        if ($lo.Name -eq "MotivoDevolucion") {
            Write-Host ("Found MotivoDevolucion in sheet: " + $ws.Name)
            Write-Host ("Rows: " + $lo.ListRows.Count)
            # Check F003-0000001690
            for ($r = 1; $r -le $lo.ListRows.Count; $r++) {
                $val = $lo.DataBodyRange.Cells.Item($r, 2).Text # SERIE NUMERO
                if ($val -like "*1690*") {
                    $rowVals = @()
                    for ($c = 1; $c -le $lo.ListColumns.Count; $c++) {
                        $rowVals += $lo.DataBodyRange.Cells.Item($r, $c).Text
                    }
                    Write-Host ("Row: " + ($rowVals -join " | "))
                }
            }
        }
    }
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
