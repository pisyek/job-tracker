<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Wishlist = 'wishlist';
    case Applied = 'applied';
    case Interviewing = 'interviewing';
    case Offer = 'offer';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Wishlist => 'Wishlist',
            self::Applied => 'Applied',
            self::Interviewing => 'Interviewing',
            self::Offer => 'Offer',
            self::Rejected => 'Rejected',
        };
    }

    /**
     * Where the status sits in the pipeline, from 1 (Wishlist) to 5 (Rejected).
     */
    public function order(): int
    {
        return match ($this) {
            self::Wishlist => 1,
            self::Applied => 2,
            self::Interviewing => 3,
            self::Offer => 4,
            self::Rejected => 5,
        };
    }

    /**
     * The pipeline rule: a move must change the status, nothing leaves Rejected, anything can be
     * rejected, and otherwise an application only moves forward (skipping a stage is allowed).
     */
    public function canMoveTo(self $to): bool
    {
        return match (true) {
            $to === $this => false,
            $this === self::Rejected => false,
            $to === self::Rejected => true,
            default => $to->order() > $this->order(),
        };
    }

    /**
     * Every status this one may move to, in pipeline order.
     *
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return array_values(array_filter(self::cases(), fn (self $to) => $this->canMoveTo($to)));
    }
}
