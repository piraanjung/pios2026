param(
    [string]$OutputZip = (Join-Path (Split-Path -Parent $PSScriptRoot) "deploy_qa_envsogo_pios.zip")
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Split-Path -Parent $PSScriptRoot)).Path

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

if (Test-Path -LiteralPath $OutputZip) {
    Remove-Item -LiteralPath $OutputZip -Force
}

$includeDirs = @(
    'app',
    'bootstrap',
    'config',
    'database',
    'lang',
    'public',
    'resources',
    'routes',
    'storage',
    'vendor'
)

$includeRootFiles = @(
    '.htaccess',
    'artisan',
    'composer.json',
    'composer.lock',
    '.env.example'
)

# Ensure required empty directory placeholders exist in the archive
$requiredDirs = @(
    'bootstrap/cache/',
    'storage/app/',
    'storage/app/public/',
    'storage/framework/',
    'storage/framework/cache/',
    'storage/framework/cache/data/',
    'storage/framework/sessions/',
    'storage/framework/testing/',
    'storage/framework/views/',
    'storage/logs/'
)

function Test-ShouldIncludeFile {
    param([string]$RelPathUnix)

    $fileName = [System.IO.Path]::GetFileName($RelPathUnix)
    if ($fileName -in @('.DS_Store', 'Thumbs.db', 'desktop.ini')) {
        return $false
    }

    if ($RelPathUnix -like 'bootstrap/cache/*.php') { return $false }
    if ($RelPathUnix -like 'storage/logs/*.log') { return $false }
    if ($RelPathUnix -like 'storage/framework/views/*.php') { return $false }
    if ($RelPathUnix -like 'storage/framework/cache/data/*' -and $fileName -ne '.gitignore') { return $false }
    if ($RelPathUnix -like 'storage/framework/sessions/*' -and $fileName -ne '.gitignore') { return $false }

    return $true
}

$fileStream = [System.IO.File]::Open($OutputZip, [System.IO.FileMode]::CreateNew)
$archive = New-Object System.IO.Compression.ZipArchive($fileStream, [System.IO.Compression.ZipArchiveMode]::Create, $false)

$fileCount = 0
$rawBytes = 0L

try {
    foreach ($dirEntry in $requiredDirs) {
        [void]$archive.CreateEntry($dirEntry)
    }

    foreach ($rf in $includeRootFiles) {
        $fullPath = Join-Path $projectRoot $rf
        if (Test-Path -LiteralPath $fullPath -PathType Leaf) {
            [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                $archive,
                $fullPath,
                $rf,
                [System.IO.Compression.CompressionLevel]::Optimal
            )
            $fileCount++
            $rawBytes += (Get-Item -LiteralPath $fullPath).Length
        }
    }

    foreach ($dir in $includeDirs) {
        $dirPath = Join-Path $projectRoot $dir
        if (-not (Test-Path -LiteralPath $dirPath -PathType Container)) {
            continue
        }

        $files = Get-ChildItem -LiteralPath $dirPath -Recurse -Force -File
        foreach ($f in $files) {
            # Skip symlink/reparse files if any
            if ($f.Attributes -band [System.IO.FileAttributes]::ReparsePoint) {
                continue
            }
            $rel = $f.FullName.Substring($projectRoot.Length + 1).Replace('\', '/')
            if (-not (Test-ShouldIncludeFile -RelPathUnix $rel)) {
                continue
            }
            [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                $archive,
                $f.FullName,
                $rel,
                [System.IO.Compression.CompressionLevel]::Optimal
            )
            $fileCount++
            $rawBytes += $f.Length
        }
    }
}
finally {
    $archive.Dispose()
    $fileStream.Dispose()
}

$zipInfo = Get-Item -LiteralPath $OutputZip
Write-Host ("Created: {0}" -f $zipInfo.FullName)
Write-Host ("Files packed: {0}" -f $fileCount)
Write-Host ("Uncompressed size: {0} MB" -f [math]::Round($rawBytes / 1MB, 2))
Write-Host ("Zip size: {0} MB" -f [math]::Round($zipInfo.Length / 1MB, 2))
