<?php

declare(strict_types=1);

namespace ByTIC\DataObjects\Behaviors\Timestampable;

use Nip\Utility\Date;

/**
 * Trait TimestampableTrait.
 */
trait TimestampableTrait
{
    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     *           public $timestamps = true;
     */
    protected $timestampableTypes = ['create', 'update'];

    /**
     * @var null|bool
     */
    protected $usesTimestamps = null;

    /**
     * @throws \Exception
     */
    public function updatedTimestamps($attributes)
    {
        if (false === $this->usesTimestamps()) {
            return;
        }

        if (\is_string($attributes)) {
            if (\in_array($attributes, $this->timestampableTypes)) {
                $attributes = $this->getTimestampAttributes($attributes);
            } else {
                $attributes = [$attributes];
            }
        }
        foreach ($attributes as $attribute) {
            /* @noinspection PhpUnhandledExceptionInspection */
            $this->setModelTimeAttribute($attribute, $this->{$attribute});
        }
    }

    /**
     * Sets the time of an update. A time that was set by hand is kept, and a record
     * without other changes keeps its old time, so that saving it writes nothing.
     */
    public function touchTimestamps(array $attributes): void
    {
        if (false === $this->usesTimestamps() || !method_exists($this, 'getDirty')) {
            $this->updatedTimestamps($attributes);

            return;
        }

        $changed = [] !== array_diff_key($this->getDirty(), array_flip($attributes));
        foreach ($attributes as $attribute) {
            if (empty($this->getPropertyRaw($attribute)) || ($changed && !$this->isTimestampSetByHand($attribute))) {
                $this->setModelTimeAttribute($attribute);
            }
        }
    }

    private function isTimestampSetByHand(string $attribute): bool
    {
        $value = $this->getPropertyRaw($attribute);
        $original = $this->getRawOriginal($attribute);
        $toTime = static function ($time) {
            if ($time instanceof \DateTimeInterface) {
                return $time->getTimestamp();
            }

            return is_numeric($time) ? (int) $time : strtotime((string) $time);
        };

        return $toTime($value) !== $toTime($original);
    }

    /**
     * Determine if the model uses timestamps.
     */
    public function usesTimestamps(): bool
    {
        if (\is_bool($this->usesTimestamps)) {
            return $this->usesTimestamps;
        }
        if (property_exists($this, 'timestamps')) {
            $this->usesTimestamps = $this->timestamps;

            return $this->usesTimestamps;
        }
        if (property_exists($this, 'createTimestamps')) {
            $this->usesTimestamps = true;

            return $this->usesTimestamps;
        }
        if (property_exists($this, 'updateTimestamps')) {
            $this->usesTimestamps = true;

            return $this->usesTimestamps;
        }

        $this->usesTimestamps = $this->usesTimestampsDefault();

        return $this->usesTimestamps;
    }

    /**
     * @return false
     */
    protected function usesTimestampsDefault()
    {
        return false;
    }

    public function bootTimestampableTrait()
    {
        if (false === $this->usesTimestamps()) {
            return;
        }
        $this->hookCastableTrait();
    }

    /**
     * @return false|int|mixed|Date
     *
     * @throws \Exception
     */
    public function setModelTimeAttribute($attribute, $value = null)
    {
        if (\is_string($value) && !empty($value)) {
            $unix = strtotime($value);
            if (false === $unix) {
                throw new \Exception(sprintf('Error parsing time value [%s] for field [%s] in object [%s]', $value, $attribute, static::class));
            }
            $value = $unix;
        }

        if (is_numeric($value)) {
            $value = Date::createFromTimestamp($value);
        }

        if (!\is_object($value)) {
            $value = Date::now();
        }

        return $this->{$attribute} = $value;
    }

    /**
     * Get a fresh timestamp for the model.
     *
     * @return \Nip\Utility\Date
     */
    public function freshTimestamp(): \DateTime
    {
        return Date::now();
    }

    public function getTimestampAttributes(string $type = 'create'): array
    {
        if (!\in_array($type, ['create', 'update'])) {
            return [];
        }
        $updateTimestamps = $this->getUpdateTimestamps();
        if ('update' == $type) {
            return $updateTimestamps;
        }
        $createTimestamps = $this->getCreateTimestamps();

        return array_merge($createTimestamps, $updateTimestamps);
    }

    /**
     * Get the name of the "created at" column.
     */
    public function getCreateTimestamps(): array
    {
        if (!isset(static::$createTimestamps)) {
            return true === $this->timestamps ? ['created_at'] : [];
        }
        if (\is_string(static::$createTimestamps)) {
            static::$createTimestamps = [static::$createTimestamps];
        }

        return static::$createTimestamps;
    }

    /**
     * Get the name of the "updated at" column.
     */
    public function getUpdateTimestamps(): array
    {
        if (!isset(static::$updateTimestamps)) {
            return true === $this->timestamps ? ['updated_at'] : [];
        }
        if (\is_string(static::$updateTimestamps)) {
            static::$updateTimestamps = [static::$updateTimestamps];
        }

        return static::$updateTimestamps;
    }

    /**
     * Get carbon object from timestamp attribute.
     *
     * @param string $attribute Attribute name
     *
     * @return Date|string|null
     */
    public function getTimeFromAttribute(string $attribute)
    {
        $value = $this->{$attribute};

        if (!$this->{$attribute}) {
            return $this->attributes[$attribute] = Date::now()->timestamp;
        }

        if (\is_string($this->attributes[$attribute]) && $timestamp = strtotime($this->attributes[$attribute])) {
            return $this->attributes[$attribute] = (new Date())->setTimestamp($timestamp);
        }

        return $this->attributes[$attribute];
    }

    protected function hookCastableTrait()
    {
        if (false === method_exists($this, 'addCast')) {
            return;
        }
        $fields = $this->getTimestampAttributes();
        foreach ($fields as $field) {
            if ($this->hasCast($field)) {
                continue;
            }
            $this->addCast($field, 'datetime');
        }
    }
}
