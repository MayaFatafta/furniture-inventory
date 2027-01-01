<?php
declare(strict_types=1);


/** A request that breaks a business rule; its message is safe to show to the user. */
final class BusinessRuleException extends RuntimeException {}
