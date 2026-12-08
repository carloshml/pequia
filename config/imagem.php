<?php
/**
 * Compactação de imagens enviadas (depende da extensão GD).
 *
 * A foto do produto é guardada como LONGBLOB e exibida em base64 no HTML, então
 * ela precisa caber num alvo pequeno: a imagem é reduzida de tamanho e
 * recomprimida em JPEG até ficar abaixo de IMAGEM_ALVO_BYTES.
 */

/** Tamanho máximo do arquivo depois de compactado (1 MB). */
const IMAGEM_ALVO_BYTES = 1048576;

/** Maior lado, em pixels, que a imagem guardada pode ter. */
const IMAGEM_LADO_MAX = 1600;

/**
 * Reduz e recomprime a imagem para JPEG dentro do alvo.
 *
 * @param string      $bruto            conteúdo binário da imagem original
 * @param string|null $caminhoParaExif  arquivo em disco, para ler a orientação EXIF
 * @param int         $alvoBytes        tamanho máximo desejado
 * @param int         $ladoMax          maior lado em pixels
 *
 * @return array{bytes:string, largura:int, altura:int}
 *
 * @throws RuntimeException quando a imagem não pode ser lida/processada
 */
function imagemCompactar(
    string $bruto,
    ?string $caminhoParaExif = null,
    int $alvoBytes = IMAGEM_ALVO_BYTES,
    int $ladoMax = IMAGEM_LADO_MAX
): array {
    if (!extension_loaded('gd')) {
        throw new RuntimeException('A extensão GD não está habilitada no PHP.');
    }

    if ($bruto === '') {
        throw new RuntimeException('A imagem enviada está vazia.');
    }

    $original = @imagecreatefromstring($bruto);

    if ($original === false) {
        throw new RuntimeException('O arquivo enviado não é uma imagem válida.');
    }

    if ($caminhoParaExif !== null) {
        $original = imagemOrientar($original, $caminhoParaExif);
    }

    $larguraOrigem = imagesx($original);
    $alturaOrigem  = imagesy($original);

    $largura = $larguraOrigem;
    $altura  = $alturaOrigem;
    $maior   = max($largura, $altura);

    if ($maior > $ladoMax) {
        $escala  = $ladoMax / $maior;
        $largura = max(1, (int) round($largura * $escala));
        $altura  = max(1, (int) round($altura * $escala));
    }

    $melhor = null;
    $qualidades = [86, 78, 70, 62];

    for ($rodada = 0; $rodada < 12; $rodada++) {
        $destino = imagecreatetruecolor($largura, $altura);

        if ($destino === false) {
            break;
        }

        // JPEG não tem transparência: compõe a imagem sobre fundo branco.
        $branco = imagecolorallocate($destino, 255, 255, 255);
        imagefilledrectangle($destino, 0, 0, $largura, $altura, $branco);
        imagecopyresampled($destino, $original, 0, 0, 0, 0, $largura, $altura, $larguraOrigem, $alturaOrigem);
        imageinterlace($destino, true);

        foreach ($qualidades as $qualidade) {
            ob_start();
            imagejpeg($destino, null, $qualidade);
            $bytes = (string) ob_get_clean();

            if ($bytes === '') {
                continue;
            }

            if ($melhor === null || strlen($bytes) < strlen($melhor['bytes'])) {
                $melhor = ['bytes' => $bytes, 'largura' => $largura, 'altura' => $altura];
            }

            if (strlen($bytes) <= $alvoBytes) {
                imagedestroy($destino);
                imagedestroy($original);

                return ['bytes' => $bytes, 'largura' => $largura, 'altura' => $altura];
            }
        }

        imagedestroy($destino);

        // Ainda passou do alvo: reduz 15% e tenta de novo.
        $largura = max(1, (int) round($largura * 0.85));
        $altura  = max(1, (int) round($altura * 0.85));
    }

    imagedestroy($original);

    if ($melhor === null) {
        throw new RuntimeException('Não foi possível processar a imagem.');
    }

    return $melhor;
}

/**
 * Corrige a rotação de fotos de celular (EXIF Orientation).
 *
 * @param \GdImage $imagem
 *
 * @return \GdImage
 */
function imagemOrientar($imagem, string $caminho)
{
    if (!function_exists('exif_read_data')) {
        return $imagem;
    }

    $exif = @exif_read_data($caminho);

    if (!is_array($exif)) {
        return $imagem;
    }

    $graus = match ((int) ($exif['Orientation'] ?? 1)) {
        3 => 180,
        6 => -90,
        8 => 90,
        default => 0,
    };

    if ($graus === 0) {
        return $imagem;
    }

    $girada = @imagerotate($imagem, $graus, 0);

    if ($girada === false) {
        return $imagem;
    }

    imagedestroy($imagem);

    return $girada;
}
