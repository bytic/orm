<?php

declare(strict_types=1);

namespace Nip\Records\Query;

use Nip\Database\Connections\Connection;

/**
 * Writes a value as an SQL string, for conditions without placeholders.
 *
 * Placeholders write numeric strings as numbers, and MySQL then finds other texts too: slug = 0 is true for any text.
 *
 * @internal
 */
class StringLiteral
{
    public static function create(Connection $connection, $value): string
    {
        $value = (string) $value;
        if (strpos($value, '?') !== false) {
            // The query builder reads a question mark as a placeholder, also inside quotes
            return '_utf8mb4 0x' . bin2hex($value);
        }

        return "'" . $connection->getAdapter()->cleanData($value) . "'";
    }
}
