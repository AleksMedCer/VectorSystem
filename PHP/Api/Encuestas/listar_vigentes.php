<?php
require __DIR__ . '/../db.php';
try {
    $pdo = db();
    $sql = "SELECT id, titulo, estado, inicia_en, termina_en
            FROM encuestas
            WHERE estado = 'publicada'
              AND (inicia_en IS NULL OR NOW() >= inicia_en)
              AND (termina_en IS NULL OR NOW() <= termina_en)
            ORDER BY inicia_en DESC, id DESC";
    json_out($pdo->query($sql)->fetchAll());
} catch (Throwable $e) {
    json_out(['error'=>$e->getMessage()], 500);
}
