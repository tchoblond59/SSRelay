<?php

namespace Tchoblond59\SSRelay;

use LaraHome\Contracts\Actions\SupportsPreview;
use LaraHome\Contracts\Capabilities\Switchable;
use LaraHome\Contracts\Data\ActionDefinition;
use LaraHome\Contracts\Data\CommandResult;

final readonly class RelayAction implements SupportsPreview
{
    public function __construct(private Switchable $relay, private bool $on) {}

    public function definition(): ActionDefinition
    {
        return $this->on ? new ActionDefinition('on', 'Allumer') : new ActionDefinition('off', 'Éteindre');
    }

    public function preview(array $parameters = []): array
    {
        $this->definition()->validate($parameters);

        return ['value' => $this->on ? 1 : 0];
    }

    public function execute(array $parameters = []): CommandResult
    {
        $this->definition()->validate($parameters);

        return $this->on ? $this->relay->turnOn() : $this->relay->turnOff();
    }
}
