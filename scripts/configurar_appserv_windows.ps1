# Configuración de AppServ para POS System Pro
# Ejecutar en PowerShell como administrador. No desactiva la validación TLS.
[CmdletBinding()]
param(
    [string]$PhpIniPath,
    [string]$ApacheConfPath,
    [string]$ApacheExePath
)

$ErrorActionPreference = 'Stop'

function Test-Administrator {
    $identity = [Security.Principal.WindowsIdentity]::GetCurrent()
    $principal = New-Object Security.Principal.WindowsPrincipal($identity)
    return $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

function Find-ConfigFiles([string]$Filter) {
    $roots = @('C:\AppServ', (Join-Path $env:ProgramFiles 'AppServ')) | Where-Object { $_ -and (Test-Path -LiteralPath $_ -PathType Container) }
    $found = @()
    foreach ($root in $roots) {
        $found += Get-ChildItem -LiteralPath $root -Filter $Filter -File -Recurse -ErrorAction SilentlyContinue | Select-Object -ExpandProperty FullName
    }
    return @($found | Sort-Object -Unique)
}

function Select-ConfigFile([string]$CurrentPath, [string]$Filter, [string]$Label) {
    if ($CurrentPath -and (Test-Path -LiteralPath $CurrentPath -PathType Leaf)) {
        return (Resolve-Path -LiteralPath $CurrentPath).Path
    }

    $candidates = Find-ConfigFiles $Filter
    if ($candidates.Count -eq 1) {
        Write-Host "$Label detectado: $($candidates[0])"
        return $candidates[0]
    }
    if ($candidates.Count -gt 1) {
        Write-Host "Se encontraron varios archivos $Label:`n"
        for ($i = 0; $i -lt $candidates.Count; $i++) {
            Write-Host "  [$($i + 1)] $($candidates[$i])"
        }
        $selection = Read-Host 'Selecciona el número del archivo que Apache utiliza'
        if ($selection -match '^\d+$' -and [int]$selection -ge 1 -and [int]$selection -le $candidates.Count) {
            return $candidates[[int]$selection - 1]
        }
    }

    $typedPath = Read-Host "No se pudo identificar un único archivo. Escribe la ruta completa de $Label"
    if (-not (Test-Path -LiteralPath $typedPath -PathType Leaf)) {
        throw "No existe el archivo indicado: $typedPath"
    }
    return (Resolve-Path -LiteralPath $typedPath).Path
}

function Set-IniDirective([string]$Content, [string]$Name, [string]$Value, [string]$MatchPattern) {
    $lines = [System.Collections.Generic.List[string]]::new()
    $found = $false
    foreach ($line in ($Content -split "`r?`n")) {
        if ($line -match $MatchPattern) {
            if (-not $found) {
                $lines.Add("$Name = $Value")
                $found = $true
            } elseif ($line -notmatch '^\s*;') {
                $lines.Add('; ' + $line.TrimStart())
            } else {
                $lines.Add($line)
            }
        } else {
            $lines.Add($line)
        }
    }
    if (-not $found) {
        $lines.Add("$Name = $Value")
    }
    return ($lines -join "`r`n")
}

function Set-ApacheEnvironment([string]$Content, [string]$Name, [string]$Value) {
    $startMarker = '# BEGIN POS System Pro managed environment'
    $endMarker = '# END POS System Pro managed environment'
    $Content = [regex]::Replace($Content, '(?ms)^' + [regex]::Escape($startMarker) + '.*?^' + [regex]::Escape($endMarker) + '\s*', '')

    $lines = [System.Collections.Generic.List[string]]::new()
    foreach ($line in ($Content -split "`r?`n")) {
        if ($line -match ('^\s*SetEnv\s+' + [regex]::Escape($Name) + '(?:\s|$)')) {
            $lines.Add('# Disabled by POS System Pro setup: ' + $line.Trim())
        } else {
            $lines.Add($line)
        }
    }
    $lines.Add('')
    $lines.Add($startMarker)
    $lines.Add("SetEnv $Name `"$Value`"")
    $lines.Add($endMarker)
    return ($lines -join "`r`n")
}

function Write-Backup([string]$Path, [string]$Stamp) {
    $backupPath = "$Path.pos-backup-$Stamp"
    Copy-Item -LiteralPath $Path -Destination $backupPath
    return $backupPath
}

if (-not (Test-Administrator)) {
    throw 'Abre PowerShell con Ejecutar como administrador y vuelve a correr este script.'
}

$PhpIniPath = Select-ConfigFile $PhpIniPath 'php.ini' 'php.ini activo de Apache'
$ApacheConfPath = Select-ConfigFile $ApacheConfPath 'httpd.conf' 'httpd.conf activo de Apache'

Write-Host ''
Write-Host 'El script preparará PHP y Apache para POS System Pro.'
$supabaseUrl = (Read-Host 'URL del proyecto Supabase (https://rjvlflraaslbgkggtyhn.supabase.co)').Trim()
$supabaseKey = (Read-Host 'Clave publicable de Supabase (no introduzcas una clave secret/service_role)').Trim()
if ($supabaseUrl -notmatch '^https://[^\s"<>]+$') {
    throw 'La URL debe comenzar con https:// y no puede contener espacios ni comillas.'
}
if (-not $supabaseKey -or $supabaseKey -match '[\s"<>]' -or $supabaseKey -match '(?i)(service[_-]?role|sb_secret)') {
    throw 'La clave está vacía o parece una clave secreta. Usa únicamente la clave publicable/anon.'
}

$apacheConfDir = Split-Path -Parent $ApacheConfPath
if (-not $ApacheExePath) {
    $candidate = Join-Path (Split-Path -Parent $apacheConfDir) 'bin\httpd.exe'
    if (Test-Path -LiteralPath $candidate -PathType Leaf) {
        $ApacheExePath = $candidate
    } else {
        $ApacheExePath = Read-Host 'Indica la ruta completa de Apache bin\httpd.exe'
    }
}
if (-not (Test-Path -LiteralPath $ApacheExePath -PathType Leaf)) {
    throw "No se encontró httpd.exe en: $ApacheExePath"
}
$ApacheExePath = (Resolve-Path -LiteralPath $ApacheExePath).Path

$phpIniContent = [System.IO.File]::ReadAllText($PhpIniPath)
$extensionDir = $null
if ($phpIniContent -match '(?im)^\s*extension_dir\s*=\s*["'']?([^"'';]+)') {
    $extensionDir = $Matches[1].Trim()
    if (-not [System.IO.Path]::IsPathRooted($extensionDir)) {
        $extensionDir = Join-Path (Split-Path -Parent $PhpIniPath) $extensionDir
    }
} else {
    $extensionDir = Join-Path (Split-Path -Parent $PhpIniPath) 'ext'
}

$requiredExtensions = @('mysqli', 'curl', 'zip', 'mbstring', 'gd')
$missingDlls = @()
foreach ($extension in $requiredExtensions) {
    $dllNames = @("php_$extension.dll", "$extension.dll")
    $dllFound = $false
    foreach ($dllName in $dllNames) {
        if (Test-Path -LiteralPath (Join-Path $extensionDir $dllName) -PathType Leaf) {
            $dllFound = $true
            break
        }
    }
    if (-not $dllFound) {
        $missingDlls += $extension
    }
}
if ($missingDlls.Count -gt 0) {
    throw "No se encontraron las DLL de estas extensiones en '$extensionDir': $($missingDlls -join ', '). Instala/rehpara PHP de AppServ con esas extensiones antes de continuar. No se modificó la configuración."
}

$caFile = Join-Path $apacheConfDir 'cacert.pem'
$tempCaFile = "$caFile.download"
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backups = @()
$caExisted = Test-Path -LiteralPath $caFile -PathType Leaf

try {
    Write-Host 'Descargando el bundle CA oficial de cURL...'
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
    Invoke-WebRequest -Uri 'https://curl.se/ca/cacert.pem' -OutFile $tempCaFile -UseBasicParsing
    if ((Get-Item -LiteralPath $tempCaFile).Length -lt 10000) {
        throw 'El archivo CA descargado parece incompleto.'
    }

    $backups += Write-Backup $PhpIniPath $stamp
    $backups += Write-Backup $ApacheConfPath $stamp
    if ($caExisted) {
        $backups += Write-Backup $caFile $stamp
    }

    $phpIniContent = [System.IO.File]::ReadAllText($PhpIniPath)
    foreach ($extension in $requiredExtensions) {
        $pattern = '(?im)^\s*;?\s*extension\s*=\s*["'']?(?:php_)?' + [regex]::Escape($extension) + '(?:\.dll)?["'']?\s*(?:;.*)?$'
        $phpIniContent = Set-IniDirective $phpIniContent "extension" $extension $pattern
    }
    $phpCaPath = $caFile.Replace('\', '/')
    $phpIniContent = Set-IniDirective $phpIniContent 'curl.cainfo' ('"' + $phpCaPath + '"') '(?im)^\s*;?\s*curl\.cainfo\s*=.*$'
    $phpIniContent = Set-IniDirective $phpIniContent 'openssl.cafile' ('"' + $phpCaPath + '"') '(?im)^\s*;?\s*openssl\.cafile\s*=.*$'

    $apacheContent = [System.IO.File]::ReadAllText($ApacheConfPath)
    $apacheContent = Set-ApacheEnvironment $apacheContent 'SUPABASE_URL' $supabaseUrl
    $apacheContent = Set-ApacheEnvironment $apacheContent 'SUPABASE_PUBLISHABLE_KEY' $supabaseKey

    [System.IO.File]::WriteAllText($PhpIniPath, $phpIniContent, [System.Text.Encoding]::Default)
    [System.IO.File]::WriteAllText($ApacheConfPath, $apacheContent, [System.Text.Encoding]::Default)
    Move-Item -LiteralPath $tempCaFile -Destination $caFile -Force

    Write-Host 'Validando sintaxis de Apache...'
    $testOutput = & $ApacheExePath -t -f $ApacheConfPath 2>&1
    $testExitCode = $LASTEXITCODE
    $testOutput | ForEach-Object { Write-Host $_ }
    if ($testExitCode -ne 0) {
        throw 'httpd.exe -t falló. Se restaurarán los archivos respaldados.'
    }

    $apacheServices = @(Get-Service -ErrorAction SilentlyContinue | Where-Object { $_.Name -match '(?i)apache' -or $_.DisplayName -match '(?i)apache' })
    if ($apacheServices.Count -eq 1) {
        $service = $apacheServices[0]
        if ($service.Status -eq 'Running') {
            Restart-Service -Name $service.Name -Force
        } else {
            Start-Service -Name $service.Name
        }
        Write-Host "Servicio Apache reiniciado: $($service.Name)"
    } elseif ($apacheServices.Count -gt 1) {
        Write-Host 'Hay varios servicios Apache instalados. Selecciona manualmente el servicio correcto:'
        $apacheServices | Format-Table Name, DisplayName, Status
        throw 'La configuración se aplicó y validó, pero el reinicio automático es ambiguo. Reinicia Apache desde AppServ o Servicios de Windows.'
    } else {
        Write-Host 'No se encontró un servicio Apache de Windows. Reinicia Apache desde el panel de AppServ para aplicar los cambios.'
    }

    Write-Host ''
    Write-Host 'Configuración de AppServ completada.'
    Write-Host "PHP: $PhpIniPath"
    Write-Host "Apache: $ApacheConfPath"
    Write-Host "Bundle CA: $caFile"
    Write-Host "Respaldos: $($backups -join ', ')"
    Write-Host 'La clave de Supabase no se muestra en pantalla.'
} catch {
    Write-Error $_
    foreach ($backup in $backups) {
        $original = $backup -replace '\.pos-backup-\d{8}-\d{6}$', ''
        if (Test-Path -LiteralPath $backup -PathType Leaf) {
            Copy-Item -LiteralPath $backup -Destination $original -Force
        }
    }
    if ($caExisted -and $backups | Where-Object { $_ -like "$caFile.pos-backup-*" }) {
        $caBackup = $backups | Where-Object { $_ -like "$caFile.pos-backup-*" } | Select-Object -First 1
        Copy-Item -LiteralPath $caBackup -Destination $caFile -Force
    } elseif (-not $caExisted -and (Test-Path -LiteralPath $caFile)) {
        Remove-Item -LiteralPath $caFile -Force
    }
    Write-Host 'Se intentó restaurar la configuración previa desde los respaldos listados.'
    throw
} finally {
    if (Test-Path -LiteralPath $tempCaFile) {
        Remove-Item -LiteralPath $tempCaFile -Force -ErrorAction SilentlyContinue
    }
}
