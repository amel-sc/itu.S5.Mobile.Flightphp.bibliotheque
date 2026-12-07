<?php 
// fucntion to set flash data
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

// functino to get flash data
function getFlash(string $type): ?string
{
    $message = $_SESSION['flash'][$type] ?? null;

    unset($_SESSION['flash'][$type]);

    return $message;
}

?>