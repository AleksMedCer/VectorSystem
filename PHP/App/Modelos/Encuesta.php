<?php
namespace App\Modelos;

final class Encuesta {
    public int $id;
    public string $titulo;
    public string $slug;
    public string $estado;               // 'borrador','publicada','archivada'
    public int $es_anonima;              // 0/1
    public int $permitir_multiples;      // 0/1
    public ?int $id_area;
    public int $id_usuario_creador;
    public ?string $inicia_en;           // 'YYYY-MM-DD HH:MM:SS'
    public ?string $termina_en;

    public static function desdeFila(array $r): self {
        $e = new self();
        $e->id = (int)$r['id'];
        $e->titulo = $r['titulo'];
        $e->slug = $r['slug'];
        $e->estado = $r['estado'];
        $e->es_anonima = (int)$r['es_anonima'];
        $e->permitir_multiples = (int)$r['permitir_multiples'];
        $e->id_area = isset($r['id_area']) ? (int)$r['id_area'] : null;
        $e->id_usuario_creador = (int)$r['id_usuario_creador'];
        $e->inicia_en = $r['inicia_en'] ?? null;
        $e->termina_en = $r['termina_en'] ?? null;
        return $e;
    }

    public function estaPublicada(): bool { return $this->estado === 'publicada'; }

    public function estaVigente(\DateTimeInterface $ahora): bool {
        $okIni = !$this->inicia_en || $ahora >= new \DateTimeImmutable($this->inicia_en);
        $okFin = !$this->termina_en || $ahora <= new \DateTimeImmutable($this->termina_en);
        return $okIni && $okFin;
    }

    public function puedeRecibirRespuestas(\DateTimeInterface $ahora): bool {
        return $this->estaPublicada() && $this->estaVigente($ahora);
    }
}
