<?php

declare(strict_types=1);

namespace App\Helpers;

class Pagination
{
    private int $totalItems;
    private int $perPage;
    private int $currentPage;
    private int $totalPages;
    private array $queryParams;
    private string $basePath;

    public function __construct(
        int $totalItems,
        int $perPage = 10,
        int $currentPage = 1,
        array $queryParams = [],
        string $basePath = ''
    ) {
        $this->totalItems = max(0, $totalItems);
        $this->perPage = max(1, $perPage);

        $this->totalPages = max(
            1,
            (int) ceil($this->totalItems / $this->perPage)
        );

        $this->currentPage = min(
            max(1, $currentPage),
            $this->totalPages
        );

        $this->queryParams = $queryParams;
        $this->basePath = $basePath;
    }

    public function getOffset(): int
    {
        return ($this->currentPage - 1) * $this->perPage;
    }

    public function getTotalPages(): int
    {
        return $this->totalPages;
    }

    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getTotalItems(): int
    {
        return $this->totalItems;
    }

    public function url(int $page): string
    {
        $params = $this->queryParams;

        $params['page'] = min(
            max(1, $page),
            $this->totalPages
        );

        return $this->basePath . '?' . http_build_query($params);
    }
}