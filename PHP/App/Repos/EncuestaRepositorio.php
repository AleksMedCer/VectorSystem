<?php
namespace App\Repos;

use App\Modelos\Encuesta;
use App\Modelos\Pregunta;
use PDO;

final class EncuestaRepositorio {

    private PDO $db;
    public function __construct(PDO $db){ $this->db = $db; }

    public function obtenerPorId(int $id): ?Encuesta {
        $stm = $this->db->prepare("SELECT * FROM encuestas WHERE id=? LIMIT 1");
        $stm->execute([$id]);
        $r = $stm->fetch();
        return $r ? Encuesta::desdeFila($r) : null;
    }

    public function slugExiste(string $slug): bool {
        $stm = $this->db->prepare("SELECT 1 FROM encuestas WHERE slug=? LIMIT 1");
        $stm->execute([$slug]);
        return (bool)$stm->fetchColumn();
    }

    public function contarPreguntas(int $id_encuesta): int {
        $stm = $this->db->prepare("SELECT COUNT(*) FROM preguntas_encuesta WHERE id_encuesta=?");
        $stm->execute([$id_encuesta]);
        return (int)$stm->fetchColumn();
    }

    /** @return Pregunta[] */
    public function preguntasConOpciones(int $id_encuesta): array {
        // preguntas
        $stm = $this->db->prepare("SELECT * FROM preguntas_encuesta WHERE id_encuesta=? ORDER BY orden ASC");
        $stm->execute([$id_encuesta]);
        $pregs = [];
        while($r = $stm->fetch()){
            $p = Pregunta::desdeFila($r);
            $pregs[$p->id] = $p;
        }
        if (!$pregs) return [];
        // opciones
        $ids = implode(',', array_map('intval', array_keys($pregs)));
        $ops = $this->db->query("SELECT * FROM opciones_pregunta WHERE id_pregunta IN ($ids) ORDER BY orden ASC")->fetchAll();
        foreach ($ops as $o){
            $pregs[(int)$o['id_pregunta']]->opciones[] = [
                'id'=>(int)$o['id'],
                'etiqueta'=>$o['etiqueta'],
                'valor'=>$o['valor'],
                'peso'=> isset($o['peso'])? (float)$o['peso'] : null
            ];
        }
        return array_values($pregs);
    }
}
