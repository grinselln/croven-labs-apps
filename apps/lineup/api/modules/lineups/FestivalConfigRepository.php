<?php
declare(strict_types=1);

/**
 * =============================================================================
 * FILE:     FestivalConfigRepository.php
 * PURPOSE:  Database access for festival configuration.
 * SOURCE:   vw_lineups_festival_config
 *
 * RULE:     This is the only module file that executes SQL.
 * =============================================================================
 */

final class FestivalConfigRepository
{
    private const VIEW = 'vw_lineups_festival_config';

    /**
     * JSON columns returned by the database view.
     */
    private const JSON_FIELDS = [
        'column_map',
        'valid_days',
        'valid_stages',
        'attendees',
        'stage_format',
        'stage_colors',
        'dayAccents',
    ];

    /**
     * Retrieve one festival configuration by ID.
     *
     * Returns null when the festival does not exist.
     */
    public function findById(int $festivalId): ?array
    {
        $sql = "
            SELECT *
            FROM " . self::VIEW . "
            WHERE festival_id = :festival_id
            LIMIT 1
        ";

        $stmt = db()->prepare($sql);

        $stmt->execute([
            'festival_id' => $festivalId
        ]);

        $record = $stmt->fetch();

        if ($record === false) {
            return null;
        }

        return $this->decodeJsonFields($record);
    }

    /**
     * Retrieve festival configurations.
     *
     * Optional filters:
     * - year: filter by event_Year
     * - limit: maximum number of records
     * - offset: number of records to skip
     *
     * When limit is null, all matching records are returned.
     */
    public function findAll(
        ?int $year = null,
        ?int $limit = null,
        int $offset = 0
    ): array {
        $where = [];
        $params = [];

        if ($year !== null) {
            $where[] = 'event_Year = :year';
            $params['year'] = $year;
        }

        $sql = "
            SELECT *
            FROM " . self::VIEW;

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= "
            ORDER BY
                event_Year DESC,
                event_StartDate ASC,
                festival_id ASC
        ";

        if ($limit !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = db()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_INT);
        }

        if ($limit !== null) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }

        $stmt->execute();

        $records = $stmt->fetchAll();

        return array_map(
            fn(array $record): array => $this->decodeJsonFields($record),
            $records
        );
    }

    /**
     * Count matching festival configurations.
     *
     * Used for pagination metadata.
     */
    public function countAll(?int $year = null): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM " . self::VIEW;

        $params = [];

        if ($year !== null) {
            $sql .= ' WHERE event_Year = :year';
            $params['year'] = $year;
        }

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Decode JSON fields while preserving NULL and empty strings.
     *
     * Objects remain objects.
     * Arrays remain arrays.
     */
    private function decodeJsonFields(array $record): array
    {
        foreach (self::JSON_FIELDS as $field) {
            if (!array_key_exists($field, $record)) {
                continue;
            }

            $value = $record[$field];

            // Preserve database NULL and empty strings.
            if ($value === null || $value === '') {
                continue;
            }

            try {
                $record[$field] = json_decode(
                    $value,
                    false,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (JsonException $exception) {
                error_log(sprintf(
                    'Festival configuration JSON error. Festival ID: %s. Field: %s. Error: %s',
                    $record['festival_id'] ?? 'unknown',
                    $field,
                    $exception->getMessage()
                ));

                throw new RuntimeException(
                    'Invalid JSON in festival configuration data.',
                    0,
                    $exception
                );
            }
        }

        return $record;
    }
}
