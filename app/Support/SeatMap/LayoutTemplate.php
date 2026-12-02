<?php

namespace App\Support\SeatMap;

/**
 * Metadata for one seat-map layout template (geometry lives in the Blade SVG partial).
 */
final readonly class LayoutTemplate
{
    /**
     * @param  string  $centralGraphic  'pitch'|'stage'|'ring'|'track'|'court'
     * @param  array<int, array{code:string,nameKey:string,color:string,anchor:array{0:int,1:int}}>  $slots  ordered
     */
    public function __construct(
        public string $key,
        public string $nameKey,
        public string $centralGraphic,
        public array $slots,
    ) {}

    /** @return array<int, string> */
    public function slotCodes(): array
    {
        return array_map(fn (array $s) => $s['code'], $this->slots);
    }
}
