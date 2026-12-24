# Script para insertar el método en AsistenteInteligenteTraits.php

$traitFile = "c:\laragon\www\bi\app\Traits\AsistenteInteligenteTraits.php"
$methodFile = "c:\laragon\www\bi\METODO_FALTANTE_COPIAR_AQUI.php"

# Leer archivos
$content = Get-Content $traitFile -Raw
$method = Get-Content $methodFile -Raw

# Buscar el punto de inserción (después de processQuestion, antes de executeQuery)
$searchText = "    /**`r`n     * Construye y ejecuta la query basada en el análisis de la IA.`r`n     */"

$insertPoint = $content.IndexOf($searchText)

if ($insertPoint -gt 0) {
    Write-Host "Punto de inserción encontrado en posición: $insertPoint"
    
    # Dividir el contenido
    $before = $content.Substring(0, $insertPoint)
    $after = $content.Substring($insertPoint)
    
    # Insertar el método
    $newContent = $before + "`r`n    " + $method + "`r`n`r`n" + $after
    
    # Guardar
    Set-Content -Path $traitFile -Value $newContent -NoNewline
    
    Write-Host "¡Método insertado exitosamente!"
} else {
    Write-Host "ERROR: No se encontró el punto de inserción"
    Write-Host "Buscando: $searchText"
}
