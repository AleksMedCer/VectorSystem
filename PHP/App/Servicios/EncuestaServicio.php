<?php
namespace App\Servicios;

use App\Errores\ReglaDeNegocioException;
use App\Repos\EncuestaRepositorio;
use PDO;

final class EncuestaServicio {
    public function __construct(private PDO $db, private EncuestaRepositorio $encRepo){}

    public function generarSlugUnico(string $titulo, ?string $prefijo = null): string {
        $slugBase = \hacer_slug($titulo);
        $slug = $prefijo ? ($prefijo.'-'.$slugBase) : $slugBase;
        if (!$this->encRepo->slugExiste($slug)) return $slug;
        // agrega sufijos hasta que sea único
        for ($i=2; $i<1000; $i++){
            $candidato = "$slug-$i";
            if (!$this->encRepo->slugExiste($candidato)) return $candidato;
        }
        throw new ReglaDeNegocioException("No fue posible generar un slug único.");
    }

    public function validarPublicacion(int $id_encuesta): void {
        $total = $this->encRepo->contarPreguntas($id_encuesta);
        if ($total <= 0) {
            throw new ReglaDeNegocioException("Una encuesta publicada debe tener al menos una pregunta.");
        }
        // podrías validar fechas (termina_en >= inicia_en) aquí si aplica
    }
}
