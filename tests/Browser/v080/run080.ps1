param([string]$Jobs, [int]$Budget = 40000)
$E = "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
$S = "@@WORK_WIN@@"
$U = "file:///" + ("$S\harness" -replace '\\','/')
$i = 0
foreach ($line in Get-Content $Jobs) {
  if (-not $line.Trim()) { continue }
  $j = $line -split '\|'; $i++
  $prof = "$S\eprof-r80-$i"
  if (Test-Path $prof) { Remove-Item -Recurse -Force $prof -ErrorAction SilentlyContinue }
  $out = "$S\v080\run-$($j[0]).dom"
  $h = if ($j.Length -gt 3) { $j[3] } else { 900 }
  $target = $j[1]
  if ([int]$j[2] -lt 500 -or ($j.Length -gt 4 -and $j[4] -eq "frame")) {
    $outer = "outer80-$($j[0]).html"
    Set-Content -Encoding utf8 "$S\harness\$outer" "<!DOCTYPE html><html><body style=`"margin:0`"><iframe src=`"$($j[1])`" style=`"width:$($j[2])px;height:$($h)px;border:0;display:block`"></iframe></body></html>"
    $target = $outer
  }
  $proc = Start-Process $E -ArgumentList '--headless=new','--disable-gpu','--no-first-run','--hide-scrollbars','--allow-file-access-from-files',"--user-data-dir=$prof","--window-size=$($j[2]),$h","--virtual-time-budget=$Budget",'--dump-dom',"`"$U/$target`"" -RedirectStandardOutput $out -RedirectStandardError "$out.err" -PassThru -WindowStyle Hidden
  if (-not $proc.WaitForExit(150000)) { "=== $($j[0]) TIMEOUT"; Get-CimInstance Win32_Process -Filter "Name='msedge.exe'" | Where-Object { $_.CommandLine -match [regex]::Escape($prof) } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }; continue }
  $dom = Get-Content $out -Raw -Encoding UTF8
  if ($dom -match '(?s)<pre id="tq-results">(.*?)</pre>') { $r = [System.Net.WebUtility]::HtmlDecode($Matches[1]) } else { $r = 'NO RESULTS' }
  $lines = $r -split "`n"
  "=== $($j[0]): " + ($lines | Select-Object -Last 1)
  if ($env:TQ_ALL) { $lines } else { $lines | Where-Object { $_ -match "^FAIL|NO RESULTS" } }
}
