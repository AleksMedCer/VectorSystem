<?php
namespace App\Modelos;

final class Pregunta {
    // Valores alineados con la columna `tipo` en la base de datos
    public const TIPO_UNICA   = 'unica';
    public const TIPO_MULTIPLE= 'multiple';
    public const TIPO_LIKERT  = 'likert';
    public const TIPO_TEXTO   = 'texto';
    public const TIPO_NUMERO  = 'numero';
    public const TIPO_VAL     = 'valoracion';
    public const TIPO_NPS     = 'nps';

    public int $id;
    public int $id_encuesta;
    public string $tipo;
    public string $texto;
    public int $es_requerida;
    public int $orden;
    public ?int $minimo;
    public ?int $maximo;
    public ?int $pasos_escala;
    /** @var array<int,array> opciones: [id, etiqueta, valor, peso] */
    public array $opciones = [];

    public static function desdeFila(array $r): self {
        $p = new self();
        $p->id = (int)$r['id'];
        $p->id_encuesta = (int)$r['id_encuesta'];
        $p->tipo = $r['tipo'];
        $p->texto = $r['texto'];
        $p->es_requerida = (int)$r['es_requerida'];
        $p->orden = (int)$r['orden'];
        $p->minimo = isset($r['minimo']) ? (int)$r['minimo'] : null;
        $p->maximo = isset($r['maximo']) ? (int)$r['maximo'] : null;
        $p->pasos_escala = isset($r['pasos_escala']) ? (int)$r['pasos_escala'] : null;
        return $p;
    }
}
