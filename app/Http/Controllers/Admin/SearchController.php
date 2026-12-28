<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\Website;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    private const RESULTS_PER_TYPE = 5;

    /** Searches every module the person may open, and only those. */
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $results = collect([
            $this->find('client', Client::query(), ['company_name', 'vat_number', 'email', 'phone'], $term),
            $this->find('website', Website::with('client'), ['domain', 'name'], $term),
            $this->find('ticket', Ticket::with('client'), ['title'], $term),
            $this->find('service', Service::with('client'), ['name'], $term),
            $this->find('invoice', Invoice::with('client'), ['invoice_number'], $term),
        ]);

        return response()->json($results->flatten(1));
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  non-empty-list<string>  $columns  The first one is the title of the result.
     * @return list<array{type: string, title: string, subtitle: string|null, url: string}>
     */
    private function find(string $type, Builder $query, array $columns, string $term): array
    {
        if (request()->user()->cannot('viewAny', $query->getModel()::class)) {
            return [];
        }

        return $query
            ->where(function (Builder $query) use ($columns, $term): void {
                foreach ($columns as $column) {
                    $query->orWhereLike($column, "%{$term}%");
                }
            })
            ->limit(self::RESULTS_PER_TYPE)
            ->get()
            ->map(fn (Model $record) => [
                'type' => $type,
                'title' => $record->{$columns[0]},
                'subtitle' => $record instanceof Client ? $record->vat_number : $record->client->company_name,
                'url' => $record instanceof Invoice
                    ? route('admin.invoices.index', ['search' => $record->invoice_number])
                    : route("admin.{$type}s.show", $record),
            ])
            ->all();
    }
}
