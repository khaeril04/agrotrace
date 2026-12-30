param(
    [Parameter(Mandatory=$true)][string]$DocxPath,
    [Parameter(Mandatory=$true)][string]$PdfPath
)
$ErrorActionPreference = 'Stop'
$word = $null
$doc = $null
$code = 1
$out = ''
$beforeIds = @(Get-Process WINWORD -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Id)
try {
    $word = New-Object -ComObject Word.Application
    $word.Visible = $false
    $word.DisplayAlerts = 0
    $doc = $word.Documents.Open($DocxPath)
    try { $doc.Fields.Update() | Out-Null } catch {}
    try { foreach ($toc in $doc.TablesOfContents) { $toc.Update() } } catch {}
    $doc.Repaginate()
    $doc.Save()
    $doc.ExportAsFixedFormat($PdfPath, 17)
    if (Test-Path -LiteralPath $PdfPath) { $code = 0; $out = 'OK' } else { $code = 1; $out = 'ERR: PDF tidak terbentuk.' }
} catch {
    $code = 1
    $out = 'ERR: ' + $_.Exception.Message
} finally {
    if ($doc -ne $null) {
        try { $doc.Close(0) } catch {}
        try { [System.Runtime.Interopservices.Marshal]::ReleaseComObject($doc) | Out-Null } catch {}
        $doc = $null
    }
    if ($word -ne $null) {
        try { $word.Quit(0) } catch {}
        try { [System.Runtime.Interopservices.Marshal]::ReleaseComObject($word) | Out-Null } catch {}
        $word = $null
    }
    [GC]::Collect()
    [GC]::WaitForPendingFinalizers()
    Start-Sleep -Milliseconds 400
    Get-Process WINWORD -ErrorAction SilentlyContinue | Where-Object { $beforeIds -notcontains $_.Id } | ForEach-Object {
        try { $_.Kill() } catch {}
    }
}
Write-Output $out
exit $code
