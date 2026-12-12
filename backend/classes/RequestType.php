<?php
/*
 * RequestType class
 * ----------------------------------------------------------------------
 * A request is either a complaint or a suggestion. This class keeps the
 * rules for both types in one place: table name, ID column and the
 * allowed statuses. Only these fixed values are ever put into SQL,
 * never text sent by the user.
 */
final class RequestType
{
    public const COMPLAINT = 'complaint';
    public const SUGGESTION = 'suggestion';

    public const COMPLAINT_STATUSES = ['Submitted', 'Under Review', 'Assigned', 'In Progress', 'Resolved', 'Closed'];
    public const SUGGESTION_STATUSES = ['Submitted', 'Under Review', 'Accepted', 'Rejected', 'Implemented'];

    public const PRIORITIES = ['Low', 'Medium', 'High'];

    public static function isValid(string $type): bool
    {
        return $type === self::COMPLAINT || $type === self::SUGGESTION;
    }

    public static function table(string $type): string
    {
        return $type === self::COMPLAINT ? 'COMPLAINTS' : 'SUGGESTIONS';
    }

    public static function idColumn(string $type): string
    {
        return $type === self::COMPLAINT ? 'ComplaintID' : 'SuggestionID';
    }

    public static function statuses(string $type): array
    {
        return $type === self::COMPLAINT ? self::COMPLAINT_STATUSES : self::SUGGESTION_STATUSES;
    }
}
