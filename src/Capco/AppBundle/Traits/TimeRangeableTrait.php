<?php

namespace Capco\AppBundle\Traits;

trait TimeRangeableTrait
{
    public function getStartAt(): ?\DateTime
    {
        return $this->startAt;
    }

    public function setStartAt(?\DateTime $startAt = null): self
    {
        $this->startAt = $startAt;

        return $this;
    }

    public function getEndAt(): ?\DateTime
    {
        return $this->endAt;
    }

    public function setEndAt(?\DateTime $endAt = null): self
    {
        $this->endAt = $endAt;

        return $this;
    }

    public function hasStarted(?\DateTime $now = null): bool
    {
        if ($this->isTimeless()) {
            return true;
        }

        if (null === $now) {
            $now = new \DateTime(datetime: 'now');
        }

        if (null !== $this->startAt) {
            return $now >= $this->startAt;
        }

        return false;
    }

    public function hasEnded(?\DateTime $now = null): bool
    {
        if ($this->isTimeless()) {
            return false;
        }

        if (null === $now) {
            $now = new \DateTime(datetime: 'now');
        }

        return $this->endAt ? $now >= $this->endAt : false;
    }

    public function getRemainingTime(?\DateTime $now = null): ?array
    {
        if (null === $now) {
            $now = new \DateTime();
        }
        if ($this->isOpen(now: $now)) {
            if ($this->endAt) {
                $time = $this->endAt->diff(targetObject: $now);
            } else {
                $time = $this->startAt ? $this->startAt->diff(targetObject: $now) : null;
            }

            if ($time) {
                return [
                    'days' => (int) $time->format(format: '%a'),
                    'hours' => (int) $time->format(format: '%h'),
                ];
            }
        }

        return null;
    }

    public function lastOneDay(): bool
    {
        if ($this->endAt && $this->startAt) {
            return $this->isSameDate(dt1: $this->startAt, dt2: $this->endAt);
        }

        return false;
    }

    public function isOpen(?\DateTime $now = null): bool
    {
        if (null === $now) {
            $now = new \DateTime();
        }

        if ($this->startAt) {
            if ($this->startAt > $now) {
                return false;
            }
            if ($this->endAt && $this->endAt < $now) {
                return false;
            }

            return true;
        }

        if ($this->isTimeless()) {
            return true;
        }

        return false;
    }

    public function isClosed(?\DateTime $now = null): bool
    {
        if (null === $now) {
            $now = new \DateTime();
        }

        if ($this->isTimeless()) {
            return false;
        }

        if (null === $this->startAt && null === $this->endAt) {
            return true;
        }

        if (null === $this->endAt) {
            return !(null !== $this->startAt);
        }

        if ($this->endAt < $now) {
            return null === $this->startAt || $this->startAt < $now;
        }

        return false;
    }

    public function isFuture(?\DateTime $now = null): bool
    {
        if (null === $now) {
            $now = new \DateTime();
        }

        if (null === $this->startAt) {
            return null !== $this->endAt && $this->endAt > $now;
        }
        if ($this->startAt > $now) {
            return null === $this->endAt || $this->endAt > $now;
        }

        return false;
    }

    public function isTimeless(): bool
    {
        if (!property_exists(object_or_class: $this, property: 'timeless')) {
            return false;
        }

        return $this->timeless;
    }
}
