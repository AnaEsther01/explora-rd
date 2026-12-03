# =====================================================================
#  EXPLORA RD — Sube la carpeta publicar\explora-rd al hosting por FTP
#
#  Uso (en la carpeta del proyecto):
#     powershell -ExecutionPolicy Bypass -File scripts\subir-ftp.ps1 -Servidor ftpupload.net -Usuario if0_12345678
#
#  - El servidor y el usuario están en el panel de InfinityFree, sección «FTP Details».
#  - La contraseña te la pide el script (no se ve al escribirla y no se guarda en ningún lado).
#  - Sube todo dentro de la carpeta htdocs, creando las carpetas que falten.
#  - Usa curl, que ya viene con Windows: no hay que instalar nada.
# =====================================================================
param(
    [Parameter(Mandatory = $true)][string]$Servidor,
    [Parameter(Mandatory = $true)][string]$Usuario,
    [string]$Carpeta = 'htdocs',
    # Para subir solo algunas carpetas después de un cambio, por ejemplo: -Solo resources,public
    [string[]]$Solo = @(),
    # Para seguir una subida que se cortó, por ejemplo: -Desde 8000 (empieza en el archivo número 8000)
    [int]$Desde = 1,
    # Para subir solo los archivos de una lista (un archivo de texto con una ruta por línea, relativa a publicar\explora-rd)
    [string]$Lista = ''
)

$ErrorActionPreference = 'Stop'
$origen = (Resolve-Path "$PSScriptRoot\..\publicar\explora-rd").Path
if (-not (Test-Path "$origen\.env")) { throw 'No existe publicar\explora-rd. Primero ejecuta scripts\preparar-infinityfree.ps1' }
if (Select-String -Path "$origen\.env" -Pattern '^[^#].*CAMBIAR' -Quiet) {   # sin contar los comentarios
    Write-Host 'Atención: el archivo publicar\explora-rd\.env todavía tiene datos con «CAMBIAR».' -ForegroundColor Yellow
    if ((Read-Host '¿Subir de todos modos? (s/n)') -ne 's') { return }
}

# La contraseña la escribes tú; no se muestra en la pantalla
$segura = Read-Host "Contraseña del FTP de $Usuario" -AsSecureString
$clave = [Runtime.InteropServices.Marshal]::PtrToStringBSTR([Runtime.InteropServices.Marshal]::SecureStringToBSTR($segura))

# Lista de archivos a subir
$archivos = Get-ChildItem $origen -Recurse -File -Force
if ($Solo.Count) {
    $archivos = $archivos | Where-Object { $rel = $_.FullName.Substring($origen.Length + 1); $Solo | Where-Object { $rel -like "$_*" } }
}
if ($Lista) {
    # La lista se busca a partir de la carpeta del proyecto (no de donde esté abierta la terminal)
    if (-not [IO.Path]::IsPathRooted($Lista)) { $Lista = Join-Path "$PSScriptRoot\.." $Lista }
    $rutas = Get-Content $Lista -Encoding UTF8 | Where-Object { $_.Trim() } | ForEach-Object { $_.Trim().Replace('/', '\') }
    $archivos = $rutas | ForEach-Object { Get-Item -LiteralPath (Join-Path $origen $_) -Force }
}
$archivos = @($archivos)
$total = $archivos.Count
Write-Host "Archivos a subir: $total (empezando en el número $Desde)" -ForegroundColor Cyan

# curl sube los archivos por TANDAS de 1000: en Windows curl no puede tener más de ~8000
# archivos abiertos a la vez y, si se le dan todos juntos, se detiene.
# Cada tanda usa un archivo temporal con la contraseña, que se borra al terminar (pase lo que pase).
$tanda = 1000
$escapar = { param($t) $t.Replace('\', '\\').Replace('"', '\"') }
$inicio = Get-Date
$codigo = 0
for ($n = [math]::Max(1, $Desde); $n -le $total; $n += $tanda) {
    $fin = [math]::Min($n + $tanda - 1, $total)
    Write-Host "Subiendo archivos $n a $fin de $total..." -ForegroundColor Cyan
    $config = [IO.Path]::Combine([IO.Path]::GetTempPath(), 'explora-ftp-' + [guid]::NewGuid() + '.txt')
    try {
        $lineas = New-Object System.Collections.Generic.List[string]
        $lineas.Add('user = "' + (& $escapar "${Usuario}:$clave") + '"')
        $lineas.Add('ftp-create-dirs')
        $lineas.Add('retry = 3')
        $lineas.Add('silent')
        $lineas.Add('show-error')
        foreach ($a in $archivos[($n - 1)..($fin - 1)]) {
            $rel = $a.FullName.Substring($origen.Length + 1).Replace('\', '/')
            $ruta = (($rel -split '/') | ForEach-Object { [Uri]::EscapeDataString($_) }) -join '/'
            $lineas.Add('upload-file = "' + (& $escapar $a.FullName) + '"')
            $lineas.Add('url = "' + "ftp://$Servidor/$Carpeta/$ruta" + '"')
        }
        [IO.File]::WriteAllLines($config, $lineas, [Text.UTF8Encoding]::new($false))
        curl.exe --config $config
        $codigo = $LASTEXITCODE
    } finally {
        Remove-Item $config -Force -ErrorAction SilentlyContinue   # se borra la lista con la contraseña
    }
    if ($codigo -ne 0) {
        Write-Host "`ncurl terminó con el código $codigo en la tanda $n a $fin." -ForegroundColor Yellow
        Write-Host "Para seguir desde ahí, vuelve a ejecutar el script agregando:  -Desde $n" -ForegroundColor Yellow
        break
    }
}
$clave = $null

$minutos = [math]::Round(((Get-Date) - $inicio).TotalMinutes, 1)
if ($codigo -eq 0) {
    Write-Host "`nListo: se subieron los archivos $Desde a $total en $minutos minutos." -ForegroundColor Green
}
