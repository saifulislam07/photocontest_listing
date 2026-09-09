<?php

namespace App\Support;

/**
 * The stable error vocabulary of the API (plan §3.1).
 *
 * Clients branch on `code`, never on `message`: messages are localised and get
 * reworded, codes do not. Adding a case is safe; renaming or removing one is a
 * breaking change and belongs in a new API version (§3.3).
 */
enum ErrorCode: string
{
    // Generic
    case Error = 'ERROR';
    case ServerError = 'SERVER_ERROR';
    case ValidationError = 'VALIDATION_ERROR';
    case NotFound = 'NOT_FOUND';
    case RateLimited = 'RATE_LIMITED';

    // Auth
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden = 'FORBIDDEN';
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case TokenExpired = 'TOKEN_EXPIRED';
    case EmailNotVerified = 'EMAIL_NOT_VERIFIED';

    // Access / billing
    case SubscriptionRequired = 'SUBSCRIPTION_REQUIRED';
    case DailyLimitReached = 'DAILY_LIMIT_REACHED';
    case GuestAccessDisabled = 'GUEST_ACCESS_DISABLED';
    case PaymentFailed = 'PAYMENT_FAILED';
    case DuplicateTransaction = 'DUPLICATE_TRANSACTION';

    // Domain
    case ContestUnavailable = 'CONTEST_UNAVAILABLE';
    case DuplicateSubmission = 'DUPLICATE_SUBMISSION';
    case AlreadyExists = 'ALREADY_EXISTS';

    /**
     * The HTTP status that goes with this code, so a handler never has to pair
     * them by hand and get the pairing wrong.
     */
    public function status(): int
    {
        return match ($this) {
            self::ValidationError => 422,
            self::NotFound => 404,
            self::RateLimited => 429,
            self::Unauthenticated, self::TokenExpired => 401,
            self::Forbidden, self::EmailNotVerified => 403,
            self::InvalidCredentials => 422,
            self::SubscriptionRequired, self::DailyLimitReached, self::GuestAccessDisabled => 402,
            self::DuplicateTransaction, self::DuplicateSubmission, self::AlreadyExists => 409,
            self::ServerError => 500,
            default => 400,
        };
    }
}
