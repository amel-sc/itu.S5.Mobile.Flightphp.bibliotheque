<?php 

namespace App\Utils;

class FlashData {
    // flash for inputs
    // set old input value
    public static function setOldInput(array $data): void
    {
        $_SESSION['old_input'] = $data;
    }

    // get old input value
    public static function getOldInput(): array
    {
        $data = $_SESSION['old_input'] ?? [];

        unset($_SESSION['old_input']);

        return $data;
    }

    // fucntion to set flash data
    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'][$type] = $message;
    }
    
    // functino to get flash data
    public static function getFlash(string $type): ?string
    {
        $message = $_SESSION['flash'][$type] ?? null;
    
        unset($_SESSION['flash'][$type]);

        return $message;
    }

    // générer un jeton unique pour un formulaire (anti double envoi)
    public static function genererJeton(string $formulaire): string
    {
        $jeton = bin2hex(random_bytes(16));

        $_SESSION['jetons'][$formulaire][$jeton] = true;

        return $jeton;
    }

    // vérifier et consommer un jeton : true une seule fois par jeton
    public static function consommerJeton(string $formulaire, string $jeton): bool
    {
        if ($jeton === '' || !isset($_SESSION['jetons'][$formulaire][$jeton])) {
            return false;
        }

        unset($_SESSION['jetons'][$formulaire][$jeton]);

        return true;
    }
}
?>