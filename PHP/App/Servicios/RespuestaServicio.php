<?php
namespace App\Servicios;

use App\Errores\ReglaDeNegocioException;
use App\Repos\EncuestaRepositorio;
use App\Repos\RespuestaRepositorio;
use App\Modelos\Pregunta;
use PDO;

final class RespuestaServicio {
    public function __construct(
        private PDO $db,
        private EncuestaRepositorio $encRepo,
        private RespuestaRepositorio $respRepo
    ){}

    /**
     * $payload = [
     *  'id_encuesta'=>int, 'canal'=>'enlace', 'id_invitacion'=>?int, 'id_usuario'=>?int,
     *  'ip_cliente'=>?string, 'agente_usuario'=>?string, 'locale'=>'es_MX',
     *  'respuestas'=>[
     *      ['id_pregunta'=>X, 'id_opcion'=>Y],
     *      ['id_pregunta'=>X, 'numero'=>4],
     *      ['id_pregunta'=>X, 'texto'=>'...'],
     *  ]
     * ]
     */
    public function enviar(array $payload): int {
        $id_encuesta = (int)($payload['id_encuesta'] ?? 0);
        if ($id_encuesta <= 0) throw new ReglaDeNegocioException("id_encuesta inválido.");

        // 1) Encuesta vigente/publicada
        $encuesta = $this->encRepo->obtenerPorId($id_encuesta);
        if (!$encuesta) throw new ReglaDeNegocioException("Encuesta no encontrada.");
        if (!$encuesta->puedeRecibirRespuestas(\ahora())) {
            throw new ReglaDeNegocioException("La encuesta no está disponible para recibir respuestas.");
        }

        // 2) Regla de múltiple respuesta (si hay invitación)
        $id_invitacion = isset($payload['id_invitacion']) ? (int)$payload['id_invitacion'] : null;
        if (!$encuesta->permitir_multiples && $id_invitacion) {
            if ($this->respRepo->existeRespuestaPorInvitacion($id_invitacion)) {
                throw new ReglaDeNegocioException("Esta invitación ya fue utilizada para responder.");
            }
        }

        // 3) Preguntas + opciones para validar
        $preguntas = $this->encRepo->preguntasConOpciones($id_encuesta);
        $mapPreg = [];
        foreach ($preguntas as $p){ $mapPreg[$p->id] = $p; }

        $respuestas = $payload['respuestas'] ?? [];
        if (!is_array($respuestas) || empty($respuestas)) {
            throw new ReglaDeNegocioException("No se enviaron respuestas.");
        }

        // 4) Validación por cada respuesta
        $respondidasPorPregunta = [];
        foreach ($respuestas as $r) {
            $id_preg = (int)($r['id_pregunta'] ?? 0);
            if (!$id_preg || !isset($mapPreg[$id_preg])) {
                throw new ReglaDeNegocioException("Pregunta $id_preg inválida/no pertenece a la encuesta.");
            }
            $preg = $mapPreg[$id_preg];

            switch ($preg->tipo) {
                case Pregunta::TIPO_UNICA:
                    if (!isset($r['id_opcion'])) throw new ReglaDeNegocioException("Falta opción en pregunta {$preg->orden}.");
                    $id_op = (int)$r['id_opcion'];
                    if (!self::opcionPertenece($id_op, $preg->opciones)) {
                        throw new ReglaDeNegocioException("Opción inválida en pregunta {$preg->orden}.");
                    }
                    $respondidasPorPregunta[$id_preg] = true;
                    break;

                case Pregunta::TIPO_MULTIPLE:
                    $ids = $r['ids_opcion'] ?? null;
                    if (!is_array($ids) || !$ids) throw new ReglaDeNegocioException("Se requiere al menos una opción en pregunta {$preg->orden}.");
                    foreach ($ids as $id_op) {
                        if (!self::opcionPertenece((int)$id_op, $preg->opciones)) {
                            throw new ReglaDeNegocioException("Opción inválida en pregunta {$preg->orden}.");
                        }
                    }
                    $respondidasPorPregunta[$id_preg] = true;
                    break;

                case Pregunta::TIPO_LIKERT:
                case Pregunta::TIPO_VAL:
                case Pregunta::TIPO_NUMERO:
                case Pregunta::TIPO_NPS:
                    if (!isset($r['numero'])) throw new ReglaDeNegocioException("Falta valor numérico en pregunta {$preg->orden}.");
                    $num = (float)$r['numero'];
                    if ($preg->minimo !== null && $num < $preg->minimo) {
                        throw new ReglaDeNegocioException("El valor en pregunta {$preg->orden} es menor que el mínimo {$preg->minimo}.");
                    }
                    if ($preg->maximo !== null && $num > $preg->maximo) {
                        throw new ReglaDeNegocioException("El valor en pregunta {$preg->orden} supera el máximo {$preg->maximo}.");
                    }
                    $respondidasPorPregunta[$id_preg] = true;
                    break;

                case Pregunta::TIPO_TEXTO:
                    $txt = trim((string)($r['texto'] ?? ''));
                    if ($preg->es_requerida && $txt === '') {
                        throw new ReglaDeNegocioException("La pregunta {$preg->orden} es requerida.");
                    }
                    $respondidasPorPregunta[$id_preg] = ($txt !== '');
                    break;

                default:
                    throw new ReglaDeNegocioException("Tipo de pregunta no soportado: {$preg->tipo}.");
            }
        }

        // 5) Requeridas sin responder
        foreach ($preguntas as $p) {
            if ($p->es_requerida && empty($respondidasPorPregunta[$p->id])) {
                throw new ReglaDeNegocioException("Falta responder la pregunta requerida {$p->orden}.");
            }
        }

        // 6) Persistencia atómica
        $this->db->beginTransaction();
        try {
            $id_respuesta = $this->respRepo->crearCabecera([
                'id_encuesta'=>$id_encuesta,
                'id_invitacion'=>$id_invitacion,
                'id_usuario'=>$payload['id_usuario'] ?? null,
                'canal'=>$payload['canal'] ?? 'enlace',
                'ip_cliente'=>$payload['ip_cliente'] ?? null,
                'agente_usuario'=>$payload['agente_usuario'] ?? null,
                'locale'=>$payload['locale'] ?? 'es_MX',
            ]);

            // Detalle: normaliza múltiples
            foreach ($respuestas as $r) {
                $id_preg = (int)$r['id_pregunta'];
                if (isset($r['id_opcion'])) {
                    $this->respRepo->insertarDetalle($id_respuesta, [
                        'id_pregunta'=>$id_preg, 'id_opcion'=>(int)$r['id_opcion']
                    ]);
                } elseif (isset($r['ids_opcion']) && is_array($r['ids_opcion'])) {
                    foreach ($r['ids_opcion'] as $op) {
                        $this->respRepo->insertarDetalle($id_respuesta, [
                            'id_pregunta'=>$id_preg, 'id_opcion'=>(int)$op
                        ]);
                    }
                } elseif (isset($r['numero'])) {
                    $this->respRepo->insertarDetalle($id_respuesta, [
                        'id_pregunta'=>$id_preg, 'respuesta_numero'=>(float)$r['numero']
                    ]);
                } elseif (isset($r['texto'])) {
                    $this->respRepo->insertarDetalle($id_respuesta, [
                        'id_pregunta'=>$id_preg, 'respuesta_texto'=>(string)$r['texto']
                    ]);
                }
            }

            $this->db->commit();
            return $id_respuesta;

        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private static function opcionPertenece(int $id_opcion, array $opciones): bool {
        foreach ($opciones as $o) if ((int)$o['id'] === $id_opcion) return true;
        return false;
    }
}
