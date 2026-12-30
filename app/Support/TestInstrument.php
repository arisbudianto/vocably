<?php

namespace App\Support;

/**
 * Bank soal pre-test dan post-test. Isinya milik peneliti: jangan diubah atau diparafrasekan.
 * Bank ini sengaja tidak memuat kunci jawaban, dan kuncinya tidak boleh masuk repo.
 */
class TestInstrument
{
    public const VERSION = 'v2';

    public const BANDS = ['A2', 'B1', 'B2', 'C1'];

    public const DONT_KNOW = 'dont_know';

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $items = null;

    /** @return array<string, array<string, mixed>> butir per id */
    public static function items(): array
    {
        return self::$items ??= array_column(json_decode(
            file_get_contents(database_path('data/instrumen_tes_'.self::VERSION.'.json')), true, flags: JSON_THROW_ON_ERROR
        )['items'], null, 'id');
    }

    /** @return list<array{id: string, options: list<string>}> 20 butir satu band, butir dan pilihannya diacak */
    public static function shuffled(string $band): array
    {
        $items = array_filter(self::items(), fn ($item) => $item['band'] === $band);

        return collect($items)->shuffle()->map(fn ($item) => [
            'id' => $item['id'],
            'options' => collect($item['options'])->pluck('id')->shuffle()->all(),
        ])->values()->all();
    }

    public static function optionText(string $itemId, string $optionId): string
    {
        return $optionId === self::DONT_KNOW ? 'Saya tidak tahu kata ini'
            : array_column(self::items()[$itemId]['options'], 'text', 'id')[$optionId];
    }
}
