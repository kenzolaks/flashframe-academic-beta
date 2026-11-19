<?php
declare(strict_types=1);
function academic_qr(string $url): string {
    // Binary responses must never contain diagnostics or incidental library output.
    ob_start();
    try {
        require_once __DIR__.'/vendor/phpqrcode/phpqrcode.php';
        $matrix = QRcode::text($url, false, QR_ECLEVEL_M);
        $diagnostics = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if ($diagnostics !== '') {
        error_log('FlashFrame QR encoder output: '.$diagnostics);
        throw new RuntimeException('QR encoder menghasilkan output yang tidak valid');
    }
    if (!is_array($matrix) || !$matrix) throw new RuntimeException('QR gagal dibuat');
    foreach ($matrix as $row) {
        if (!is_string($row) || strlen($row)!==count($matrix) || strspn($row,'01')!==strlen($row)) {
            throw new RuntimeException('Matriks QR tidak valid');
        }
    }
    $scale=6; $margin=4; $size=(count($matrix)+2*$margin)*$scale; $raw='';
    for($y=-$margin;$y<count($matrix)+$margin;$y++) {
        $line='';
        for($x=-$margin;$x<count($matrix)+$margin;$x++) {
            $dark=$y>=0 && $x>=0 && $y<count($matrix) && $x<count($matrix) && $matrix[$y][$x]==='1';
            $line.=str_repeat($dark?"\0":"\xff",$scale);
        }
        $raw.=str_repeat("\0".$line,$scale);
    }
    $chunk=static fn(string $type,string $bytes):string => pack('N',strlen($bytes)).$type.$bytes.pack('N',crc32($type.$bytes));
    return "\x89PNG\r\n\x1a\n".$chunk('IHDR',pack('NNCCCCC',$size,$size,8,0,0,0,0)).$chunk('IDAT',gzcompress($raw,9)).$chunk('IEND','');
}
