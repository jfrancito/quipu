$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')

Write-Host "Model Tables:"
if ($wb.Model) {
    foreach ($t in $wb.Model.ModelTables) {
        Write-Host ("- " + $t.Name + " (Cols: " + $t.ModelTableColumns.Count + ")")
        foreach ($col in $t.ModelTableColumns) {
            Write-Host ("   Col: " + $col.Name)
        }
    }
} else {
    Write-Host "No Model found"
}

Write-Host "`nWorkbook Connections:"
foreach ($conn in $wb.Connections) {
    Write-Host ("Connection: " + $conn.Name + " Type: " + $conn.Type)
    if ($conn.OLEDBConnection) {
        Write-Host ("  CommandText: " + $conn.OLEDBConnection.CommandText)
        Write-Host ("  Connection: " + $conn.OLEDBConnection.Connection)
    }
}

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
