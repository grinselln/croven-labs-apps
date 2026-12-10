<?php
declare(strict_types=1);

/**
 * =============================================================================
 * FILE:     FestivalConfigController.php
 * PURPOSE:  HTTP controller for festival configuration endpoints.
 * =============================================================================
 */

final class FestivalConfigController
{
    private FestivalConfigService $service;

    public function __construct(
        FestivalConfigService $service
    ) {
        $this->service = $service;
    }

    /**
     * GET /v1/lineups/festivals/config
     */
    public function index(array $params = []): never
    {
        try {
            $result = $this->service->getAll($_GET);

            Response::success($result);

        } catch (InvalidArgumentException $exception) {
            Response::error(
                'INVALID_PARAMETERS',
                $exception->getMessage(),
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'Festival configuration index error: ' .
                $exception->getMessage()
            );

            Response::error(
                'INTERNAL_SERVER_ERROR',
                'Unable to retrieve festival configurations.',
                500
            );
        }
    }

    /**
     * GET /v1/lineups/festivals/{id}/config
     */
    public function show(array $params): never
    {
        try {
            $festivalId = filter_var(
                $params['id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($festivalId === false || $festivalId === null || $festivalId < 1) {
                Response::error(
                    'INVALID_FESTIVAL_ID',
                    'Festival ID must be a positive integer.',
                    400
                );
            }

            $festival = $this->service->getById($festivalId);

            if ($festival === null) {
                Response::error(
                    'FESTIVAL_NOT_FOUND',
                    'The requested festival does not exist.',
                    404
                );
            }

            Response::success([
                'festival' => $festival
            ]);

        } catch (InvalidArgumentException $exception) {
            Response::error(
                'INVALID_PARAMETERS',
                $exception->getMessage(),
                400
            );

        } catch (Throwable $exception) {
            error_log(
                'Festival configuration lookup error: ' .
                $exception->getMessage()
            );

            Response::error(
                'INTERNAL_SERVER_ERROR',
                'Unable to retrieve the festival configuration.',
                500
            );
        }
    }
}
