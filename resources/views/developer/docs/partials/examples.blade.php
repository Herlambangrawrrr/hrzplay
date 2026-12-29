<div class="doc-examples"><label for="doc-language">Request example</label><select id="doc-language"><option value="0">cURL</option><option value="1">PHP</option><option value="2">JavaScript (Node.js)</option><option value="3">Python</option><option value="4">PowerShell</option></select>
@php
$example = <<<'HRZCODE'
curl -X POST http://127.0.0.1:8000/api/v1/roblox/lookup \
  -H "X-API-Key: $HRZ_API_KEY" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"username":"ExampleUser"}'
HRZCODE;
@endphp
<div data-example="0">@include('developer.docs.partials.code',['label'=>'cURL','code'=>$example])</div>
@php
$example = <<<'HRZCODE'
$response = \Illuminate\Support\Facades\Http::acceptJson()
    ->withHeaders(['X-API-Key' => getenv('HRZ_API_KEY')])
    ->post('http://127.0.0.1:8000/api/v1/roblox/lookup', [
        'username' => 'ExampleUser',
    ]);
$data = $response->json();
HRZCODE;
@endphp
<div data-example="1" hidden>@include('developer.docs.partials.code',['label'=>'PHP','code'=>$example])</div>
@php
$example = <<<'HRZCODE'
const response = await fetch('http://127.0.0.1:8000/api/v1/roblox/lookup', {
  method: 'POST',
  headers: {
    'X-API-Key': process.env.HRZ_API_KEY,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({ username: 'ExampleUser' })
});
console.log(response.status, await response.json());
HRZCODE;
@endphp
<div data-example="2" hidden>@include('developer.docs.partials.code',['label'=>'JavaScript (Node.js)','code'=>$example])</div>
@php
$example = <<<'HRZCODE'
import os
import requests
response = requests.post(
    'http://127.0.0.1:8000/api/v1/roblox/lookup',
    headers={'X-API-Key': os.environ['HRZ_API_KEY'],
             'Accept': 'application/json'},
    json={'username': 'ExampleUser'}, timeout=20)
print(response.status_code, response.json())
HRZCODE;
@endphp
<div data-example="3" hidden>@include('developer.docs.partials.code',['label'=>'Python','code'=>$example])</div>
@php
$example = <<<'HRZCODE'
$secret = Read-Host "Masukkan API key" -AsSecureString
$key = [System.Net.NetworkCredential]::new("", $secret).Password
try {
    Invoke-RestMethod -Method Post `
        -Uri "http://127.0.0.1:8000/api/v1/roblox/lookup" `
        -Headers @{"X-API-Key"=$key; Accept="application/json"} `
        -ContentType "application/json" `
        -Body (@{username="ExampleUser"} | ConvertTo-Json)
} finally { Remove-Variable key, secret -ErrorAction SilentlyContinue }
HRZCODE;
@endphp
<div data-example="4" hidden>@include('developer.docs.partials.code',['label'=>'PowerShell','code'=>$example])</div></div>
