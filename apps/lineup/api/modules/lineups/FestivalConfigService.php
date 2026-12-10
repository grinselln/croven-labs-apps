<?php
declare(strict_types=1);

/**
 * =============================================================================
 * FILE:     FestivalConfigService.php
 * PURPOSE:  Business logic for festival configuration.
 * =============================================================================
 */

final class FestivalConfigService
{
    private FestivalConfigRepository $repository;

    private const DEFAULT_PER_PAGE = 25;
    private const MAX_PER_PAGE = 100;

    public function __construct(
        FestivalConfigRepository $repository
    ) {
        $this->repository = $repository;
    }

    /**
     * Retrieve a single festival configuration.
     */
    public function getById(int $festivalId): ?array
    {
        if ($festivalId < 1) {
            throw new InvalidArgumentException(
                'Festival ID must be a positive integer.'
            );
        }

        return $this->repository->findById($festivalId);
    }

    /**
     * Retrieve festival configurations.
     *
     * Supported filters:
     * - year
     * - page
     * - per_page
     *
     * Pagination is only activated when page or per_page is supplied.
     */
    public function getAll(array $filters = []): array
    {
        $year = $this->validateOptionalInteger(
            $filters['year'] ?? null,
            'year',
            1
        );

        $paginationRequested =
            array_key_exists('page', $filters) ||
            array_key_exists('per_page', $filters);

        // No pagination requested: return every matching record.
        if (!$paginationRequested) {
            return [
                'festivals' => $this->repository->findAll($year),
                'pagination' => null
            ];
        }

        $page = $this->validateOptionalInteger(
            $filters['page'] ?? null,
            'page',
            1
        ) ?? 1;

        $perPage = $this->validateOptionalInteger(
            $filters['per_page'] ?? null,
            'per_page',
            1
        ) ?? self::DEFAULT_PER_PAGE;

        if ($perPage > self::MAX_PER_PAGE) {
            throw new InvalidArgumentException(
                'per_page cannot exceed ' . self::MAX_PER_PAGE . '.'
            );
        }

        $totalRecords = $this->repository->countAll($year);

        $totalPages = (int) ceil($totalRecords / $perPage);

        $offset = ($page - 1) * $perPage;

        $festivals = $this->repository->findAll(
            $year,
            $perPage,
            $offset
        );

        return [
            'festivals' => $festivals,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total_records' => $totalRecords,
                'total_pages' => $totalPages,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages
            ]
        ];
    }

    /**
     * Validate optional positive integer filters.
     */
    private function validateOptionalInteger(
        mixed $value,
        string $name,
        int $minimum
    ): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        $validated = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($validated === false || $validated < $minimum) {
            throw new InvalidArgumentException(
                $name . ' must be an integer greater than or equal to ' . $minimum . '.'
            );
        }

        return $validated;
    }
}
