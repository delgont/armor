<?php

namespace Delgont\Armor\Models\Concerns;

use Illuminate\Support\Str;

trait HasTablePrefix
{
    public function getTable()
    {
        if (isset($this->table)) {
            return $this->table;
        }

        $name = $this->baseTable ?? Str::snake(Str::pluralStudly(class_basename($this)));

        return static::tablePrefix() . $name;
    }

    public static function tablePrefix(): string
    {
        return (string) config('armor.table_prefix', 'armor_');
    }

    /**
     * Prefixed name for pivot tables: static::prefixedTable('author_book')
     */
    public static function prefixedTable(string $name): string
    {
        return static::tablePrefix() . $name;
    }
}