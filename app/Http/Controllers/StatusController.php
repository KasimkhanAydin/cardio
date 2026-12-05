<?php

namespace App\Http\Controllers;

use App\Models\NosologyGroup;
use App\Models\Protocol;
use App\Models\SearchSynonym;
use App\Models\Source;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;
use Throwable;

/**
 * Временная главная страница этапа 1: показывает, что все сервисы подняты и справочники загружены.
 * На этапе 4 её заменит настоящая главная по дизайну.
 */
class StatusController extends Controller
{
    public function __invoke(): View
    {
        $checks = [
            'PostgreSQL' => $this->check(function (): string {
                DB::connection()->getPdo();

                return DB::connection()->getDriverName().', база «'.DB::connection()->getDatabaseName().'»';
            }),
            'Redis' => $this->check(function (): string {
                Redis::connection()->ping();

                return 'отвечает';
            }),
            'Meilisearch' => $this->check(function (): string {
                $response = Http::timeout(2)->get(rtrim(config('cardio.meilisearch.host'), '/').'/health');
                $response->throw();

                return 'статус: '.($response->json('status') ?? 'ok');
            }),
            'pdftotext (чтение PDF)' => $this->check(function (): string {
                foreach (['/usr/bin/pdftotext', '/usr/local/bin/pdftotext'] as $path) {
                    if (is_executable($path)) {
                        return $path;
                    }
                }

                throw new \RuntimeException('не установлен');
            }),
        ];

        $counts = $this->check(fn (): array => [
            'Источников (активных)' => Source::query()->count().' ('.Source::query()->active()->count().')',
            'Групп нозологий' => (string) NosologyGroup::query()->count(),
            'Синонимов для поиска' => (string) SearchSynonym::query()->count(),
            'Протоколов' => (string) Protocol::query()->count(),
        ]);

        return view('status', [
            'checks' => $checks,
            'counts' => $counts,
            'sources' => $this->check(fn () => Source::query()->orderByDesc('priority')->get()),
        ]);
    }

    /**
     * @return array{ok: bool, value: mixed}
     */
    private function check(callable $callback): array
    {
        try {
            return ['ok' => true, 'value' => $callback()];
        } catch (Throwable $e) {
            return ['ok' => false, 'value' => $e->getMessage()];
        }
    }
}
