<?php 

namespace App\Utils;

class FlashData {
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
}
?>