<?php
declare(strict_types=1);

namespace Bungalows\Middleware;

use Bungalows\Domain\RefusException;
use Throwable;

use function Bungalows\Helpers\json;

/** Sérialise en JSON les réponses des contrôleurs d'API et leurs refus. */
final class JsonMiddleware
{
    /**
     * Exécute une action d'API.
     *
     * L'action retourne soit les données à envoyer, soit
     * ['statut' => 201, 'corps' => ...]. Un RefusException devient un 422 avec
     * la liste des motifs ; toute autre exception devient un 500.
     */
    public static function traiter(callable $action): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $reponse = $action();
            $statut = is_array($reponse) && array_key_exists('statut', $reponse)
                ? (int) $reponse['statut']
                : 200;
            $corps = is_array($reponse) && array_key_exists('corps', $reponse)
                ? $reponse['corps']
                : $reponse;
            json($corps, $statut);
        } catch (RefusException $e) {
            json(['erreurs' => $e->erreurs], 422);
        } catch (Throwable $e) {
            json(['erreur' => 'Erreur interne'], 500);
        }
    }
}
