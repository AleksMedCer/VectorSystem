<?php
namespace App\Repos;

use PDO;

final class RespuestaRepositorio {
    private PDO $db;
    public function __construct(PDO $db){ $this->db = $db; }

    public function existeRespuestaPorInvitacion(int $id_invitacion): bool {
        $stm = $this->db->prepare("SELECT 1 FROM respuestas_encuesta WHERE id_invitacion=? LIMIT 1");
        $stm->execute([$id_invitacion]);
        return (bool)$stm->fetchColumn();
    }

    public function crearCabecera(array $data): int {
        $sql = "INSERT INTO respuestas_encuesta
                (id_encuesta,id_invitacion,id_usuario,canal,ip_cliente,agente_usuario,locale,enviada_en,meta,created_at,updated_at)
                VALUES (:id_encuesta,:id_invitacion,:id_usuario,:canal,:ip,:ua,:loc,NOW(),NULL,NOW(),NOW())";
        $stm = $this->db->prepare($sql);
        $stm->execute([
            ':id_encuesta'=>$data['id_encuesta'],
            ':id_invitacion'=>$data['id_invitacion'] ?? null,
            ':id_usuario'=>$data['id_usuario'] ?? null,
            ':canal'=>$data['canal'] ?? 'enlace',
            ':ip'=>$data['ip_cliente'] ?? null,
            ':ua'=>$data['agente_usuario'] ?? null,
            ':loc'=>$data['locale'] ?? 'es_MX',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function insertarDetalle(int $id_respuesta, array $detalle): void {
        $sql = "INSERT INTO respuestas_detalle
                (id_respuesta,id_pregunta,id_opcion,respuesta_texto,respuesta_numero,peso,respuesta_json,created_at,updated_at)
                VALUES (:resp,:preg,:op,:txt,:num,NULL,NULL,NOW(),NOW())";
        $stm = $this->db->prepare($sql);
        $stm->execute([
            ':resp'=>$id_respuesta,
            ':preg'=>$detalle['id_pregunta'],
            ':op'=>$detalle['id_opcion'] ?? null,
            ':txt'=>$detalle['respuesta_texto'] ?? null,
            ':num'=>isset($detalle['respuesta_numero']) ? (float)$detalle['respuesta_numero'] : null,
        ]);
    }
}
