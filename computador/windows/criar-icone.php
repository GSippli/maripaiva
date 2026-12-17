<?php

/*
 * Gera o ícone do atalho (.ico) a partir do logo da cliente.
 * Uso: php criar-icone.php <logo.png> <saida.ico>
 * O .ico guarda uma imagem PNG de 256x256 (formato aceito pelo Windows Vista em diante).
 */

[$script, $origem, $destino] = $argv + [null, null, null];
if (! $origem || ! $destino) {
    fwrite(STDERR, "Uso: php criar-icone.php <logo.png> <saida.ico>\n");
    exit(1);
}

$logo = imagecreatefromstring(file_get_contents($origem));
$lado = 256;
$margem = 16;
$icone = imagecreatetruecolor($lado, $lado);
imagealphablending($icone, false);
imagesavealpha($icone, true);
imagefill($icone, 0, 0, imagecolorallocatealpha($icone, 0, 0, 0, 127));
imagealphablending($icone, true);

$w = imagesx($logo);
$h = imagesy($logo);
$escala = min(($lado - 2 * $margem) / $w, ($lado - 2 * $margem) / $h);
$nw = (int) round($w * $escala);
$nh = (int) round($h * $escala);
imagecopyresampled($icone, $logo, (int) (($lado - $nw) / 2), (int) (($lado - $nh) / 2), 0, 0, $nw, $nh, $w, $h);

ob_start();
imagepng($icone);
$png = ob_get_clean();

// Cabeçalho ICO + 1 entrada (largura/altura 0 = 256) + PNG.
$ico = pack('vvv', 0, 1, 1)
    .pack('CCCCvvVV', 0, 0, 0, 0, 1, 32, strlen($png), 6 + 16)
    .$png;

file_put_contents($destino, $ico);
echo "Ícone criado: {$destino}\n";
