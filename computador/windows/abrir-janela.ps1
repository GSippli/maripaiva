# Espera a agenda responder e abre numa janela própria (Microsoft Edge em modo aplicativo).
$url = 'http://127.0.0.1:8765/painel/entrar'
for ($i = 0; $i -lt 60; $i++) {
    try {
        $cliente = New-Object System.Net.Sockets.TcpClient('127.0.0.1', 8765)
        $cliente.Close()
        break
    } catch {
        Start-Sleep -Milliseconds 500
    }
}
try {
    Start-Process -FilePath 'msedge' -ArgumentList "--app=$url" -ErrorAction Stop
} catch {
    Start-Process $url
}
