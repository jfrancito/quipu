$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false
$wb = $excel.Workbooks.Open('c:\laragon\www\bi\archivos_temp\Notas de Credito V02.xlsx')
$ws = $wb.Sheets.Item("Resumen General")

# Cell G4 is row 4, col 7: which is EMITIDO for month 1 (197)
$cell = $ws.Cells.Item(4, 7)
Write-Host "Cell G4 value: " $cell.Text

# Double click / ShowDetail on Pivot Cell to extract all 197 underlying rows!
$cell.ShowDetail = $true
$newSheet = $wb.ActiveSheet
Write-Host "New sheet created: " $newSheet.Name
$usedRows = $newSheet.UsedRange.Rows.Count
$usedCols = $newSheet.UsedRange.Columns.Count
Write-Host "Underlying rows count: $usedRows (including header)"

# Save to CSV
$csvPath = 'c:\laragon\www\bi\scratch\drilldown_mes1_excel.csv'
$newSheet.SaveAs($csvPath, 6) # xlCSV = 6
Write-Host "Saved to $csvPath"

$wb.Close($false)
$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null
