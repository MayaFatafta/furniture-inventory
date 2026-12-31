<?php
declare(strict_types=1);

// Use this exception when an action would break an inventory or account rule.

/** A request that breaks a business rule; its message is safe to show to the user. */
final class BusinessRuleException extends RuntimeException {}
