<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

trait ApiResponse
{
    protected function success(mixed $data = null, string $message = 'Success', array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $data,
            'meta' => (object) $meta,
        ], $status);
    }

    /**
     * @param  ErrorCode|string  $code  Clients branch on this, not on $message.
     */
    protected function error(string $message, ErrorCode|string $code = ErrorCode::Error, array $errors = [], ?int $status = null, mixed $data = null): JsonResponse
    {
        $status ??= $code instanceof ErrorCode ? $code->status() : 400;

        return response()->json([
            'status' => false,
            'message' => $message,
            'code' => $code instanceof ErrorCode ? $code->value : $code,
            'errors' => (object) $errors,
            'data' => $data,
        ], $status);
    }

    /**
     * Wraps a paginator in the standard envelope (plan §3.1, §8.3).
     *
     * Cursor pages expose `next_cursor` / `prev_cursor` and no `total` — that
     * COUNT is exactly the query cursor pagination exists to avoid. Offset
     * pages keep the old `current_page` / `total` shape so existing mobile
     * clients keep working.
     *
     * @param  class-string<JsonResource>|null  $resource
     */
    protected function paginated(
        CursorPaginator|LengthAwarePaginator $paginator,
        ?string $resource = null,
        string $message = 'Success',
        array $meta = [],
    ): JsonResponse {
        $items = $resource
            ? $resource::collection($paginator->getCollection())->resolve()
            : $paginator->getCollection()->all();

        return $this->success($items, $message, $this->paginationMeta($paginator) + $meta);
    }

    /**
     * @return array<string, mixed>
     */
    protected function paginationMeta(CursorPaginator|LengthAwarePaginator $paginator): array
    {
        if ($paginator instanceof CursorPaginator) {
            return [
                'per_page' => $paginator->perPage(),
                'next_cursor' => $paginator->nextCursor()?->encode(),
                'prev_cursor' => $paginator->previousCursor()?->encode(),
                'has_more' => $paginator->hasMorePages(),
            ];
        }

        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'has_more' => $paginator->hasMorePages(),
        ];
    }
}
