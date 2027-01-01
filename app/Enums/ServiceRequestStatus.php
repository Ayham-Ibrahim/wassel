<?php

namespace App\Enums;

enum ServiceRequestStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case ReceivingOffers = 'receiving_offers';
    case OffersReceived = 'offers_received';
    case AwaitingSelection = 'awaiting_selection';
    case Expired = 'expired';
    case Selected = 'selected';
    case CancellationPending = 'cancellation_pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Published => 'منشور',
            self::ReceivingOffers => 'بانتظار العروض',
            self::OffersReceived => 'وصلت عروض',
            self::AwaitingSelection => 'بانتظار اختيار العميل',
            self::Expired => 'انتهى دون عروض',
            self::Selected => 'تم اختيار عرض',
            self::CancellationPending => 'طلب إلغاء الاختيار قيد المراجعة',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغي',
        };
    }

    /**
     * Statuses in which merchants may still submit offers.
     *
     * @return array<int, self>
     */
    public static function acceptingOffers(): array
    {
        return [self::Published, self::ReceivingOffers, self::OffersReceived];
    }

    public function isAcceptingOffers(): bool
    {
        return in_array($this, self::acceptingOffers(), true);
    }

    /**
     * The statuses this status may move to. Transitions are enforced on the server (SRS §12).
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Published, self::ReceivingOffers, self::Cancelled],
            self::Published => [self::ReceivingOffers, self::OffersReceived, self::AwaitingSelection, self::Expired, self::Cancelled],
            self::ReceivingOffers => [self::OffersReceived, self::AwaitingSelection, self::Expired, self::Selected, self::Cancelled],
            self::OffersReceived => [self::ReceivingOffers, self::AwaitingSelection, self::Expired, self::Selected, self::Cancelled],
            self::AwaitingSelection => [self::Selected, self::ReceivingOffers, self::Cancelled],
            self::Expired => [self::ReceivingOffers, self::Cancelled],
            self::Selected => [self::CancellationPending, self::Completed],
            self::CancellationPending => [self::Selected, self::ReceivingOffers],
            self::Completed, self::Cancelled => [],
        };
    }

    /**
     * The status a request moves to once its offers deadline passes: offers that arrived in time
     * stay selectable (awaiting the customer's choice), otherwise the request ended without offers.
     */
    public static function afterDeadline(int $offersCount): self
    {
        return $offersCount > 0 ? self::AwaitingSelection : self::Expired;
    }

    /**
     * Moving back to receiving offers from these statuses reopens the request in a new offers cycle,
     * which makes every offer of the previous cycle final and no longer selectable.
     */
    public function reopensInNewCycle(): bool
    {
        return in_array($this, [self::AwaitingSelection, self::Expired, self::CancellationPending], true);
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }
}
