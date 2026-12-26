<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueEquality\Core;

use IanFlanagan\PhpResultObject\Core\ResultErrorInterface;

/**
 * Why a value has no key: what the Failure that Key::of() returns holds, and what a shared
 * collection type's Failure holds in place of a collection that would hold the value as a member
 * or a key.
 */
enum KeyError implements ResultErrorInterface
{
    /**
     * The value holds, at some depth, something that is no value: an object that neither
     * implements Value nor is an enum case, such as a DateTimeImmutable or a function, or a
     * resource. Equality compares one by instance, which no key can say.
     */
    case NotAValue;

    /** The value holds NAN, at some depth, which equals nothing, itself included. */
    case NotANumber;
}
