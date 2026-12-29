# Genera docs/CFO_Patagonia_v2_preview con solo los archivos publicables.
# No ejecutar sobre la copia vigente: el original v2 todavía tiene marcadores
# y este script borra docs/CFO_Patagonia_v2_preview antes de copiar.
$ErrorActionPreference = 'Stop'

$source = $PSScriptRoot
$destination = Join-Path (Split-Path $source -Parent) 'CFO_Patagonia_v2_preview'
$index = Join-Path $destination 'index.html'

if ((Test-Path $index) -and -not (Select-String -Path $index -Pattern 'COMPLETAR_DOMINIO' -SimpleMatch -Quiet)) {
  throw "docs/CFO_Patagonia_v2_preview ya tiene la landing con datos reales. No se regenera desde el original con marcadores."
}

if (Test-Path $destination) {
  Remove-Item $destination -Recurse -Force
}

New-Item -ItemType Directory -Path $destination | Out-Null

$files = @('index.html', 'privacidad.html', 'styles.css', 'script.js')
foreach ($file in $files) {
  Copy-Item (Join-Path $source $file) (Join-Path $destination $file)
}

Copy-Item (Join-Path $source 'assets') (Join-Path $destination 'assets') -Recurse
Copy-Item (Join-Path $source 'fonts') (Join-Path $destination 'fonts') -Recurse

Write-Output "Vista previa generada en $destination"
